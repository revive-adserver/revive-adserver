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

namespace RV\Tests\Integration\OA\DB;

use MDB2_Driver_Common;
use OA_DB;
use OA_DB_Charset;
use OA_DB_Table;
use PEAR_Error;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;

require_once RV_PATH . '/lib/RV.php';
require_once MAX_PATH . '/lib/OA.php';
require_once MAX_PATH . '/lib/OA/DB/Charset.php';
require_once MAX_PATH . '/lib/OA/DB/Table.php';

/**
 * A class for testing the OA_DB_Charset class.
 *
 * @package    OpenXDB
 * @subpackage TestSuite
 */
#[Group('db')]
class CharsetTest extends TestCase
{
    private const NAME_COLUMNS = [
        'clients' => 'clientname',
        'campaigns' => 'campaignname',
        'banners' => 'description',
        'affiliates' => 'name',
        'zones' => 'zonename',
    ];

    private array $aCharsetConf;
    private string $prefix;

    public function testMySQL(): void
    {
        $oDbh = OA_DB::singleton();

        if ($oDbh->dbsyntax !== 'mysql' && $oDbh->dbsyntax !== 'mysqli') {
            $this->markTestSkipped('The test needs MySQL');
        }

        $oDbc = OA_DB_Charset::factory($oDbh);
        $this->assertTrue((bool) $oDbc);

        $aVersion = $oDbh->getServerVersion();
        if (version_compare($aVersion['native'], '4.1.2', '<')) {
            return;
        }

        $this->assertTrue((bool) $oDbc->oDbh);

        //TODO: set the charset during database creation.
        //      Currently the character_set_server from my.ini
        //      is used as default during creation and the result
        //      of getDatabaseCharset() also depends on that value.
        //$this->assertEqual($oDbc->getDatabaseCharset(), 'utf8');

        $this->assertTrue((bool) $oDbc->getDatabaseCharset());
        $this->assertTrue((bool) $oDbc->getClientCharset());

        foreach (['utf8', 'latin1', 'utf8mb4', 'cp1251'] as $charset) {
            $this->assertTrue((bool) $oDbc->setClientCharset($charset));
            $this->assertEquals($oDbc->getClientCharset(), $charset);
        }

    }

    /**
     * The strings must be escaped using the same charset the server is using
     */
    public function testMySQLClientLibrary(): void
    {
        $oDbh = $this->getMySQL();
        $oDbc = OA_DB_Charset::factory($oDbh);

        foreach (['latin1' => 'latin1', 'utf8mb3' => 'utf8', 'utf8mb4' => 'utf8mb4'] as $charset => $expected) {
            $this->assertTrue($oDbc->setClientCharset($charset));
            $this->assertEquals($expected, mysqli_character_set_name($oDbh->getConnection()));
        }

        $this->assertInstanceOf(PEAR_Error::class, $oDbc->setClientCharset('nonsense'));
    }

    /**
     * @return array<string, array{?string, string, array<string, mixed>, string}>
     */
    public static function configurationProvider(): array
    {
        $aEmpty = ['checkComplete' => true, 'clientCharset' => ''];

        return [
            'new installation' => [null, 'latin1', ['checkComplete' => false], 'utf8mb4'],
            'latin1 tables, latin1 connection' => ['latin1', 'latin1', $aEmpty, 'latin1'],
            'latin1 tables, server upgraded to utf8mb4' => ['latin1', 'utf8mb4', $aEmpty, 'latin1'],
            'other tables' => ['cp1251', 'utf8mb4', $aEmpty, 'cp1251'],
            'utf8 tables, utf8mb4 connection' => ['utf8', 'utf8mb4', $aEmpty, 'utf8mb4'],
            'utf8 tables filled using latin1' => ['utf8', 'latin1', $aEmpty, 'latin1'],
            'utf8mb4 tables filled using latin1' => ['utf8mb4', 'latin1', $aEmpty, 'latin1'],
            'already set' => ['latin1', 'latin1', ['checkComplete' => true, 'clientCharset' => 'utf8'], 'utf8'],
        ];
    }

