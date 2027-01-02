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
require_once MAX_PATH . '/lib/max/other/common.php';
require_once MAX_PATH . '/lib/max/other/html.php';
require_once MAX_PATH . '/www/admin/lib-zones.inc.php';
require_once MAX_PATH . '/lib/max/Admin_DA.php';
require_once MAX_PATH . '/lib/OA/Maintenance/Priority.php';

// Security check
OA_Permission::enforceAccount(OA_ACCOUNT_MANAGER, OA_ACCOUNT_TRAFFICKER);
OA_Permission::enforceAccessToObject('affiliates', $affiliateid);
OA_Permission::enforceAccessToObject('zones', $zoneid);

if (OA_Permission::isAccount(OA_ACCOUNT_TRAFFICKER)) {
    OA_Permission::enforceAllowed(OA_PERM_ZONE_LINK);
}

/*-------------------------------------------------------*/
/* Store preferences									 */
/*-------------------------------------------------------*/
$session['prefs']['inventory_entities'][OA_Permission::getEntityId()]['affiliateid'] = $affiliateid;
phpAds_SessionDataStore();

// Get input parameters
$pref = &$GLOBALS['_MAX']['PREF'];
$publisherId = (int) MAX_getValue('affiliateid');
$zoneId = (int) MAX_getValue('zoneid');
$advertiserId = (int) MAX_getValue('clientid');
$placementId = (int) MAX_getValue('campaignid');
$adId = (int) MAX_getValue('bannerid');
$action = MAX_getValue('action');
// Only accept positive integer IDs as keys
$aCurrent = array_filter(
    (array) MAX_getValue('includebanner', []),
    fn ($id) => is_int($id) && $id > 0,
    ARRAY_FILTER_USE_KEY,
);
$hideInactive = MAX_getStoredValue('hideinactive', ($pref['ui_hide_inactive'] == true), null, true);
$listorder = MAX_getStoredValue('listorder', 'name');
$orderdirection = MAX_getStoredValue('orderdirection', 'up');
$selection = MAX_getValue('selection');
$showMatchingAds = MAX_getStoredValue('showbanners', ($pref['ui_show_matching_banners'] == true), null, true);
$showParentPlacements = MAX_getStoredValue('showcampaigns', ($pref['ui_show_matching_banners_parents'] == true), null, true);
$submit = MAX_getValue('submit');
$view = MAX_getStoredValue('view', 'placement');

$aZone = Admin_DA::getZone($zoneId);

if ($aZone['type'] == MAX_ZoneEmail) {
    $view = 'ad';
}

// Initialise some parameters
$pageName = basename($_SERVER['SCRIPT_NAME']);
$agencyId = OA_Permission::getAgencyId();
$aEntities = ['affiliateid' => $publisherId, 'zoneid' => $zoneId];

