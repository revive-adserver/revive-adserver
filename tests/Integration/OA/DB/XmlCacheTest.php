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

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use OA_DB;
use OA_DB_XmlCache;
use MDB2_Schema;

require_once MAX_PATH . '/lib/OA/DB.php';
require_once MAX_PATH . '/lib/OA/DB/Table.php';
require_once MAX_PATH . '/lib/OA/DB/XmlCache.php';
/**
 * A class for testing the OA_DB_Table class.
 *
 * @package    OpenXDB
 * @subpackage TestSuite
 */
#[Group('tbl')]
class XmlCacheTest extends TestCase
{
    public $oDbh;
    public $oCache;
    public $oSchema;

    protected function setUp(): void
    {
        $this->oDbh = OA_DB::singleton();
        $this->oCache = new OA_DB_XmlCache();
        $this->oSchema = MDB2_Schema::factory($this->oDbh, ['force_defaults' => false]);

        parent::setUp();
    }

    public function test_Etc(): void
    {
        foreach (glob(MAX_PATH . '/etc/tables_*.xml') as $fileName) {
            $result = $this->oSchema->parseDatabaseDefinitionFile($fileName, true);
            $this->assertIsArray($result, 'parsed definition is not an array: ' . $fileName);
            $cache = $this->oCache->get($fileName);
            $this->assertIsArray($cache, 'cached definition is not an array: ' . $fileName);
            $this->assertEquals($cache, $result, 'FILE: ' . $fileName);

            $this->_testPrimaryKey($result);
        }
    }

    /**
     * @todo Remove the hack for schema 049
     *
     */
    public function test_EtcChangesSchema(): void
    {
        foreach (glob(MAX_PATH . '/etc/changes/schema_tables_*.xml') as $fileName) {
            $result = $this->oSchema->parseDatabaseDefinitionFile($fileName, true);
            $this->assertIsArray($result, 'parsed definition is not an array: ' . $fileName);
            $cache = $this->oCache->get($fileName);
            $this->assertIsArray($cache, 'cached definition is not an array: ' . $fileName);
            $this->assertEquals($cache, $result, 'FILE: ' . $fileName);

            $this->_testPrimaryKey($result);
        }
    }

    public function test_EtcChangesChanges(): void
    {
        foreach (glob(MAX_PATH . '/etc/changes/changes_tables_*.xml') as $fileName) {
            $result = $this->oSchema->parseChangesetDefinitionFile($fileName);
            $this->assertIsArray($result, 'parsed definition is not an array: ' . $fileName);
            $cache = $this->oCache->get($fileName);
            $this->assertIsArray($cache, 'cached definition is not an array: ' . $fileName);
            $this->assertEquals($cache, $result, 'FILE: ' . $fileName);
        }
    }

    public function _testPrimaryKey($aSchema)
    {
        foreach ($aSchema['tables'] as $tableName => $aTable) {
            foreach ($aTable['indexes'] as $indexName => $aIndex) {
                if (!empty($aIndex['primary'])) {
                    $this->assertEquals("{$tableName}_pkey", $indexName);
                }
            }
        }
    }
}
