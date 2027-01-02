<?php

/*
+---------------------------------------------------------------------------+
| Revive Adserver                                                           |
| http://www.revive-adserver.com                                            |
|                                                                           |
| Copyright: See the COPYRIGHT.txt file.                                    |
| License: GPLv2 or later, see the LICENSE.txt file.                        |
+---------------------------------------------------------------------------+
*/

namespace RV\Tests\Integration\RV\Command;

use OA_Admin_Settings;
use PHPUnit\Framework\Attributes\Group;
use RV\Dal\Charset\Converter;
use RV\Tests\TestCase;

require_once MAX_PATH . '/lib/OA/Admin/Settings.php';

/**
 * Runs the real command, using a database and a configuration file of its own
 */
#[Group('db')]
class ConvertCharsetCommandTest extends TestCase
{
    private const HOST = 'convert-charset.example';
    private const NAMES = ['Perché', 'Łódź', '広告代理店', 'Plain'];

    private const FIRST_PROMPT = 'Are you sure you want to proceed?';
    private const SWAP_PROMPT = 'Do you want to start using them?';
    private const SERVERS_PROMPT = 'Are all the servers using the new configuration?';
    private const SAVE_PROMPT = 'Do you want to save it to the configuration file?';
    private const DROP_PROMPT = 'Are you sure you want to delete these tables?';

    private ?\mysqli $db = null;
    private ?\PgSql\Connection $pg = null;
    private string $database;
    private string $prefix;

