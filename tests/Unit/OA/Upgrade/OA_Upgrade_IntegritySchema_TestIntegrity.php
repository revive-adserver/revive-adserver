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

class OA_Upgrade_IntegritySchema_TestIntegrity
{
    public $oUpgrader;
    public $aTasksConstructiveAll = [];
    public $result = true;
    public $schema;

    public function checkIntegrityQuick($version, $schema)
    {
        $this->schema = $schema;
        $db = $this->oUpgrader->oDBUpgrader;
        $db->path_schema = 'selected/schema/';
        $db->file_schema = 'selected/schema.xml';
        $db->path_changes = 'temporary/changes/';
        $db->file_changes = 'temporary/changes.xml';
        return $this->result;
    }
}