if (isset($action)) {
    OA_Permission::checkSessionToken();

    $result = true;
    if ($action == 'set' && $view == 'placement' && !empty($placementId)) {
        $aLinkedPlacements = Admin_DA::getPlacementZones(['zone_id' => $zoneId], false, 'placement_id');
        if (!isset($aLinkedPlacements[$placementId])) {
            OA_Permission::enforceTrue(Admin_DA::canLinkPlacementToZone($zoneId, $placementId));
            Admin_DA::addPlacementZone(['zone_id' => $zoneId, 'placement_id' => $placementId]);
        }

        MAX_addLinkedAdsToZone($zoneId, $placementId);

        // Queue confirmation message
        $translation = new OX_Translation();
        $translated_message = $translation->translate($GLOBALS['strZoneLinkedCampaign'], [
            MAX::constructURL(MAX_URL_ADMIN, 'zone-edit.php?affiliateid=' . $publisherId . '&zoneid=' . $zoneId),
            htmlspecialchars($aZone['name']),
        ]);
        OA_Admin_UI::queueMessage($translated_message, 'local', 'confirm', 0);
    } elseif ($action == 'set' && $view == 'ad' && !empty($adId)) {
        $aLinkedAds = Admin_DA::getAdZones(['zone_id' => $zoneId], false, 'ad_id');
        if (!isset($aLinkedAds[$adId])) {
            $result = Admin_DA::addAdZone(['zone_id' => $zoneId, 'ad_id' => $adId]);
        }
        if (!PEAR::isError($result)) {
            // Queue confirmation message
            $translation = new OX_Translation();
            $translated_message = $translation->translate($GLOBALS['strZoneLinkedBanner'], [
                MAX::constructURL(MAX_URL_ADMIN, 'zone-edit.php?affiliateid=' . $publisherId . '&zoneid=' . $zoneId),
                htmlspecialchars($aZone['name']),
            ]);
            OA_Admin_UI::queueMessage($translated_message, 'local', 'confirm', 0);
        }
    } elseif ($action == 'remove' && !empty($placementId) && empty($adId)) {
        Admin_DA::deletePlacementZones(['zone_id' => $zoneId, 'placement_id' => $placementId]);

        // Queue confirmation message
        $translation = new OX_Translation();
        $translated_message = $translation->translate($GLOBALS['strZoneRemovedCampaign'], [
            MAX::constructURL(MAX_URL_ADMIN, 'zone-edit.php?affiliateid=' . $publisherId . '&zoneid=' . $zoneId),
            htmlspecialchars($aZone['name']),
        ]);
        OA_Admin_UI::queueMessage($translated_message, 'local', 'confirm', 0);
    } elseif ($action == 'remove' && !empty($adId) && empty($placementId)) {
        Admin_DA::deleteAdZones(['zone_id' => $zoneId, 'ad_id' => $adId]);

        // Queue confirmation message
        $translation = new OX_Translation();
        $translated_message = $translation->translate($GLOBALS['strZoneRemovedBanner'], [
            MAX::constructURL(MAX_URL_ADMIN, 'zone-edit.php?affiliateid=' . $publisherId . '&zoneid=' . $zoneId),
            htmlspecialchars($aZone['name']),
        ]);
        OA_Admin_UI::queueMessage($translated_message, 'local', 'confirm', 0);
    }
    if (!PEAR::isError($result)) {
        // Run the Maintenance Priority Engine process
        OA_Maintenance_Priority::scheduleRun();

        Header("Location: zone-include.php?affiliateid=$publisherId&zoneid=$zoneId");
        exit;
    }
}

if (isset($submit)) {
    OA_Permission::checkSessionToken();

    switch ($view) {
        case 'placement':
            $aPrevious = Admin_DA::getPlacementZones(['zone_id' => $zoneId]);
            $key = 'placement_id';
            break;
        case 'ad':
            $aPrevious = Admin_DA::getAdZones(['zone_id' => $zoneId]);
            $key = 'ad_id';
            break;
    }

    // First, remove any placements/adverts that should be deleted.
    if (!empty($aPrevious)) {
        foreach ($aPrevious as $aZoneAssoc) {
            $id = $aZoneAssoc[$key];
            if (empty($aCurrent[$id])) {
                // The user has removed this zone link
                $aParameters = ['zone_id' => $zoneId, $key => $id];
                if ($view == 'placement') {
                    Admin_DA::deletePlacementZones($aParameters);
                } else {
                    Admin_DA::deleteAdZones($aParameters);
                }
            } else {
                // Remove this key, because it is already there and does not need to be added again.
                unset($aCurrent[$id]);
            }
        }
    }

    $addResult = true;
    if (!empty($aCurrent)) {
        foreach ($aCurrent as $id => $value) {
            $aVariables = ['zone_id' => $zoneId, $key => $id];
            if ($view == 'placement') {
                OA_Permission::enforceTrue(Admin_DA::canLinkPlacementToZone($zoneId, $id));
                $addResult = Admin_DA::addPlacementZone($aVariables);
            } else {
                $addResult = Admin_DA::addAdZone($aVariables);
            }
        }
    }

    if (!$addResult) {
        Header("Location: zone-include.php?affiliateid=$publisherId&zoneid=$zoneId");
        exit;
    }
    // Move on to the next page
    Header("Location: zone-probability.php?affiliateid=$publisherId&zoneid=$zoneId");
    exit;
}
// Display initial parameters...
$aOtherPublishers = Admin_DA::getPublishers(['agency_id' => $agencyId]);
$aOtherZones = Admin_DA::getZones(['publisher_id' => $publisherId]);
MAX_displayNavigationZone($pageName, $aOtherPublishers, $aOtherZones, $aEntities, \RV\Admin\UI\Layout::CONTENT_TWIG);

