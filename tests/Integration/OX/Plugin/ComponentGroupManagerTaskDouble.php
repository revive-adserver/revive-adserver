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

namespace RV\Tests\Integration\OX\Plugin;

use OX_Plugin_ComponentGroupManager;

require_once MAX_PATH . '/lib/OX/Plugin/ComponentGroupManager.php';

class ComponentGroupManagerTaskDouble extends OX_Plugin_ComponentGroupManager
{
    public function task1()
    {
    }
    public function task2()
    {
    }
    public function untask1()
    {
    }
    public function untask2()
    {
    }
}
