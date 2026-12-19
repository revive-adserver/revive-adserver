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

namespace RV\Tests\Unit\OA\Admin;

use OA_Admin_PasswordRecovery;
use DataObjects_Users;

require_once MAX_PATH . '/lib/OA/Admin/PasswordRecovery.php';
class OA_Admin_PasswordRecovery_TestDouble extends OA_Admin_PasswordRecovery
{
    public $events = [];

    public function pageHeader(bool $isWelcomePage = false)
    {
        $this->events[] = ['header', $isWelcomePage];
    }

    public function pageFooter()
    {
        $this->events[] = ['footer'];
    }

    public function displayRecoveryRequestForm($errormessage = '')
    {
        $this->events[] = ['request', $errormessage];
    }

    public function displayRecoveryResetForm($id, DataObjects_Users $doUser, $errormessage = '')
    {
        $this->events[] = ['reset', $id, $doUser];
    }

    public function displayMessage($message)
    {
        $this->events[] = ['message', $message];
    }
}
