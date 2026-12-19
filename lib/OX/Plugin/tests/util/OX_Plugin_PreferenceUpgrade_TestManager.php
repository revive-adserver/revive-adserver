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

class OX_Plugin_PreferenceUpgrade_TestManager
{
    public $calls = [];
    public $registerResult = true;
    public $unregisterResult = true;

    public function _registerPreferences($name, $preferences)
    {
        $this->calls[] = ['register', $name, $preferences];
        return $this->registerResult;
    }

    public function _unregisterPreferences($name, $preferences)
    {
        $this->calls[] = ['unregister', $name, $preferences];
        return $this->unregisterResult;
    }
}
