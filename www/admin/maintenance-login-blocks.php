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

// Require the initialisation file
require_once '../../init.php';

// Required files
require_once MAX_PATH . '/www/admin/config.php';
require_once MAX_PATH . '/www/admin/lib-maintenance.inc.php';
require_once MAX_PATH . '/lib/OA/Admin/Template.php';

// Security check
OA_Permission::enforceAccount(OA_ACCOUNT_ADMIN);

$oRateLimiter = new \RV\Auth\LoginRateLimiter();

if ('POST' === $_SERVER['REQUEST_METHOD']) {
    OA_Permission::checkSessionToken();

    if ($oRateLimiter->release((int) ($_POST['release'] ?? 0))) {
        OA_Admin_UI::queueMessage($GLOBALS['strLoginBlocksReleased'], 'local', 'confirm', 0);
    } else {
        OA_Admin_UI::queueMessage($GLOBALS['strLoginBlocksNotFound'], 'local', 'info', 0);
    }

    OX_Admin_Redirect::redirect('maintenance-login-blocks.php');
}

$aBlocks = $oRateLimiter->getActiveBlocks();

phpAds_PageHeader("maintenance-index");
phpAds_MaintenanceSelection("login-blocks");

$oTpl = new OA_Admin_Template('maintenance-login-blocks.html');

$oTpl->assign('proxyWarning', OA_Auth::getUntrustedProxyWarning());
$oTpl->assign('intro', explode("\n", trim($GLOBALS['strLoginBlocksExplanation'])));
$oTpl->assign('groups', [
    [
        'type' => \RV\Auth\LoginRateLimiter::TYPE_USER,
        'title' => $GLOBALS['strLoginBlocksUsers'],
        'label' => $GLOBALS['strUsername'],
        'blocks' => $aBlocks[\RV\Auth\LoginRateLimiter::TYPE_USER],
    ],
    [
        'type' => \RV\Auth\LoginRateLimiter::TYPE_IP,
        'title' => $GLOBALS['strLoginBlocksIps'],
        'label' => $GLOBALS['strLoginBlocksIp'],
        'blocks' => $aBlocks[\RV\Auth\LoginRateLimiter::TYPE_IP],
    ],
]);
$oTpl->assign('token', phpAds_SessionGetToken());
$oTpl->display();

phpAds_PageFooter();
