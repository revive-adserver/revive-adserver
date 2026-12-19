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

use OA_Dal_PasswordRecovery;
use DataObjects_Users;

require_once MAX_PATH . '/lib/OA/Dal/PasswordRecovery.php';
class OA_Dal_PasswordRecovery_TestDouble extends OA_Dal_PasswordRecovery
{
    public $user;
    public $ids = [];

    public function getUserFromRecoveryId(string $recoveryId): ?DataObjects_Users
    {
        $this->ids[] = $recoveryId;
        return $this->user;
    }
}