    /** @var array<string, ?string> The files that saving the configuration could change */
    private array $aFiles = [];

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['INSTALLED', 'default.conf.php', self::HOST . '.conf.php'] as $file) {
            $path = MAX_PATH . "/var/{$file}";
            $this->aFiles[$path] = file_exists($path) ? file_get_contents($path) : null;
        }

        $aConf = $GLOBALS['_MAX']['CONF'];
        $this->prefix = $aConf['table']['prefix'];
        $this->database = $aConf['database']['name'] . '_convert';

        if ('pgsql' !== $aConf['database']['type']) {
            $this->createDatabase();
        }

        $this->writeConfiguration('latin1');
    }

    protected function tearDown(): void
    {
        if ($this->db instanceof \mysqli) {
            $this->db->query("DROP DATABASE IF EXISTS `{$this->database}`");
            $this->db->close();
        }

        if ($this->pg instanceof \PgSql\Connection) {
            pg_close($this->pg);
            pg_query($this->connect(), "DROP DATABASE IF EXISTS \"{$this->database}\"");
        }

        foreach ($this->aFiles as $path => $contents) {
            if (null !== $contents) {
                file_put_contents($path, $contents);
            } elseif (file_exists($path)) {
                unlink($path);
            }
        }

        parent::tearDown();
    }

    public function testConvert(): void
    {
        $this->needMysql();

        [$exitCode, $output] = $this->runCommand([], [
            self::FIRST_PROMPT => 'yes',
            self::SWAP_PROMPT => function (): string {
                // Someone is still using the interface
                $this->query("UPDATE {$this->prefix}clients SET clientname = 'Società' WHERE clientid = 1");

                return 'yes';
            },
            self::SERVERS_PROMPT => function (): string {
                // Another server is still using the old configuration
                $this->query("INSERT INTO {$this->prefix}data_bkt_a_var VALUES (100, 'è tardi')");

                return 'yes';
            },
        ]);

        $this->assertSame(0, $exitCode, $output);
        $this->assertStringContainsString('This command is experimental', $output);
        $this->assertStringContainsString('The user interface is enabled', $output);
        $this->assertStringContainsString('The database is now using utf8mb4', $output);
        $this->assertStringContainsString('--drop-backup', $output);
        $this->assertStringNotContainsString('log in again', $output);

        $this->assertSame('utf8mb4', $this->getClientCharset());
        $this->assertSame(['Società', ...array_slice(self::NAMES, 1)], $this->getNames('utf8mb4'));
        $this->assertSame([...self::NAMES, 'è tardi'], $this->column("SELECT value FROM {$this->prefix}data_bkt_a_var ORDER BY id", 'utf8mb4'));
        $this->assertContains(Converter::BACKUP_PREFIX . "{$this->prefix}clients", $this->getExtraTables());

        // The interface wasn't turned off
        $this->assertNotEmpty(parse_ini_file($this->getConfigPath(), true)['ui']['enabled']);

        [$exitCode, $output] = $this->runCommand();
        $this->assertSame(0, $exitCode, $output);
        $this->assertStringContainsString('already using utf8mb4', $output);

        // Drop the backup, but only when confirmed
        $aBackups = $this->getExtraTables();
        [$exitCode, $output] = $this->runCommand(['--drop-backup'], [self::DROP_PROMPT => 'no']);
        $this->assertSame(2, $exitCode, $output);
        $this->assertSame($aBackups, $this->getExtraTables());

        [$exitCode, $output] = $this->runCommand(['--drop-backup'], [self::DROP_PROMPT => 'yes']);
        $this->assertSame(0, $exitCode, $output);
        $this->assertSame([], $this->getExtraTables());
        $this->assertSame(['Società', ...array_slice(self::NAMES, 1)], $this->getNames('utf8mb4'));
    }

    /**
     * The conversion goes on if the sessions can't be copied, but it's reported
     */
    public function testSessionsNotCopied(): void
    {
        $this->needMysql();
        $this->query("CREATE TABLE {$this->prefix}session (sessionid VARCHAR(32) NOT NULL PRIMARY KEY, sessiondata TEXT)");
        $this->query("INSERT INTO {$this->prefix}session VALUES ('abc', 'è')");

        [$exitCode, $output] = $this->runCommand([], [
            self::FIRST_PROMPT => 'yes',
            self::SWAP_PROMPT => function (): string {
                $this->query('ALTER TABLE ' . Converter::COPY_PREFIX . "{$this->prefix}session DROP COLUMN sessiondata");

                return 'yes';
            },
            self::SERVERS_PROMPT => 'yes',
        ]);

        $this->assertSame(0, $exitCode, $output);
        $this->assertStringContainsString('The database is now using utf8mb4', $output);
        $this->assertStringContainsString('some users might have to log in again', $output);
        $this->assertSame(self::NAMES, $this->getNames('utf8mb4'));
    }

    public function testForce(): void
    {
        $this->needMysql();

        [$exitCode, $output] = $this->runCommand(['--force']);
        $this->assertSame(0, $exitCode, $output);
        $this->assertSame('utf8mb4', $this->getClientCharset());
        $this->assertSame(self::NAMES, $this->getNames('utf8mb4'));
    }

    public function testDryRun(): void
    {
        $this->needMysql();

        [$exitCode, $output] = $this->runCommand(['--dry-run']);
        $this->assertSame(0, $exitCode, $output);
        $this->assertStringContainsString('The database can be converted', $output);
        $this->assertUnchanged();
    }

    public function testRefused(): void
    {
        $this->needMysql();

        [$exitCode, $output] = $this->runCommand([], [self::FIRST_PROMPT => 'no']);
        $this->assertSame(2, $exitCode, $output);
        $this->assertUnchanged();

        [$exitCode, $output] = $this->runCommand([], [self::FIRST_PROMPT => 'yes', self::SWAP_PROMPT => 'no']);
        $this->assertSame(2, $exitCode, $output);
        $this->assertUnchanged();
    }

    /**
     * The second command finds the maintenance lock already taken by the first one
     */
    public function testMaintenanceRunning(): void
    {
        $this->needMysql();

        $aSecond = [];
        [$exitCode, $output] = $this->runCommand([], [self::FIRST_PROMPT => function () use (&$aSecond): string {
            $aSecond = $this->runCommand(['--force']);

            return 'no';
        }]);

        $this->assertSame(1, $aSecond[0], $aSecond[1]);
        $this->assertStringContainsString('The maintenance script is running', $aSecond[1]);
        $this->assertSame(2, $exitCode, $output);
        $this->assertUnchanged();
    }

    public function testInvalidText(): void
    {
        $this->needMysql();
        $this->query("UPDATE {$this->prefix}clients SET comments = 'Perch\xE9' WHERE clientid = 4");

        [$exitCode, $output] = $this->runCommand(['--force']);
        $this->assertSame(1, $exitCode, $output);
        $this->assertStringContainsString('clients.comments (4): invalid text: Perch\xE9', $output);
        $this->assertStringContainsString('--repair', $output);
        $this->assertUnchanged();

        [$exitCode, $output] = $this->runCommand(['--force', '--repair']);
        $this->assertSame(0, $exitCode, $output);
        $this->assertStringContainsString('Values to repair: 1', $output);
        $this->assertStringContainsString('clients.comments (4): Perch? => Perché', $output);
        $this->assertSame(['Perché'], $this->column("SELECT comments FROM {$this->prefix}clients WHERE clientid = 4", 'utf8mb4'));
    }

    public function testRepairNames(): void
    {
        $this->needMysql();
        $this->query("ALTER TABLE {$this->prefix}clients CONVERT TO CHARACTER SET utf8mb4");
        $this->query("UPDATE {$this->prefix}clients SET clientname = '広告' WHERE clientid = 4", 'utf8mb4');

        [$exitCode, $output] = $this->runCommand(['--dry-run']);
        $this->assertSame(1, $exitCode, $output);
        $this->assertStringContainsString('--repair', $output);

        [$exitCode, $output] = $this->runCommand(['--force', '--repair']);
        $this->assertSame(0, $exitCode, $output);
        $this->assertStringContainsString('clients.clientname (4): ?? => 広告', $output);
        $this->assertSame([...array_slice(self::NAMES, 0, 3), '広告'], $this->getNames('utf8mb4'));
    }

    public function testWrongConfiguration(): void
    {
        $this->needMysql();
        $this->writeConfiguration('utf8mb4');

        [$exitCode, $output] = $this->runCommand(['--force']);
        $this->assertSame(1, $exitCode, $output);
        $this->assertStringContainsString('It looks like it was stored using latin1', $output);
        $this->assertUnchanged('utf8mb4');
    }

    /**
     * The tables are fine, but the charset in the configuration isn't the right one yet
     */
    public function testOnlyConfiguration(): void
    {
        $this->needMysql();
        [$exitCode, $output] = $this->runCommand(['--force']);
        $this->assertSame(0, $exitCode, $output);
        $this->writeConfiguration('utf8');

        [$exitCode, $output] = $this->runCommand(['--force']);
        $this->assertSame(0, $exitCode, $output);
        $this->assertStringContainsString('already using utf8mb4', $output);
        $this->assertSame('utf8mb4', $this->getClientCharset());
        $this->assertSame(self::NAMES, $this->getNames('utf8mb4'));
    }

    public function testReadOnlyConfiguration(): void
    {
        $this->needMysql();
        $this->makeReadOnly();

        [$exitCode, $output] = $this->runCommand(['--force']);
        $this->assertSame(1, $exitCode, $output);
        $this->assertStringContainsString('The configuration file is not writable', $output);
        $this->assertUnchanged();
    }

    /**
     * The original tables are restored when the configuration can't be saved after the swap
     */
    public function testRollback(): void
    {
        $this->needMysql();
        $this->makeReadOnly();
        chmod($this->getConfigPath(), 0o644);

        [$exitCode, $output] = $this->runCommand([], [
            self::FIRST_PROMPT => 'yes',
            self::SWAP_PROMPT => function (): string {
                chmod($this->getConfigPath(), 0o444);

                return 'yes';
            },
        ]);
        $this->assertSame(1, $exitCode, $output);
        $this->assertStringContainsString('The original tables have been restored', $output);
        $this->assertUnchanged();
    }

    public function testPostgresqlInstructions(): void
    {
        $this->createPostgresql('LATIN1');

        [$exitCode, $output] = $this->runCommand(['--force', '--repair']);
        $this->assertSame(2, $exitCode, $output);
        $this->assertStringContainsString('using LATIN1, and cannot be converted by this command', $output);
        $this->assertStringContainsString('pg_dump -E LATIN1', $output);
        $this->assertStringContainsString('convert-charset --repair', $output);
    }

    public function testPostgresqlRepair(): void
    {
        $this->createPostgresql('UTF8');
        $aStored = ['PerchÃ©', 'Müller', '広告代理店', 'Plain'];
        $this->insertNames($aStored);
        $this->pgColumn("UPDATE {$this->prefix}clients SET comments = $1 WHERE clientid = 4", [serialize(['PerchÃ©'])]);

        [$exitCode, $output] = $this->runCommand(['--force']);
        $this->assertSame(1, $exitCode, $output);
        $this->assertStringContainsString(' * PerchÃ©', $output);
        $this->assertStringContainsString('--repair', $output);

        [$exitCode, $output] = $this->runCommand(['--repair', '--dry-run']);
        $this->assertSame(0, $exitCode, $output);
        $this->assertStringContainsString('Values to repair: 3', $output);
        $this->assertStringContainsString('clients.clientname (1): PerchÃ© => Perché', $output);

        [$exitCode, $output] = $this->runCommand(['--repair'], [self::FIRST_PROMPT => 'no']);
        $this->assertSame(2, $exitCode, $output);
        $this->assertStringContainsString('This command is experimental', $output);
        $this->assertStringContainsString('pg_dump', $output);
        $this->assertSame($aStored, $this->getPostgresqlNames());

        [$exitCode, $output] = $this->runCommand(['--repair'], [self::FIRST_PROMPT => 'yes']);
        $this->assertSame(0, $exitCode, $output);
        $this->assertStringContainsString('The text has been repaired', $output);
        $this->assertSame(['Perché', 'Müller', '広告代理店', 'Plain'], $this->getPostgresqlNames());
        $this->assertSame([serialize(['Perché'])], $this->pgColumn("SELECT comments FROM {$this->prefix}clients WHERE clientid = 4"));

        [$exitCode, $output] = $this->runCommand(['--repair']);
        $this->assertSame(0, $exitCode, $output);
        $this->assertStringContainsString('There is nothing to repair', $output);

        [$exitCode, $output] = $this->runCommand();
        $this->assertSame(0, $exitCode, $output);
        $this->assertStringContainsString('already using UTF8', $output);
    }

    /**
     * Everything is encoded twice, and is only readable using LATIN1
     */
    public function testPostgresqlLatin1Client(): void
    {
        $this->createPostgresql('UTF8');
        $this->writeConfiguration('LATIN1');
        $encode = static fn (string $text): string => mb_convert_encoding($text, 'UTF-8', 'ISO-8859-1');
        $this->insertNames(array_map($encode, self::NAMES));

        [$exitCode, $output] = $this->runCommand(['--force']);
        $this->assertSame(1, $exitCode, $output);
        $this->assertStringContainsString('the client charset is LATIN1', $output);
        $this->assertStringContainsString('--repair', $output);

        [$exitCode, $output] = $this->runCommand(['--repair'], [
            self::FIRST_PROMPT => 'yes',
            self::SERVERS_PROMPT => function () use ($encode): string {
                // Another server is still using the old configuration
                $this->pgColumn("INSERT INTO {$this->prefix}data_bkt_a_var VALUES (100, $1)", [$encode('è tardi')]);

                return 'yes';
            },
        ]);
        $this->assertSame(0, $exitCode, $output);
        $this->assertStringContainsString('clientCharset=UTF8', $output);
        $this->assertStringContainsString('clients.clientname (2): Å?Ã³dÅº => Łódź', $output);
        $this->assertSame('UTF8', $this->getClientCharset());
        $this->assertSame(self::NAMES, $this->getPostgresqlNames());
        $this->assertSame([...self::NAMES, 'è tardi'], $this->pgColumn("SELECT value FROM {$this->prefix}data_bkt_a_var ORDER BY id"));
    }

    /**
     * There's nothing to repair, but the charset still depends on the defaults of the server
     */
    public function testPostgresqlMissingConfiguration(): void
    {
        $this->createPostgresql('UTF8');
        $this->insertNames(self::NAMES);

        foreach ([[], ['--repair']] as $aOptions) {
            $this->writeConfiguration('');

            [$exitCode, $output] = $this->runCommand([...$aOptions, '--dry-run']);
            $this->assertSame(0, $exitCode, $output);
            $this->assertStringContainsString('clientCharset needs to be set to UTF8', $output);
            $this->assertSame('', $this->getClientCharset());

            [$exitCode, $output] = $this->runCommand($aOptions, [self::SAVE_PROMPT => 'no']);
            $this->assertSame(2, $exitCode, $output);
            $this->assertSame('', $this->getClientCharset());

            [$exitCode, $output] = $this->runCommand($aOptions, [self::SAVE_PROMPT => 'yes']);
            $this->assertSame(0, $exitCode, $output);
            $this->assertSame('UTF8', $this->getClientCharset());
        }

        $this->assertSame(self::NAMES, $this->getPostgresqlNames());
    }

    public function testPostgresqlDuplicates(): void
    {
        $this->createPostgresql('UTF8');
        $aStored = ['Perché', 'PerchÃ©', 'MÃ¼ller'];
        $this->insertNames($aStored);
        $this->pgColumn("CREATE UNIQUE INDEX convert_unique ON {$this->prefix}clients (clientname)");

        [$exitCode, $output] = $this->runCommand(['--force', '--repair']);
        $this->assertSame(1, $exitCode, $output);
        $this->assertStringContainsString('The database cannot be repaired', $output);
        $this->assertStringContainsString("{$this->prefix}clients (2): duplicate key", $output);
        $this->assertSame($aStored, $this->getPostgresqlNames());
    }

    /**
     * Nothing is repaired when the configuration can't be saved
     */
    public function testPostgresqlRollback(): void
    {
        $this->createPostgresql('UTF8');
        $this->writeConfiguration('LATIN1');
        $this->insertNames(['PerchÃ©']);
        $this->makeReadOnly();
        chmod($this->getConfigPath(), 0o644);

        [$exitCode, $output] = $this->runCommand(['--repair'], [self::FIRST_PROMPT => function (): string {
            chmod($this->getConfigPath(), 0o444);

            return 'yes';
        }]);
        $this->assertSame(1, $exitCode, $output);
        $this->assertStringContainsString('The text has not been changed', $output);
        $this->assertSame('LATIN1', $this->getClientCharset());
        $this->assertSame(['PerchÃ©'], $this->getPostgresqlNames());
    }

    private function connect(?string $database = null): \PgSql\Connection
    {
        $aConf = $GLOBALS['_MAX']['CONF']['database'];
        $aParams = [
            'host' => $aConf['host'],
            'port' => $aConf['port'],
            'user' => $aConf['username'],
            'password' => $aConf['password'],
            'dbname' => $database ?? $aConf['name'],
        ];
        $dsn = '';
        foreach (array_filter($aParams) as $name => $value) {
            $dsn .= "{$name}='" . addcslashes((string) $value, "'\\") . "' ";
        }

        $connection = pg_connect($dsn, PGSQL_CONNECT_FORCE_NEW);
        $this->assertNotFalse($connection);

        return $connection;
    }

    private function createPostgresql(string $encoding): void
    {
        if ('pgsql' !== $GLOBALS['_MAX']['CONF']['database']['type']) {
            $this->markTestSkipped('The test needs PostgreSQL');
        }

        $connection = $this->connect();
        @pg_query($connection, "DROP DATABASE IF EXISTS \"{$this->database}\"");
        if (!@pg_query($connection, "CREATE DATABASE \"{$this->database}\" ENCODING '{$encoding}' LC_COLLATE 'C' LC_CTYPE 'C' TEMPLATE template0")) {
            $this->markTestSkipped("The test needs to create the {$this->database} database, but it's not possible");
        }
        pg_close($connection);

        $this->pg = $this->connect($this->database);
        pg_set_client_encoding($this->pg, 'UTF8');
        $this->writeConfiguration($encoding);

        // Only the tables with the names being checked are required
        foreach (['clients' => 'clientname', 'campaigns' => 'campaignname', 'banners' => 'description', 'affiliates' => 'name', 'zones' => 'zonename'] as $table => $column) {
            $id = rtrim($table, 's') . 'id';
            $this->pgColumn("CREATE TABLE {$this->prefix}{$table} ({$id} INT NOT NULL PRIMARY KEY, {$column} VARCHAR(191), comments TEXT)");
        }
        $this->pgColumn("CREATE TABLE {$this->prefix}data_bkt_a_var (id INT NOT NULL PRIMARY KEY, value TEXT)");
        // For the maintenance lock
        $this->pgColumn("CREATE TABLE {$this->prefix}application_variable (name VARCHAR(255) NOT NULL PRIMARY KEY, value TEXT NOT NULL)");
        $this->pgColumn("INSERT INTO {$this->prefix}application_variable VALUES ('platform_hash', 'convert-charset')");
    }

    /**
     * @param string[] $aNames
     */
    private function insertNames(array $aNames): void
    {
        foreach ($aNames as $i => $name) {
            $this->pgColumn("INSERT INTO {$this->prefix}clients VALUES ($1, $2, NULL)", [$i + 1, $name]);
            $this->pgColumn("INSERT INTO {$this->prefix}data_bkt_a_var VALUES ($1, $2)", [$i + 1, $name]);
        }
    }

    /**
     * @return string[]
     */
    private function getPostgresqlNames(): array
    {
        return $this->pgColumn("SELECT clientname FROM {$this->prefix}clients ORDER BY clientid");
    }

    /**
     * @return string[]
     */
    private function pgColumn(string $sql, array $aParams = []): array
    {
        $result = pg_query_params($this->pg, $sql, $aParams);
        $this->assertNotFalse($result, pg_last_error($this->pg));

        return pg_num_fields($result) ? pg_fetch_all_columns($result) : [];
    }

    private function needMysql(): void
    {
        if (!$this->db instanceof \mysqli) {
            $this->markTestSkipped('The test needs MySQL');
        }
    }

    /**
     * Root can write to any file
     */
    private function makeReadOnly(): void
    {
        chmod($this->getConfigPath(), 0o444);
        clearstatcache();
        if (is_writable($this->getConfigPath())) {
            $this->markTestSkipped('The test cannot be run as root');
        }
    }

    private function assertUnchanged(string $clientCharset = 'latin1'): void
    {
        $this->assertSame($clientCharset, $this->getClientCharset());
        $this->assertSame([], $this->getExtraTables());
        $this->assertSame(self::NAMES, $this->getNames('latin1'));
    }

    private function createDatabase(): void
    {
        $aConf = $GLOBALS['_MAX']['CONF']['database'];

        try {
            $this->db = mysqli_connect($aConf['host'], $aConf['username'], $aConf['password'], null, (int) $aConf['port'], $aConf['socket'] ?: null) ?: null;
            $this->db?->query("DROP DATABASE IF EXISTS `{$this->database}`");
            $created = $this->db?->query("CREATE DATABASE `{$this->database}` CHARACTER SET latin1") && $this->db->select_db($this->database);
        } catch (\mysqli_sql_exception) {
            $created = false;
        }

        if (!$created) {
            $this->markTestSkipped("The test needs to create the {$this->database} database, but it's not possible");
        }

        // Only the tables with the names being checked are required
        foreach (['clients' => 'clientname', 'campaigns' => 'campaignname', 'banners' => 'description', 'affiliates' => 'name', 'zones' => 'zonename'] as $table => $column) {
            $id = rtrim($table, 's') . 'id';
            $this->query("CREATE TABLE {$this->prefix}{$table} ({$id} INT NOT NULL AUTO_INCREMENT PRIMARY KEY, {$column} VARCHAR(191), comments TEXT)");
        }
        $this->query("CREATE TABLE {$this->prefix}data_bkt_a_var (id INT NOT NULL PRIMARY KEY, value TEXT)");

        foreach (self::NAMES as $i => $name) {
            $id = $i + 1;
            $this->query("INSERT INTO {$this->prefix}clients VALUES ({$id}, '{$name}', NULL)");
            $this->query("INSERT INTO {$this->prefix}data_bkt_a_var VALUES ({$id}, '{$name}')");
        }
    }

    private function getConfigPath(): string
    {
        return MAX_PATH . '/var/' . self::HOST . '.conf.php';
    }

    private function writeConfiguration(string $clientCharset): void
    {
        $aConf = $GLOBALS['_MAX']['CONF'];
        $aConf['database']['name'] = $this->database;
        $aConf['databaseCharset'] = ['checkComplete' => '1', 'clientCharset' => $clientCharset];
        $aConf['table'] = ['data_bkt_a_var' => 'data_bkt_a_var'] + $aConf['table'];
        $aConf['ui']['enabled'] = '1';
        foreach (['admin', 'delivery', 'deliverySSL', 'images', 'imagesSSL'] as $name) {
            $aConf['webpath'][$name] = self::HOST . "/{$name}";
        }

        $this->assertTrue((new OA_Admin_Settings())->writeConfigArrayToFile($this->getConfigPath(), $aConf));
    }

    private function getClientCharset(): string
    {
        return parse_ini_file($this->getConfigPath(), true)['databaseCharset']['clientCharset'];
    }

    /**
     * @return string[]
     */
    private function getNames(string $charset): array
    {
        return $this->column("SELECT clientname FROM {$this->prefix}clients ORDER BY clientid", $charset);
    }

    /**
     * @return string[] The copies and the backups
     */
    private function getExtraTables(): array
    {
        return $this->column("SHOW TABLES LIKE 'zcs\\_%'");
    }

    private function query(string $sql, string $charset = 'latin1'): \mysqli_result|bool
    {
        $this->db->set_charset($charset);
        $result = $this->db->query($sql);
        $this->assertNotFalse($result, $this->db->error);

        return $result;
    }

    /**
     * @return string[]
     */
    private function column(string $sql, string $charset = 'latin1'): array
    {
        return array_column($this->query($sql, $charset)->fetch_all(), 0);
    }

    /**
     * @param string[] $aOptions
     * @param array<string, string|\Closure(): string> $aAnswers The answers, by prompt, in the expected order
     *
     * @return array{int, string} The exit code and the output
     */
    private function runCommand(array $aOptions = [], array $aAnswers = []): array
    {
        $log = tempnam(sys_get_temp_dir(), 'rv-convert-');
        $process = proc_open(
            [PHP_BINARY, '-d', 'memory_limit=-1', MAX_PATH . '/scripts/console', 'convert-charset', '-H', self::HOST, ...$aOptions],
            [['pipe', 'r'], ['file', $log, 'w'], ['file', $log, 'a']],
            $aPipes,
        );
        $this->assertIsResource($process);

        try {
            $offset = 0;
            $timeout = microtime(true) + 60;
            do {
                usleep(20000);
                $aStatus = proc_get_status($process);
                $output = file_get_contents($log);

                $prompt = array_key_first($aAnswers);
                if (null !== $prompt && false !== $position = strpos($output, $prompt, $offset)) {
                    $offset = $position + strlen($prompt);
                    $answer = array_shift($aAnswers);
                    fwrite($aPipes[0], ($answer instanceof \Closure ? $answer() : $answer) . "\n");
                }
            } while ($aStatus['running'] && microtime(true) < $timeout);

            if ($aStatus['running']) {
                proc_terminate($process);
                $this->fail("The command didn't finish: {$output}");
            }

            $this->assertSame([], array_keys($aAnswers), "Missing prompts: {$output}");

            return [$aStatus['exitcode'], file_get_contents($log)];
        } finally {
            fclose($aPipes[0]);
            proc_close($process);
            unlink($log);
        }
    }
}
