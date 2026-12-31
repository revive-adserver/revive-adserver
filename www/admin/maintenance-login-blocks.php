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
$proxyWarning = OA_Auth::getUntrustedProxyWarning();

phpAds_MaintenanceHeader('login-blocks');

(new \RV\Admin\Template('maintenance/login-blocks.html.twig'))
    ->assign([
        'notice' => null === $proxyWarning ? null : ['type' => 'warning', 'html' => $proxyWarning],
        'intro' => explode("\n", trim($GLOBALS['strLoginBlocksExplanation'])),
        'groups' => [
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
        ],
        'token' => phpAds_SessionGetToken(),
    ])
    ->display();

\RV\Admin\UI\Layout::showFooter();
