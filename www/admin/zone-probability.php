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
require_once MAX_PATH . '/www/admin/lib-statistics.inc.php';
require_once MAX_PATH . '/www/admin/lib-zones.inc.php';
require_once MAX_PATH . '/lib/max/Dal/Delivery.php';
require_once MAX_PATH . '/lib/max/other/html.php';
require_once MAX_PATH . '/lib/max/Delivery/cache.php';

/*-------------------------------------------------------*/
/* Affiliate interface security                          */
/*-------------------------------------------------------*/

OA_Permission::enforceAccount(OA_ACCOUNT_MANAGER, OA_ACCOUNT_TRAFFICKER);
OA_Permission::enforceAccessToObject('affiliates', $affiliateid);
OA_Permission::enforceAccessToObject('zones', $zoneid);

/*-------------------------------------------------------*/
/* Store preferences									 */
/*-------------------------------------------------------*/
$session['prefs']['inventory_entities'][OA_Permission::getEntityId()]['affiliateid'] = $affiliateid;
phpAds_SessionDataStore();

/*-------------------------------------------------------*/
/* HTML framework                                        */
/*-------------------------------------------------------*/

// Initialise some parameters
$pageName = basename($_SERVER['SCRIPT_NAME']);
$tabIndex = 1;
$agencyId = OA_Permission::getAgencyId();
$aEntities = ['affiliateid' => $affiliateid, 'zoneid' => $zoneid];

$aOtherPublishers = Admin_DA::getPublishers(['agency_id' => $agencyId]);
$aOtherZones = Admin_DA::getZones(['publisher_id' => $affiliateid]);
MAX_displayNavigationZone($pageName, $aOtherPublishers, $aOtherZones, $aEntities, \RV\Admin\UI\Layout::CONTENT_TWIG);

/*-------------------------------------------------------*/
/* Main code                                             */
/*-------------------------------------------------------*/

/**
 * The banners a zone can deliver, by kind (override, contract, eCPM and
 * remnant), with the probability of each, for zone-probability.html.twig.
 *
 * @return list<array{kind: string, title: string, rows: list<array<string, mixed>>}>
 */