// Email zones only link banners
$viewLocked = ($aOtherZones[$zoneId]['type'] ?? null) == MAX_ZoneEmail;
if ($viewLocked) {
    $view = 'ad';
}

$oPresenter = new \RV\Admin\UI\Zone\LinkedBannersPresenter($publisherId, $zoneId, (bool) $hideInactive);
$aParams = MAX_getLinkedAdParams($zoneId);
$aOtherAdvertisers = Admin_DA::getAdvertisers($aParams + ['agency_id' => $agencyId], false);
$aOtherPlacements = empty($advertiserId) ? null : Admin_DA::getPlacements($aParams + ['advertiser_id' => $advertiserId], false);

if ($view == 'placement') {
    $aDirectLinkedAds = Admin_DA::getAdZones(['zone_id' => $zoneId], true, 'ad_id');
    $aZonesPlacements = Admin_DA::getPlacementZones(['zone_id' => $zoneId], true, 'placement_id');
    $aSelection = $oPresenter->selection('placement', $aOtherAdvertisers, $aOtherPlacements, null, $advertiserId, $placementId, $adId);
    if (!empty($aZonesPlacements)) {
        $aParams = ['placement_id' => implode(',', array_keys($aZonesPlacements))];
        $aParams += MAX_getLinkedAdParams($zoneId);
    } else {
        $aParams = null;
    }
    $aLinked = $oPresenter->linkedCampaigns($aParams, $aDirectLinkedAds ?: [], (bool) $showMatchingAds);
} else {
    $aOtherAds = empty($placementId) ? null : Admin_DA::getAds($aParams + ['placement_id' => $placementId], false);
    $aAdsZones = Admin_DA::getAdZones(['zone_id' => $zoneId], true, 'ad_id');
    $aSelection = $oPresenter->selection('ad', $aOtherAdvertisers, $aOtherPlacements, $aOtherAds, $advertiserId, $placementId, $adId);
    $aParams = empty($aAdsZones) ? null : ['ad_id' => implode(',', array_keys($aAdsZones))];
    $aLinked = $oPresenter->linkedBanners($aParams);
}

$oTpl = new \RV\Admin\Template('zone-include.html.twig');
$oTpl->assign([
    'affiliateid' => $publisherId,
    'zoneid' => $zoneId,
    'token' => phpAds_SessionGetToken(),
    'view' => $view,
    'viewLocked' => $viewLocked,
    'selection' => $aSelection,
    'linked' => $aLinked,
    'hideinactive' => (bool) $hideInactive,
    'showbanners' => (bool) $showMatchingAds,
    'showcampaigns' => (bool) $showParentPlacements,
    'linkError' => !empty($action) && PEAR::isError($result) ? $result->message : null,
]);
$oTpl->display();

$session['prefs'][$pageName]['hideinactive'] = $hideInactive;
$session['prefs'][$pageName]['showbanners'] = $showMatchingAds;
$session['prefs'][$pageName]['showcampaigns'] = $showParentPlacements;
$session['prefs'][$pageName]['listorder'] = $listorder;
$session['prefs'][$pageName]['orderdirection'] = $orderdirection;
if (!$viewLocked) {
    $session['prefs'][$pageName]['view'] = $view;
}

phpAds_SessionDataStore();

\RV\Admin\UI\Layout::showFooter();
