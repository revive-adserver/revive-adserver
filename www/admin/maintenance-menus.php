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

phpAds_registerGlobal('action', 'returnurl');

$aNotice = null;
if (!empty($action)) {
    OA_Permission::checkSessionToken();
    switch ($action) {
        case 'build':
            require_once(LIB_PATH . '/Extension/admin.php');
            $oExtensionManager = new OX_Extension_admin();
            $oExtensionManager->runTasksOnDemand();
            $aNotice = ['type' => 'success', 'html' => htmlspecialchars($strMenusCachedOk)];
            break;
        default:
    }
}

phpAds_MaintenanceHeader('menus');

(new \RV\Admin\Template('maintenance/page.html.twig'))
    ->assign([
        'notice' => $aNotice,
        'intro' => [$strMenusPrecis],
        'actions' => [['url' => 'maintenance-menus.php?action=build&token=' . urlencode(phpAds_SessionGetToken()), 'label' => $strRebuildMenuCache]],
    ])
    ->display();

\RV\Admin\UI\Layout::showFooter();