function phpAds_getZoneBannerProbabilities($zoneId): array
{
    $decimals = $GLOBALS['_MAX']['PREF']['ui_percentage_decimals'];
    $isManager = OA_Permission::isAccount(OA_ACCOUNT_MANAGER);

    MAX_Dal_Delivery_Include();
    $aZoneLinkedAds = OA_Dal_Delivery_getZoneLinkedAds($zoneId);

    $row = function ($adId, array $aLinkedAd) use ($isManager): array {
        $clientId = $isManager ? phpAds_getCampaignParentClientID($aLinkedAd['placement_id']) : null;
        $campaignUrl = $isManager ? "campaign-edit.php?clientid={$clientId}&campaignid={$aLinkedAd['placement_id']}" : null;
        [$width, $height] = MAX_bannerPreviewWindowSize($aLinkedAd);
        $capping = _isAdCapped($aLinkedAd);
        $limitations = _isAdLimited($aLinkedAd);

        return [
            'id' => (int) $adId,
            'name' => phpAds_getBannerName($adId, 60, false, true),
            'url' => $isManager && ($aLinkedAd['ext_bannertype'] ?? '') !== 'market-optin-banner' ? "banner-edit.php?clientid={$clientId}&campaignid={$aLinkedAd['placement_id']}&bannerid={$adId}" : null,
            'campaign' => $aLinkedAd['campaign_name'],
            'campaign_url' => $campaignUrl,
            'acl_url' => $isManager ? "banner-acl.php?clientid={$clientId}&campaignid={$aLinkedAd['placement_id']}&bannerid={$adId}" : null,
            'limitations' => match (true) {
                $limitations && $capping => $GLOBALS['strLimitations'] . ' & ' . $GLOBALS['strCapping'],
                $limitations => $GLOBALS['strLimitations'],
                $capping => $GLOBALS['strCapping'],
                default => null,
            },
            'preview_width' => $width,
            'preview_height' => $height,
        ];
    };
    $percent = fn ($value) => number_format($value, $decimals) . '%';

    $aSections = [];

    if (!empty($aZoneLinkedAds['xAds'])) {
        $rows = [];
        foreach ($aZoneLinkedAds['xAds'] as $adId => $aLinkedAd) {
            $rows[] = $row($adId, $aLinkedAd);
        }
        $aSections[] = ['kind' => 'override', 'title' => $GLOBALS['strOverrideAds'], 'rows' => $rows];
    }

    $usedHighProbability = 0;
    if (!empty($aZoneLinkedAds['ads'])) {
        $rows = [];
        for ($priority_level = 10; $priority_level > 0; $priority_level--) {
            foreach ($aZoneLinkedAds['ads'][$priority_level] ?? [] as $adId => $aLinkedAd) {
                $probability = $aLinkedAd['priority'] * 100;
                $usedHighProbability += $aLinkedAd['priority'];
                $rows[] = $row($adId, $aLinkedAd) + [
                    'probability' => $percent(min($probability, 100)),
                    'exact' => ($probability == 0 ? '0.00' : sprintf('%0.64f', $probability)) . '%',
                    'priority' => $aLinkedAd['campaign_priority'] . '/10',
                ];
            }
        }
        $aSections[] = ['kind' => 'contract', 'title' => $GLOBALS['strHighAds'], 'rows' => $rows];
    }

    if (!empty($aZoneLinkedAds['eAds'])) {
        $rows = [];
        foreach ($aZoneLinkedAds['eAds'][DataObjects_Campaigns::PRIORITY_ECPM] ?? [] as $adId => $aLinkedAd) {
            $probability = $aLinkedAd['priority'] * 100;
            $usedHighProbability += $aLinkedAd['priority'];
            $rows[] = $row($adId, $aLinkedAd) + [
                'probability' => $percent($probability),
                'exact' => ($probability == 0 ? '0.00' : sprintf('%0.64f', $probability)) . '%',
            ];
        }
        $aSections[] = ['kind' => 'ecpm', 'title' => $GLOBALS['strECPMAds'], 'rows' => $rows];
    }

    if (!empty($aZoneLinkedAds['lAds'])) {
        $ofPriority = max(0, (1 - $usedHighProbability) * 100);
        $rows = [];
        foreach ($aZoneLinkedAds['lAds'] as $adId => $aLinkedAd) {
            $probability = $aLinkedAd['priority'] / $aZoneLinkedAds['priority']['lAds'] * 100;
            $realProbability = $probability * $ofPriority / 100;
            $rows[] = $row($adId, $aLinkedAd) + [
                'probability' => $percent($realProbability),
                'exact' => sprintf('%0.64f', $realProbability) . '%',
                'share' => str_replace(['{share}', '{total}'], [$percent($probability), $percent($ofPriority)], $GLOBALS['strZoneProbShareOf']),
                'campaign_weight' => $aLinkedAd['campaign_weight'],
                'weight' => $aLinkedAd['weight'],
            ];
        }
        $aSections[] = ['kind' => 'remnant', 'title' => $GLOBALS['strLowAds'], 'rows' => $rows];
    }

    return $aSections;
}

function _isAdCapped($aAd)
{
    return (
        empty($aAd['block_ad']) &&
        empty($aAd['block_campaign']) &&
        empty($aAd['cap_ad']) &&
        empty($aAd['cap_campaign']) &&
        empty($aAd['session_cap_ad']) &&
        empty($aAd['session_cap_campaign'])
    ) ? false : true;
}

function _isAdLimited($aAd)
{
    return ($aAd['compiledlimitation'] == '' || $aAd['compiledlimitation'] == 'true') ? false : true;
}

(new \RV\Admin\Template('zone-probability.html.twig'))->assign([
    'zoneid' => $zoneid,
    'sections' => phpAds_getZoneBannerProbabilities($zoneid),
])->display();

/*-------------------------------------------------------*/
/* HTML framework                                        */
/*-------------------------------------------------------*/

\RV\Admin\UI\Layout::showFooter();