    #[DataProvider('configurationProvider')]
    public function testMySQLConfigurationValue(?string $tables, string $connection, array $aConf, string $expected): void
    {
        $oDbh = $this->getMySQL();
        $oDbc = OA_DB_Charset::factory($oDbh);
        $this->createClients($tables);

        $GLOBALS['_MAX']['CONF']['databaseCharset'] = $aConf;
        $oDbc->setClientCharset($connection);

        $this->assertEquals($expected, $oDbc->getConfigurationValue(false));
    }

    public function testMySQLTableOptions(): void
    {
        $oDbh = $this->getMySQL();
        $oDbc = OA_DB_Charset::factory($oDbh);

        $this->createClients(null);
        $this->assertNull($oDbc->getTablesCharset());
        $this->assertEquals('utf8mb4', $oDbc->getTableOptions()['charset']);

        foreach (['latin1' => 'latin1_general_ci', 'utf8mb4' => 'utf8mb4_unicode_ci'] as $charset => $collation) {
            $this->createClients($charset, $collation);
            $this->assertEquals(['charset' => $charset, 'collation' => $collation], $oDbc->getTablesCharset());

            // New tables match the existing ones, whatever the default charset is
            $oTable = new OA_DB_Table();
            $oTable->init(MAX_PATH . '/etc/tables_core.xml');
            $table = $oTable->createTable('campaigns');
            $this->assertNotFalse($table);
            $this->assertEquals($collation, $oDbh->queryOne("
                SELECT collation_name FROM information_schema.columns
                WHERE table_schema = DATABASE() AND table_name = '{$table}' AND column_name = 'campaignname'
            "));
            $oDbh->exec("DROP TABLE {$table}");
        }
    }

    /**
     * @return array<string, array{string, string, string, string[], string, ?string}>
     */
    public static function dataProvider(): array
    {
        $aNames = ['Perché', 'Müller & Söhne', 'Łódź', '広告代理店'];
        $aEmoji = ['Perché', 'Launch 🚀'];

        return [
            'no special characters' => ['utf8mb4', 'utf8mb4', 'utf8mb4', [], OA_DB_Charset::DATA_NONE, null],
            'utf8mb4' => ['utf8mb4', 'utf8mb4', 'utf8mb4', [...$aNames, ...$aEmoji], OA_DB_Charset::DATA_OK, null],
            'latin1 holding utf8' => ['latin1', 'latin1', 'latin1', $aNames, OA_DB_Charset::DATA_OK, null],
            'latin1 holding utf8, utf8mb4 connection' => ['latin1', 'latin1', 'utf8mb4', $aNames, OA_DB_Charset::DATA_WRONG, 'latin1'],
            'real latin1' => ['latin1', 'utf8mb4', 'utf8mb4', ['Perché'], OA_DB_Charset::DATA_OK, null],
            'real latin1, latin1 connection' => ['latin1', 'utf8mb4', 'latin1', ['Perché'], OA_DB_Charset::DATA_WRONG, 'utf8mb4'],
            'utf8mb4 filled using latin1' => ['utf8mb4', 'latin1', 'latin1', $aNames, OA_DB_Charset::DATA_OK, null],
            'utf8mb4 filled using latin1, utf8mb4 connection' => ['utf8mb4', 'latin1', 'utf8mb4', $aNames, OA_DB_Charset::DATA_WRONG, 'latin1'],
            'utf8mb4, latin1 connection' => ['utf8mb4', 'utf8mb4', 'latin1', $aNames, OA_DB_Charset::DATA_WRONG, 'utf8mb4'],
            'emoji, utf8 connection' => ['utf8mb4', 'utf8mb4', 'utf8', ['🚀'], OA_DB_Charset::DATA_WRONG, 'utf8mb4'],
        ];
    }

    #[DataProvider('dataProvider')]
    public function testMySQLCheckData(string $tables, string $written, string $connection, array $aNames, string $status, ?string $suggestion): void
    {
        $oDbh = $this->getMySQL();
        $oDbc = OA_DB_Charset::factory($oDbh);

        $this->createNames($tables);
        $this->insertNames($written, ['Plain', ...$aNames]);

        $oDbc->setClientCharset($connection);
        $aCheck = $oDbc->checkData();

        $this->assertSame($status, $aCheck['status']);
        $this->assertSame($suggestion, $aCheck['suggestion']);
        $this->assertCount(min(5, count($aNames)), $aCheck['samples']);
        if (OA_DB_Charset::DATA_OK === $status) {
            $this->assertSame(array_slice($aNames, 0, 5), $aCheck['samples']);
        }
    }

    public function testMySQLCheckMixedData(): void
    {
        $oDbh = $this->getMySQL();
        $oDbc = OA_DB_Charset::factory($oDbh);

        $this->createNames('utf8mb4');
        $this->insertNames('utf8mb4', ['Müller', 'Łódź']);
        $this->insertNames('latin1', ['Perché']);

        $oDbc->setClientCharset('utf8mb4');
        $this->assertSame([
            'status' => OA_DB_Charset::DATA_MIXED,
            'suggestion' => null,
            // The unreadable names come first
            'samples' => ['PerchÃ©', 'Müller'],
        ], $oDbc->checkData(2));
    }

    public function testPgSQLCheckData(): void
    {
        $oDbh = OA_DB::singleton();
        if ($oDbh->dbsyntax !== 'pgsql') {
            $this->markTestSkipped('The test needs PostgreSQL');
        }
        $oDbc = OA_DB_Charset::factory($oDbh);

        $this->createNames(null);
        $this->assertSame(OA_DB_Charset::DATA_NONE, $oDbc->checkData()['status']);

        $this->insertNames('UTF8', ["Plain\ttext", 'Perché', '広告代理店']);
        $this->assertSame(['status' => OA_DB_Charset::DATA_OK, 'suggestion' => null, 'samples' => ['Perché', '広告代理店']], $oDbc->checkData());

        // The database is unable to convert some of the names
        $oDbc->setClientCharset('LATIN1');
        $this->assertSame(['status' => OA_DB_Charset::DATA_WRONG, 'suggestion' => 'UTF8', 'samples' => []], $oDbc->checkData());

        // Names stored using the wrong client encoding
        $this->createNames(null);
        $this->insertNames('LATIN1', ['Perché', '広告代理店']);
        $this->assertSame(OA_DB_Charset::DATA_OK, $oDbc->checkData()['status']);
        $oDbc->setClientCharset('UTF8');
        $aCheck = $oDbc->checkData();
        $this->assertSame(OA_DB_Charset::DATA_WRONG, $aCheck['status']);
        $this->assertSame('LATIN1', $aCheck['suggestion']);
    }

    public function testIsReadable(): void
    {
        foreach (['Perché', 'Società', 'Łódź', '広告代理店', '🚀', '€ 100', 'São Paulo', 'ÃO'] as $text) {
            $this->assertTrue(OA_DB_Charset::isReadable($text), $text);
        }

        foreach (['Plain', 'Perch\xE9', 'PerchÃ©', 'â‚¬ 100', "\u{c5}\u{81}\u{c3}\u{b3}d\u{c5}\u{ba}"] as $text) {
            $this->assertFalse(OA_DB_Charset::isReadable(stripcslashes($text)), $text);
        }
    }

    public function testIsMatching(): void
    {
        $this->assertTrue(OA_DB_Charset::isMatching('utf8', 'utf8mb4'));
        $this->assertTrue(OA_DB_Charset::isMatching('utf8mb4', 'utf8mb3'));
        $this->assertTrue(OA_DB_Charset::isMatching('utf8', 'UTF8'));
        $this->assertTrue(OA_DB_Charset::isMatching('latin1', 'latin1'));
        $this->assertFalse(OA_DB_Charset::isMatching('latin1', 'utf8mb4'));
        $this->assertFalse(OA_DB_Charset::isMatching('utf8mb4', 'latin1'));
        $this->assertFalse(OA_DB_Charset::isMatching('', 'latin1'));
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->aCharsetConf = $GLOBALS['_MAX']['CONF']['databaseCharset'];
        $this->prefix = $GLOBALS['_MAX']['CONF']['table']['prefix'];
    }

    protected function tearDown(): void
    {
        $GLOBALS['_MAX']['CONF']['databaseCharset'] = $this->aCharsetConf;

        $oDbh = OA_DB::singleton();
        if ('test_charset_' === $GLOBALS['_MAX']['CONF']['table']['prefix']) {
            foreach (array_keys(self::NAME_COLUMNS) as $table) {
                $oDbh->exec("DROP TABLE IF EXISTS test_charset_{$table}");
            }
        }
        $GLOBALS['_MAX']['CONF']['table']['prefix'] = $this->prefix;
        OA_DB::setCharset($oDbh);

        parent::tearDown();
    }

    private function getMySQL(): MDB2_Driver_Common
    {
        $oDbh = OA_DB::singleton();

        if ($oDbh->dbsyntax === 'pgsql') {
            $this->markTestSkipped('The test needs MySQL');
        }

        return $oDbh;
    }

    private function getClientsTable(): string
    {
        return $GLOBALS['_MAX']['CONF']['table']['prefix'] . $GLOBALS['_MAX']['CONF']['table']['clients'];
    }

    /**
     * Create the tables containing the names, empty and with their own prefix
     */
    private function createNames(?string $charset): void
    {
        $oDbh = OA_DB::singleton();
        $GLOBALS['_MAX']['CONF']['table']['prefix'] = 'test_charset_';

        foreach (self::NAME_COLUMNS as $table => $column) {
            $oDbh->exec("DROP TABLE IF EXISTS test_charset_{$table}");
            $oDbh->exec("CREATE TABLE test_charset_{$table} ({$column} VARCHAR(255))" . ($charset ? " CHARACTER SET {$charset}" : ''));
        }
    }

    /**
     * @param string[] $aNames
     */
    private function insertNames(string $charset, array $aNames): void
    {
        $oDbh = OA_DB::singleton();
        OA_DB_Charset::factory($oDbh)->setClientCharset($charset);
        foreach ($aNames as $name) {
            $result = $oDbh->exec("INSERT INTO test_charset_clients VALUES ('{$name}')");
            $this->assertSame(1, $result);
        }
    }

    /**
     * Create just the table used to detect the charset, with its own prefix
     */
    private function createClients(?string $charset, ?string $collation = null): void
    {
        $oDbh = OA_DB::singleton();
        $GLOBALS['_MAX']['CONF']['table']['prefix'] = 'test_charset_';

        $oDbh->exec("DROP TABLE IF EXISTS {$this->getClientsTable()}");
        if (null !== $charset) {
            $oDbh->exec("CREATE TABLE {$this->getClientsTable()} (clientname VARCHAR(255)) CHARACTER SET {$charset}" . ($collation ? " COLLATE {$collation}" : ''));
        }
    }

    public function testPgSQL(): void
    {
        $oDbh = OA_DB::singleton();

        if ($oDbh->dbsyntax !== 'pgsql') {
            $this->markTestSkipped('The test needs PostgreSQL');
        }

        $oDbc = OA_DB_Charset::factory($oDbh);
        $this->assertTrue((bool) $oDbc);

        $this->assertTrue((bool) $oDbc->oDbh);
        $this->assertEquals('UTF8', $oDbc->getDatabaseCharset());
        $this->assertEquals('UTF8', $oDbc->getClientCharset());

        foreach (['LATIN1', 'UTF8', 'SJIS'] as $charset) {
            $this->assertTrue((bool) $oDbc->setClientCharset($charset));
            $this->assertEquals($oDbc->getClientCharset(), $charset);
        }

        $this->assertEquals($oDbc->getDatabaseCharset(), $oDbc->getConfigurationValue());
    }
}
