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
require_once MAX_PATH . '/lib/OA/Dal.php';
require_once MAX_PATH . '/www/admin/config.php';
require_once MAX_PATH . '/www/admin/lib-banner.inc.php';
require_once MAX_PATH . '/www/admin/lib-banner-cache.inc.php';
require_once MAX_PATH . '/www/admin/lib-maintenance.inc.php';
require_once MAX_PATH . '/www/admin/lib-banner.inc.php';


// Security check
OA_Permission::enforceAccount(OA_ACCOUNT_ADMIN);

phpAds_registerGlobal('action', 'returnurl');

/*-------------------------------------------------------*/
/* Main code                                             */
/*-------------------------------------------------------*/

$aGroups = [];
$aRepair = null;
$aIntro = [];

if (!empty($action) && ($action == 'Rebuild')) {
    OA_Permission::checkSessionToken();
    $result = processBanners(true);
    if (empty($result['errors'])) {
        if (empty($returnurl)) {
            $returnurl = 'maintenance-banners-check.php';
        }
        OX_Admin_Redirect::redirect($returnurl);
    }

    // The banners which could not be rebuilt
    $aBanners = [];
    $aCampaigns = [];
    foreach ($result['errors'] as $error) {
        if (!isset($aCampaigns[$error['campaignid']])) {
            $doCampaigns = OA_Dal::factoryDO('campaigns');
            $aCampaigns[$error['campaignid']] = $doCampaigns->get($error['campaignid']) ? $doCampaigns->toArray() : [];
        }
        $aBanners[] = [
            'url' => 'banner-edit.php?' . http_build_query([
                'clientid' => $aCampaigns[$error['campaignid']]['clientid'] ?? '',
                'campaignid' => $error['campaignid'],
                'bannerid' => $error['bannerid'],
            ]),
            'label' => $error['description'],
        ];
    }
    $aIntro[] = $GLOBALS['strBannerCacheErrorsFound'];
    $aGroups[] = ['title' => '', 'items' => $aBanners, 'valid' => ''];
} else {
    $result = processBanners(false);
    if (!empty($result['errors']) || !empty($result['different'])) {
        $aRepair = [
            'html' => $GLOBALS['strBannerCacheDifferencesFound'],
            'label' => $GLOBALS['strBannerCacheRebuildButton'],
            'action' => 'Rebuild',
            'token' => phpAds_SessionGetToken(),
        ];
    } else {
        $aGroups[] = ['title' => '', 'items' => [], 'valid' => $GLOBALS['strBannerCacheOK']];
    }
}

phpAds_MaintenanceHeader('banners');

(new \RV\Admin\Template('maintenance/check.html.twig'))
    ->assign([
        'intro' => $aIntro,
        'groups' => $aGroups,
        'repair' => $aRepair,
    ])
    ->display();

\RV\Admin\UI\Layout::showFooter();
