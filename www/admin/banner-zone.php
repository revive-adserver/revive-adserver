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

use RV\ZoneType\ZoneTypes;

// Require the initialisation file
require_once '../../init.php';

// Required files
require_once MAX_PATH . '/www/admin/config.php';
require_once MAX_PATH . '/www/admin/lib-statistics.inc.php';
require_once MAX_PATH . '/www/admin/lib-zones.inc.php';
require_once MAX_PATH . '/www/admin/lib-size.inc.php';
require_once MAX_PATH . '/lib/max/other/common.php';
require_once MAX_PATH . '/lib/max/other/html.php';
require_once MAX_PATH . '/lib/max/other/stats.php';
require_once MAX_PATH . '/lib/max/Admin_DA.php';
require_once MAX_PATH . '/lib/OA/Maintenance/Priority.php';

// Security check
OA_Permission::enforceAccount(OA_ACCOUNT_MANAGER);
OA_Permission::enforceAccessToObject('clients', $clientid);
OA_Permission::enforceAccessToObject('campaigns', $campaignid);
OA_Permission::enforceAccessToObject('banners', $bannerid);

/*-------------------------------------------------------*/
/* Store preferences									 */
/*-------------------------------------------------------*/
$session['prefs']['inventory_entities'][OA_Permission::getEntityId()]['clientid'] = $clientid;
$session['prefs']['inventory_entities'][OA_Permission::getEntityId()]['campaignid'][$clientid] = $campaignid;
phpAds_SessionDataStore();


// Get input parameters
$advertiserId = MAX_getValue('clientid');
$campaignId = MAX_getValue('campaignid');
$bannerId = MAX_getValue('bannerid');
$aCurrentZones = MAX_getValue('includezone');
$listorder = MAX_getStoredValue('listorder', 'name');
$orderdirection = MAX_getStoredValue('orderdirection', 'up');
$submit = MAX_getValue('submit');

// Get zone filter parameters
$zoneFilterWebsite = MAX_commonGetValueUnslashed('filterWebsite');
$zoneFilterZone = MAX_commonGetValueUnslashed('filterZone');

// Initialise some parameters
$pageName = basename($_SERVER['SCRIPT_NAME']);
$agencyId = OA_Permission::getAgencyId();
$aEntities = ['clientid' => $advertiserId, 'campaignid' => $campaignId, 'bannerid' => $bannerId];

// Process submitted form
if (isset($submit)) {
    OA_Permission::checkSessionToken();

    $dalZones = OA_Dal::factoryDAL('zones');
    $prioritise = false;
    $error = false;
    $linked = $unlinked = 0;
    $linked_message = $unlinked_message = '';
    $aPreviousZones = Admin_DA::getAdZones(['ad_id' => $bannerId]);

    // Filter out the previous zones array to account for filters

    $aPreviousZones = array_filter(
        $aPreviousZones,
        function ($aAdZone) use ($zoneFilterWebsite, $zoneFilterZone) {
            $aZone = Admin_DA::getZone($aAdZone['zone_id']);

            if (!empty($zoneFilterZone)) {
                if (!strstr($aZone['name'], (string) $zoneFilterZone)) {
                    return false;
                }
            }

            if (!empty($zoneFilterWebsite)) {
                $publisher = Admin_DA::getPublisher($aZone['publisher_id']);

                if (!strstr($publisher['name'], (string) $zoneFilterWebsite)) {
                    return false;
                }
            }

            return true;
        },
    );

    $aDeleteZones = [];

    // First, remove any zones that should be deleted.
    if (!empty($aPreviousZones)) {
        $unlinked = 0;
        foreach ($aPreviousZones as $aAdZone) {
            $zoneId = $aAdZone['zone_id'];
            if ((empty($aCurrentZones[$zoneId])) && ($zoneId > 0)) {
                // Schedule for deletion
                $aDeleteZones[] = $zoneId;
            } else {
                // Remove this key, because it is already there and does not need to be added again.
                unset($aCurrentZones[$zoneId]);
            }
        }
    }

    // Unlink zones
    if (!empty($aDeleteZones)) {
        $unlinked = $dalZones->unlinkZonesFromBanner($aDeleteZones, $bannerId);
        if ($unlinked > 0) {
            $prioritise = true;
        } elseif ($unlinked == -1) {
            $error = true;
        }
    }

    // Link zones
    if (!empty($aCurrentZones)) {
        $linked = $dalZones->linkZonesToBanner(array_keys($aCurrentZones), $bannerId);
        if (PEAR::isError($linked)
            || $linked == -1) {
            $error = $linked;
        } elseif ($linked > 0) {
            $prioritise = true;
        }
    }

    if ($prioritise) {
        // Run the Maintenance Priority Engine process
        OA_Maintenance_Priority::scheduleRun();
    }

    // Move on to the next page
    if (!$error) {
        // Queue confirmation message
        $translation = new OX_Translation();
        if ($linked > 0) {
            $linked_message = $translation->translate($GLOBALS['strXZonesLinked'], [$linked]);
        }
        if ($unlinked > 0) {
            $unlinked_message = $translation->translate($GLOBALS['strXZonesUnlinked'], [$unlinked]);
        }
        if ($linked > 0 || $unlinked > 0) {
            $translated_message = $linked_message . ($linked_message != '' && $unlinked_message != '' ? ', ' : ' ') . $unlinked_message;
            OA_Admin_UI::queueMessage($translated_message, 'local', 'confirm', 0);
        }

        Header("Location: banner-zone.php?clientid={$clientid}&campaignid={$campaignid}&bannerid={$bannerid}");
        exit;
    }
}

