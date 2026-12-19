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

namespace RV\Tests\Unit\OA\Upgrade;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use ReflectionClass;
use OA_Upgrade;

require_once MAX_PATH . '/lib/OA/Upgrade/Upgrade.php';
#[Group('up')]
class IntegritySchemaTest extends TestCase
{
    public function testSchemaRestorationOnSuccessAndFailure(): void
    {
        foreach ([[], ['name' => 'plugin', 'schemaOld' => 'plugin/schema.xml']] as $schema) {
            foreach ([true, false] as $result) {
                // Isolate path restoration from database and schema initialization.
                $upgrader = (new ReflectionClass(OA_Upgrade::class))->newInstanceWithoutConstructor();
                $upgrader->oDBUpgrader = new OA_Upgrade_IntegritySchema_TestDB();
                $upgrader->oIntegrity = new OA_Upgrade_IntegritySchema_TestIntegrity();
                $upgrader->oIntegrity->result = $result;
                $upgrader->oLogger = new OA_Upgrade_IntegritySchema_TestLogger();
                $this->assertEquals($upgrader->_checkDBIntegrity('001', $schema), $result);
                $this->assertEquals(empty($schema) ? ['name' => 'tables_core'] : $schema, $upgrader->oIntegrity->schema);
                $this->assertEquals(empty($schema) ? 'original/schema/' : 'selected/schema/', $upgrader->oDBUpgrader->path_schema);
                $this->assertEquals(empty($schema) ? 'original/schema.xml' : 'selected/schema.xml', $upgrader->oDBUpgrader->file_schema);
                $this->assertEquals('original/changes/', $upgrader->oDBUpgrader->path_changes);
                $this->assertEquals('original/changes.xml', $upgrader->oDBUpgrader->file_changes);
            }
        }
    }
}
