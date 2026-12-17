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
require_once MAX_PATH . '/lib/OA/Cache/DeliveryCacheCommon.php';

// Security check
OA_Permission::enforceAccount(OA_ACCOUNT_ADMIN);

phpAds_registerGlobal('action');

$oCache = new OA_Cache_DeliveryCacheCommon();

$aNotice = null;
if (!empty($action) && $action == 'clear') {
    OA_Permission::checkSessionToken();
    $aNotice = $oCache->invalidateAll()
        ? ['type' => 'success', 'html' => htmlspecialchars($strDeliveryCacheCleared)]
        : ['type' => 'error', 'html' => htmlspecialchars($strDeliveryCacheClearFailed)];
}

$aIntro = [htmlspecialchars($strDeliveryCacheExplanation)];
$aActions = [];
if ($oCache->oCacheStorePlugin) {
    $aIntro[] = htmlspecialchars(sprintf($strDeliveryCacheStoredWith, $oCache->oCacheStorePlugin->getName()));
    $status = $oCache->oCacheStorePlugin->getStatus();
    if (is_array($status) && null === $aNotice) {
        // The plugins return their messages as markup
        $aNotice = ['type' => 'warning', 'html' => implode('<br>', $status)];
    }
    $aActions[] = ['url' => 'maintenance-cache.php?action=clear&token=' . urlencode(phpAds_SessionGetToken()), 'label' => $strClearDeliveryCache];
} else {
    $aIntro[] = htmlspecialchars($strDeliveryCacheNoStore);
}

phpAds_MaintenanceHeader('cache');

(new \RV\Admin\Template('maintenance/page.html.twig'))
    ->assign([
        'notice' => $aNotice,
        'intro' => $aIntro,
        'actions' => $aActions,
    ])
    ->display();

\RV\Admin\UI\Layout::showFooter();
