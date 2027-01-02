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

namespace RV\Tests\Integration\OA\Admin\UI;

use OA_Admin_UI_UserAccess;

require_once MAX_PATH . '/lib/OA/Admin/UI/UserAccess.php';
class UserAccessTestController extends OA_Admin_UI_UserAccess
{
    public function display()
    {
    }

    public function getRedirectUrl(): never
    {
        // Stop before the redirect exits the test runner, after changes have been saved.
        throw new UserAccessTestRedirect();
    }
}
