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

class OA_Upgrade_IntegritySchema_TestDB
{
    public $path_schema = 'original/schema/';
    public $file_schema = 'original/schema.xml';
    public $path_changes = 'original/changes/';
    public $file_changes = 'original/changes.xml';

    public function checkPotentialUpgradeProblems()
    {
        return true;
    }
}