// Display navigation
$aOtherCampaigns = Admin_DA::getPlacements(['agency_id' => $agencyId]);
$aOtherBanners = Admin_DA::getAds(['placement_id' => $campaignId], false);
MAX_displayNavigationBanner($pageName, $aOtherCampaigns, $aOtherBanners, $aEntities, \RV\Admin\UI\Layout::CONTENT_TWIG);

// Main code
$aAd = Admin_DA::getAd($bannerId);
$aParams = ['agency_id' => $agencyId];
$aExtraParams = [];
if ($aAd['type'] == 'txt') {
    // If the banner is a text banner, only select zones (and their parent
    // publishers) where the zone type is a text zone
    $aParams['zone_type'] = phpAds_ZoneText;
} else {
    // Only select zones (and their parent publishers) where the zone
    // dimensions are a match for the banner
    $aParams['zone_width'] = $aAd['width'] . ',-1';
    $aParams['zone_height'] = $aAd['height'] . ',-1';
    if ($aAd['type'] == 'html') {
        // In addition, if the banner is an HTML banner, only select zones
        // (and their parent publishers) where the zone type is NOT an
        // email/newsletter zone
        $aTypes = [
            phpAds_ZoneBanner,
            phpAds_ZoneInterstitial,
            phpAds_ZonePopup,
            MAX_ZoneClick,
            OX_ZoneVideoInstream,
            OX_ZoneVideoOverlay,
            RV_ZonePlugin,
        ];
        $aExtraParams['zone_type'] = implode(',', $aTypes);
    }
}
$aPublishers = Admin_DA::getPublishers($aParams, true);
$aLinkedZones = Admin_DA::getAdZones(['ad_id' => $bannerId], false, 'zone_id');

if (!empty($aPublishers)) {
    MAX_sortArray($aPublishers, ($listorder == 'id' ? 'publisher_id' : $listorder), $orderdirection == 'up');
}

// Filter out websites by name
$aPublishers = array_filter(
    $aPublishers ?: [],
    function ($aPublisher) use ($zoneFilterWebsite) {
        if (!empty($zoneFilterWebsite)) {
            return strstr($aPublisher['name'], (string) $zoneFilterWebsite);
        }

        return true;
    },
);

$aWebsites = [];
foreach ($aPublishers as $publisherId => $aPublisher) {
    $aZones = Admin_DA::getZones($aParams + $aExtraParams + ['publisher_id' => $publisherId], true);

    // Filter out zones by name, and those that can't be linked because of their type
    $aZones = array_filter(
        $aZones,
        function ($aZone) use ($zoneFilterZone, $aLinkedZones, $aAd) {
            $oZoneType = ZoneTypes::getForZone($aZone);
            if (!isset($aLinkedZones[$aZone['zone_id']]) && ($oZoneType->isMissing() || !$oZoneType->acceptsBanner($aAd))) {
                return false;
            }

            if (!empty($zoneFilterZone)) {
                return strstr($aZone['name'], (string) $zoneFilterZone);
            }

            return true;
        },
    );

    if (empty($aZones)) {
        continue;
    }

    MAX_sortArray($aZones, ($listorder == 'id' ? 'zone_id' : $listorder), $orderdirection == 'up');
    $zones = [];
    foreach ($aZones as $zoneId => $aZone) {
        $zones[] = [
            'id' => $zoneId,
            'name' => $aZone['name'],
            'description' => $aZone['description'],
            'active' => isset($aZone['active']) && $aZone['active'] == 't',
            'linked' => isset($aLinkedZones[$zoneId]),
        ];
    }
    $aWebsites[] = ['id' => $publisherId, 'name' => $aPublisher['name'], 'zones' => $zones];
}

$oTpl = new \RV\Admin\Template('banner-zone.html.twig');
$oTpl->assign([
    'clientid' => $advertiserId,
    'campaignid' => $campaignId,
    'bannerid' => $bannerId,
    'token' => phpAds_SessionGetToken(),
    'filterWebsite' => (string) $zoneFilterWebsite,
    'filterZone' => (string) $zoneFilterZone,
    'websites' => $aWebsites,
    'listorder' => $listorder,
    'orderdirection' => $orderdirection,
    'error' => empty($error) ? null : (PEAR::isError($error) ? $error->getMessage() : ''),
]);
$oTpl->display();

/*-------------------------------------------------------*/
/* Store preferences                                     */
/*-------------------------------------------------------*/

$session['prefs'][$pageName]['listorder'] = $listorder;
$session['prefs'][$pageName]['orderdirection'] = $orderdirection;

phpAds_SessionDataStore();

/*-------------------------------------------------------*/
/* HTML framework                                        */
/*-------------------------------------------------------*/

\RV\Admin\UI\Layout::showFooter();
