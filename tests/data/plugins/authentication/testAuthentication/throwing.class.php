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

/**
 * An authentication plugin that throws the message of the login screen, for
 * the tests: showing the screen would end the script
 */
class Plugins_Authentication_TestAuthentication_Throwing extends Plugins_Authentication
{
    public function displayLogin($sMessage = '', $sessionID = 0, $inLineLogin = false)
    {
        throw new RuntimeException($sMessage);
    }
}
