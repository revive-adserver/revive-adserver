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

namespace RV\Tests\Integration\RV\Dal\Charset;

use OA_DB;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use RV\Dal\Charset\Converter;
use RV\Tests\TestCase;

require_once MAX_PATH . '/lib/OA/DB/Charset.php';

#[Group('db')]
class ConverterTest extends TestCase
{
    private const NAMES = ['Perché', 'Müller & Söhne', 'Łódź', '広告代理店', 'Plain'];

    /** @var array<string, string> */
    private const TABLES = [
        'test_conv_clients' => 'clients',
        'test_conv_data_bkt_a_var' => 'data_bkt_a_var',
        'test_conv_data_raw' => 'data_raw_ad_click',
    ];

    private \mysqli $db;

    protected function setUp(): void
    {
        parent::setUp();

        if ('pgsql' === $GLOBALS['_MAX']['CONF']['database']['type']) {
            $this->markTestSkipped('The test needs MySQL');
        }

        $this->db = $this->connect('utf8mb4');
        $this->dropTables();
    }

    protected function tearDown(): void
    {
        if (isset($this->db)) {
            $this->dropTables();
            $this->db->close();
        }

        parent::tearDown();
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function sourceProvider(): array
    {
        return [
            'latin1 holding utf8' => ['latin1', 'latin1'],
            'real latin1' => ['latin1', 'utf8mb4'],
            'double-encoded utf8' => ['utf8', 'latin1'],
            'double-encoded utf8mb4' => ['utf8mb4', 'latin1'],
            'real utf8' => ['utf8', 'utf8'],
        ];
    }

    #[DataProvider('sourceProvider')]
    public function testConvert(string $charset, string $source): void
    {
        // Real latin1 can't store everything
        $aNames = 'latin1' === $charset && 'latin1' !== $source ? ['Perché', 'Müller', 'Plain'] : self::NAMES;
        $this->createTables($charset, $source, $aNames);

        $aProgress = [];
        $converter = new Converter($this->db, $source, self::TABLES);
        $this->assertSame(['test_conv_clients', 'test_conv_data_bkt_a_var'], $converter->getTables());
        $this->assertGreaterThan(0, $converter->getSize());
        $this->assertSame([], $converter->check());
        $converter->copy(function (string $table) use (&$aProgress): void {
            $aProgress[] = $table;
        });
        $this->assertSame($converter->getTables(), $aProgress);
        $this->assertSame([], $converter->refresh());
        $converter->swap();
        $this->assertSame([], $converter->catchUp());
        $converter->fixLateVariables();

        $this->assertSame($aNames, $this->column('SELECT clientname FROM test_conv_clients ORDER BY clientid'));
        $this->assertSame($aNames, $this->column('SELECT value FROM test_conv_data_bkt_a_var ORDER BY id'));
        $this->assertSame(['utf8mb4'], $this->column("
            SELECT DISTINCT character_set_name FROM information_schema.columns
            WHERE table_schema = DATABASE() AND table_name = 'test_conv_clients' AND character_set_name IS NOT NULL
        "));

        $this->assertSame(['zcs_old_test_conv_clients', 'zcs_old_test_conv_data_bkt_a_var'], Converter::getBackups($this->db, array_keys(self::TABLES)));

        // Nothing more to do
        $this->assertSame([], (new Converter($this->db, 'utf8mb4', self::TABLES))->getTables());
    }

    public function testDefinition(): void
    {
        $this->db->query("
            CREATE TABLE test_conv_clients (
                id INT NOT NULL AUTO_INCREMENT,
                clientname VARCHAR(191) CHARACTER SET utf8 NOT NULL DEFAULT 'a CHARACTER SET latin1',
                token VARCHAR(20) CHARACTER SET latin1 COLLATE latin1_bin DEFAULT NULL,
                comments TEXT COMMENT ' COLLATE it''s_bin',
                contents LONGBLOB,
                status ENUM('t','f') NOT NULL DEFAULT 't',
                PRIMARY KEY (id),
                UNIQUE KEY token (token),
                KEY name (clientname, id),
                KEY comments (comments(20))
            ) ENGINE=InnoDB ROW_FORMAT=COMPACT AUTO_INCREMENT=500 CHARACTER SET latin1 COMMENT='DEFAULT CHARSET=latin1'
        ");
        $this->db->query("INSERT INTO test_conv_clients (contents, token) VALUES (X'00FF80', 'a'), (NULL, 'A')");

        $converter = new Converter($this->db, 'latin1', ['test_conv_clients' => 'clients']);
        $this->assertSame([], $converter->check());
        $converter->copy();
        $converter->swap();

        $getIndexes = fn (string $table): array => array_map(
            static fn (array $aRow): array => array_diff_key($aRow, array_flip(['Table', 'Cardinality'])),
            $this->db->query("SHOW INDEX FROM {$table}")->fetch_all(MYSQLI_ASSOC),
        );
        $this->assertSame($getIndexes('zcs_old_test_conv_clients'), $getIndexes('test_conv_clients'));

        $sql = $this->db->query('SHOW CREATE TABLE test_conv_clients')->fetch_row()[1];
        $this->assertStringContainsString("DEFAULT 'a CHARACTER SET latin1'", $sql);
        $this->assertStringContainsString("COMMENT ' COLLATE it''s_bin'", $sql);
        $this->assertStringContainsString("COMMENT='DEFAULT CHARSET=latin1'", $sql);
        $this->assertStringContainsString('ROW_FORMAT=DYNAMIC', $sql);
        $this->assertStringContainsString('AUTO_INCREMENT=502', $sql);
        $this->assertMatchesRegularExpression('/`comments` text /', $sql);
        $this->assertSame(['utf8mb4_bin'], $this->column("
            SELECT collation_name FROM information_schema.columns
            WHERE table_schema = DATABASE() AND table_name = 'test_conv_clients' AND column_name = 'token'
        "));
        $this->assertSame(['00FF80', null], $this->column('SELECT HEX(contents) FROM test_conv_clients ORDER BY id'));
    }

    public function testInvalidText(): void
    {
        $this->createTables('latin1', 'latin1', ['Perché', "Perch\xE9", "cut \xE6\x9F", serialize(["\xE0"])]);

        $converter = new Converter($this->db, 'latin1', self::TABLES);
        $this->assertSame([
            'test_conv_clients.clientname (2): invalid text: Perch\xE9',
            'test_conv_clients.clientname (3): invalid text: cut \xE6\x9F',
            'test_conv_clients.clientname (4): invalid text: a:1:{i:0;s:1:"\xE0";}',
        ], array_slice($converter->check(), 0, 3));
        $converter->dropCopies();

        $converter = new Converter($this->db, 'latin1', self::TABLES, true);
        $this->assertSame([], $converter->check());
        $converter->copy();
        $converter->swap();

        $aExpected = ['Perché', 'Perché', 'cut æŸ', serialize(['à'])];
        $this->assertSame($aExpected, $this->column('SELECT clientname FROM test_conv_clients ORDER BY clientid'));
        $this->assertSame($aExpected, $this->column('SELECT value FROM test_conv_data_bkt_a_var ORDER BY id'));
        $this->assertSame(['1', '2', '3', '4'], $this->column('SELECT clientid FROM test_conv_clients ORDER BY clientid'));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function mixedProvider(): array
    {
        return ['latin1 client' => ['latin1'], 'utf8mb4 client' => ['utf8mb4']];
    }

    /**
     * Some values were encoded twice, others stored properly
     */
    #[DataProvider('mixedProvider')]
    public function testMixedText(string $source): void
    {
        $this->createTables('utf8mb4', 'latin1', ['Perché', '広告']);
        $this->db->query("INSERT INTO test_conv_clients VALUES (3, 'Müller'), (4, '広告代理店'), (5, '某 è'), (6, 'Plain'), (7, NULL)");
        $this->db->query('CREATE UNIQUE INDEX name ON test_conv_clients (clientname)');

        if ('latin1' === $source) {
            $this->assertSame([
                'test_conv_clients.clientname (3): invalid text: M\xFCller',
                "test_conv_clients.clientname (4): invalid text, some characters don't exist in latin1: 広告代理店",
                "test_conv_clients.clientname (5): invalid text, some characters don't exist in latin1: 某 è",
            ], (new Converter($this->db, $source, self::TABLES))->check());
        }

        $converter = new Converter($this->db, $source, self::TABLES, true);
        $this->assertSame([], $converter->check());

        // What doesn't look right to the current clients
        $this->assertSame('latin1' === $source ? [3, [
            'test_conv_clients.clientname (3): M?ller => Müller',
            'test_conv_clients.clientname (4): ????? => 広告代理店',
            'test_conv_clients.clientname (5): ? ? => 某 è',
        ]] : [4, [
            'test_conv_clients.clientname (1): PerchÃ© => Perché',
            'test_conv_clients.clientname (2): åºƒå‘Š => 広告',
            'test_conv_data_bkt_a_var.value (1, 127.0.0.1): PerchÃ© => Perché',
            'test_conv_data_bkt_a_var.value (2, 127.0.0.1): åºƒå‘Š => 広告',
        ]], $converter->getRepairs());

        $converter->copy();
        $converter->swap();
        $this->assertSame([], $converter->catchUp());
        $this->assertSame(0, $converter->fixLateVariables());

        $this->assertSame(['Perché', '広告', 'Müller', '広告代理店', '某 è', 'Plain', null], $this->column('SELECT clientname FROM test_conv_clients ORDER BY clientid'));
        $this->assertSame(['Perché', '広告'], $this->column('SELECT value FROM test_conv_data_bkt_a_var ORDER BY id'));
    }

    /**
     * latin1 tables used by both latin1 and utf8 clients
     */
    #[DataProvider('mixedProvider')]
    public function testMixedLatin1(string $source): void
    {
        $this->createTables('latin1', 'latin1', ['Perché', '広告']);
        $this->db->query("INSERT INTO test_conv_clients VALUES (3, 'Müller')");

        $converter = new Converter($this->db, $source, self::TABLES, true);
        $this->assertSame([], $converter->check());
        $converter->copy();
        $converter->swap();
        $this->assertSame(['Perché', '広告', 'Müller'], $this->column('SELECT clientname FROM test_conv_clients ORDER BY clientid'));
    }

    public function testTooLong(): void
    {
        $this->createTables('latin1', 'utf8mb4', [str_repeat('é', 100)]);
        $this->db->query("INSERT INTO test_conv_data_bkt_a_var VALUES (2, 'a', REPEAT('é', 32767)), (3, 'a', REPEAT('é', 32768))");

        $this->assertSame(
            ['test_conv_data_bkt_a_var.value (3, a): the text would be too long'],
            (new Converter($this->db, 'utf8mb4', self::TABLES))->check(),
        );
    }

    public function testCheck(): void
    {
        $this->createTables('latin1', 'latin1', ['Rene', 'René', 'Other']);
        $this->db->query('CREATE UNIQUE INDEX name ON test_conv_clients (clientname)');
        $this->db->query('CREATE TABLE zcs_old_test_conv_clients (id INT)');

        $this->assertSame([
            'test_conv_clients: there is already a backup from a previous conversion',
            'test_conv_clients: these values would be the same for the unique index name: Rene, René',
        ], (new Converter($this->db, 'latin1', self::TABLES))->check());
    }

    public function testChanges(): void
    {
        $this->createTables('latin1', 'latin1', self::NAMES);
        $old = $this->connect('latin1');

        $converter = new Converter($this->db, 'latin1', self::TABLES);
        $converter->check();
        $converter->copy();

        // While waiting for the confirmation
        $old->query("UPDATE test_conv_clients SET clientname = 'Società' WHERE clientid = 1");
        $this->assertSame(['test_conv_clients'], $converter->refresh());
        $this->assertSame([], $converter->refresh());

        // Just before the swap
        $old->query("INSERT INTO test_conv_clients VALUES (100, 'Última')");
        $old->query("INSERT INTO test_conv_data_bkt_a_var VALUES (100, 'è', 'Última')");
        $converter->swap();

        // Just after the swap, still using the old charset
        $old->query("INSERT INTO test_conv_data_bkt_a_var VALUES (101, 'b', '某 tardi: è')");
        $this->db->query("INSERT INTO test_conv_data_bkt_a_var VALUES (102, 'c', '某 è'), (103, 'd', 'è')");

        $this->assertSame(['test_conv_clients'], $converter->catchUp());
        $this->assertSame(1, $converter->fixLateVariables());

        $this->assertSame(['Società', ...array_slice(self::NAMES, 1), 'Última'], $this->column('SELECT clientname FROM test_conv_clients ORDER BY clientid'));
        $this->assertSame([...self::NAMES, 'Última', '某 tardi: è', '某 è', 'è'], $this->column('SELECT value FROM test_conv_data_bkt_a_var ORDER BY id'));
        $old->close();
    }

    /**
     * Someone could still be using the interface: sessions must be the ones at the time of the swap
     */
    public function testSessions(): void
    {
        $this->db->query('CREATE TABLE test_conv_session (sessionid VARCHAR(32) NOT NULL PRIMARY KEY, sessiondata TEXT) CHARACTER SET latin1');
        $old = $this->connect('latin1');
        $old->query("INSERT INTO test_conv_session VALUES ('changed', 'before'), ('deleted', 'è'), ('same', 'è')");

        $converter = new Converter($this->db, 'latin1', ['test_conv_session' => 'session']);
        $converter->check();
        $converter->copy();

        $old->query("UPDATE test_conv_session SET sessiondata = 'after: è' WHERE sessionid = 'changed'");
        $old->query("DELETE FROM test_conv_session WHERE sessionid = 'deleted'");
        $old->query("INSERT INTO test_conv_session VALUES ('new', 'è')");
        $old->close();

        $this->assertSame([], $converter->refresh());
        $this->assertNull($converter->swap());

        $aExpected = ['after: è', 'è', 'è'];
        $this->assertSame($aExpected, $this->column('SELECT sessiondata FROM test_conv_session ORDER BY sessionid'));

        // Changes made after the swap are kept
        $this->db->query("UPDATE test_conv_session SET sessiondata = 'later' WHERE sessionid = 'changed'");
        $this->assertSame([], $converter->catchUp());
        $this->assertSame(['later', 'è', 'è'], $this->column('SELECT sessiondata FROM test_conv_session ORDER BY sessionid'));
    }

    public function testNothingToConvert(): void
    {
        $this->createTables('latin1', 'latin1', []);

        $converter = new Converter($this->db, 'latin1', ['test_conv_data_raw' => 'data_raw_ad_click']);
        $this->assertSame([], $converter->getTables());
        $this->assertSame([], $converter->check());
        $converter->copy();
        $this->assertSame([], $converter->refresh());
        $converter->swap();
        $this->assertSame([], $converter->catchUp());
        $this->assertSame(0, $converter->fixLateVariables());
        $converter->rollback();
        $converter->dropCopies();
        $this->assertSame([], $this->column("SHOW TABLES LIKE 'zcs\\_%'"));
    }

    public function testRollback(): void
    {
        $this->createTables('latin1', 'latin1', self::NAMES);

        $converter = new Converter($this->db, 'latin1', self::TABLES);
        $converter->check();
        $converter->copy();
        $converter->swap();
        $converter->rollback();
        $converter->dropCopies();

        $this->assertSame([], $this->column("SHOW TABLES LIKE 'zcs\\_%'"));
        $old = $this->connect('latin1');
        $this->assertSame(self::NAMES, array_column($old->query('SELECT clientname FROM test_conv_clients ORDER BY clientid')->fetch_all(), 0));
        $old->close();
    }

    /**
     * Statistics are converted only when they contain some text
     */
    public function testStatistics(): void
    {
        $this->createTables('latin1', 'latin1', ['Plain']);
        $old = $this->connect('latin1');
        $old->query("INSERT INTO test_conv_data_raw VALUES ('città')");
        $old->close();

        $this->assertSame(array_keys(self::TABLES), (new Converter($this->db, 'latin1', self::TABLES))->getTables());
    }

    /**
     * @param string[] $aNames
     */
    private function createTables(string $charset, string $source, array $aNames): void
    {
        $this->db->query("CREATE TABLE test_conv_clients (clientid INT NOT NULL AUTO_INCREMENT PRIMARY KEY, clientname VARCHAR(191)) CHARACTER SET {$charset}");
        $this->db->query("CREATE TABLE test_conv_data_bkt_a_var (id INT NOT NULL, server_ip VARCHAR(16) NOT NULL, value TEXT, PRIMARY KEY (id, server_ip)) CHARACTER SET {$charset}");
        $this->db->query("CREATE TABLE test_conv_data_raw (page VARCHAR(255)) CHARACTER SET {$charset}");
        $this->db->query("INSERT INTO test_conv_data_raw VALUES ('ASCII')");

        $client = $this->connect($source);
        foreach ($aNames as $i => $name) {
            $name = $client->real_escape_string($name);
            $id = $i + 1;
            $this->assertTrue($client->query("INSERT INTO test_conv_clients VALUES ({$id}, '{$name}')"));
            $this->assertTrue($client->query("INSERT INTO test_conv_data_bkt_a_var VALUES ({$id}, '127.0.0.1', '{$name}')"));
        }
        $client->close();
    }

    private function dropTables(): void
    {
        foreach ([...array_keys(self::TABLES), 'test_conv_session'] as $table) {
            $this->db->query("DROP TABLE IF EXISTS {$table}, " . Converter::COPY_PREFIX . $table . ', ' . Converter::BACKUP_PREFIX . $table);
        }
    }

    private function column(string $sql): array
    {
        return array_column($this->db->query($sql)->fetch_all(), 0);
    }

    /**
     * The converter changes some session variables, which must not affect the other tests
     */
    private function connect(string $charset): \mysqli
    {
        $oDbh = OA_DB::singleton();
        $aConf = $GLOBALS['_MAX']['CONF']['database'];

        $db = mysqli_connect($aConf['host'], $aConf['username'], $aConf['password'], $oDbh->getDatabase(), (int) $aConf['port'], $aConf['socket'] ?: null);
        $db->set_charset($charset);
        $db->query("SET SESSION sql_mode = ''");

        return $db;
    }
}
