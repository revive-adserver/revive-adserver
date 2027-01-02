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
require_once MAX_PATH . '/lib/OA/Dal.php';
require_once MAX_PATH . '/www/admin/config.php';
require_once MAX_PATH . '/www/admin/lib-statistics.inc.php';
require_once MAX_PATH . '/www/admin/lib-gui.inc.php';

phpAds_registerGlobalUnslashed('keyword', 'client', 'campaign', 'banner', 'zone', 'affiliate', 'compact');

OA_Permission::enforceAccount(OA_ACCOUNT_MANAGER);


// Check Searchselection
$client = 't' === ($client ?? 'f');
$campaign = 't' === ($campaign ?? 'f');
$banner = 't' === ($banner ?? 'f');
$zone = 't' === ($zone ?? 'f');
$affiliate = 't' === ($affiliate ?? 'f');
$compact = 't' === ($compact ?? 'f');
$keyword ??= '';

if ($client === false && $campaign === false && $banner === false && $zone === false && $affiliate === false) {
    $client = true;
    $campaign = true;
    $banner = true;
    $zone = true;
    $affiliate = true;
}

OA_Dal::factoryDO('Campaigns');
OA_Dal::factoryDO('Clients');

// Send header with charset info
header("Content-Type: text/html" . (isset($phpAds_CharSet) && $phpAds_CharSet != "" ? "; charset=" . $phpAds_CharSet : ""));

$agencyId = OA_Permission::getAgencyId();

$aZones = $aAffiliates = $aClients = $aBanners = $aCampaigns = [];

if ($client) {
    $dalClients = OA_Dal::factoryDAL('clients');
    $rsClients = $dalClients->getClientByKeyword($keyword, $agencyId);
    $rsClients->find();

    while ($rsClients->fetch()) {
        $aClient = $rsClients->toArray();
        $aClient['clientname'] = phpAds_breakString($aClient['clientname'], '30');
        $aClient['campaigns'] = [];

        if (!$compact) {
            $dalCampaigns = OA_Dal::factoryDAL('campaigns');
            $aClientCampaigns = $dalCampaigns->getClientCampaigns($aClient['clientid']);

            foreach ($aClientCampaigns as $campaignId => $aCampaign) {
                $aCampaign['campaignname'] = phpAds_breakString($aCampaign['campaignname'], '30');
                $aCampaign['campaignid'] = $campaignId;
                $aCampaign['banners'] = [];
                $dalBanners = OA_Dal::factoryDAL('banners');
                $aCampaignBanners = $dalBanners->getAllBannersUnderCampaign($campaignId, '', '');
                foreach ($aCampaignBanners as $aBanner) {
                    $aBanner['name'] = $GLOBALS['strUntitled'];
                    if (!empty($aBanner['alt'])) {
                        $aBanner['name'] = $aBanner['alt'];
                    }
                    if (!empty($aBanner['description'])) {
                        $aBanner['name'] = $aBanner['description'];
                    }

                    $aBanner['name'] = phpAds_breakString($aBanner['name'], '30');
                    $aCampaign['banners'][] = $aBanner;
                }
                $aClient['campaigns'][] = $aCampaign;
            }
        }
        $aClients[] = $aClient;
    }
}

if ($campaign) {
    $dalCampaigns = OA_Dal::factoryDAL('campaigns');
    $rsCampaigns = $dalCampaigns->getCampaignAndClientByKeyword($keyword, $agencyId);
    $rsCampaigns->find();
    while ($rsCampaigns->fetch()) {
        $aCampaign = $rsCampaigns->toArray();
        $aCampaign['campaignname'] = phpAds_breakString($aCampaign['campaignname'], '30');
        $aCampaign['banners'] = [];

        if (!$compact) {
            $dalBanners = OA_Dal::factoryDAL('banners');
            $aCampaignBanners = $dalBanners->getAllBannersUnderCampaign($aCampaign['campaignid'], '', '');
            foreach ($aCampaignBanners as $aBanner) {
                $aBanner['name'] = $GLOBALS['strUntitled'];
                if (!empty($aBanner['alt'])) {
                    $aBanner['name'] = $aBanner['alt'];
                }
                if (!empty($aBanner['description'])) {
                    $aBanner['name'] = $aBanner['description'];
                }
                $aBanner['name'] = phpAds_breakString($aBanner['name'], '30');

                $aCampaign['banners'][] = $aBanner;
            }
        }
        $aCampaigns[] = $aCampaign;
    }
}


if ($banner) {
    $dalBanners = OA_Dal::factoryDAL('banners');
    $rsBanners = $dalBanners->getBannerByKeyword($keyword, $agencyId);
    $rsBanners->reset();
    while ($rsBanners->fetch()) {
        $aBanner = $rsBanners->toArray();

        $aBanner['name'] = $GLOBALS['strUntitled'];
        if (isset($aBanner['alt']) && $aBanner['alt']) {
            $aBanner['name'] = $aBanner['alt'];
        }
        if (isset($aBanner['description']) && $aBanner['description']) {
            $aBanner['name'] = $aBanner['description'];
        }
        $aBanner['name'] = phpAds_breakString($aBanner['name'], '30');

        $aBanners[] = $aBanner;
    }
}

if ($affiliate) {
    $dalAffiliates = OA_Dal::factoryDAL('affiliates');
    $rsAffiliates = $dalAffiliates->getAffiliateByKeyword($keyword, $agencyId);
    $rsAffiliates->reset();

    while ($rsAffiliates->fetch()) {
        $aAffiliate = $rsAffiliates->toArray();
        $aAffiliate['name'] = phpAds_breakString($aAffiliate['name'], '30');

        if (!$compact) {
            $doZones = OA_Dal::factoryDO('zones');
            $doZones->affiliateid = $aAffiliate['affiliateid'];
            $doZones->find();

            while ($doZones->fetch()) {
                $aZone = $doZones->toArray();
                $aZone['zonename'] = phpAds_breakString($aZone['zonename'], '30');

                $aAffiliate['zones'][] = $aZone;
            }
        }

        $aAffiliates[] = $aAffiliate;
    }
}

if ($zone) {
    $dalZones = OA_Dal::factoryDAL('zones');
    $rsZones = $dalZones->getZoneByKeyword($keyword, $agencyId);
    $rsZones->find();
    while ($rsZones->fetch()) {
        $aZone = $rsZones->toArray();
        $aZone['zonename'] = phpAds_breakString($aZone['zonename'], '30');

        $aZones[] = $aZone;
    }
}

/*
 * The results as rows of one list, each entity followed by its children (the
 * campaigns and banners of an advertiser, the zones of a website), with the
 * links of the legacy search window, which open in the window it was opened
 * from (rv-admin.js, data-rv-opener).
 */
$token = phpAds_SessionGetToken();
$action = static fn (string $label, string $icon, string $url, ?string $confirm = null): array => ['label' => $label, 'icon' => $icon, 'url' => $url, 'confirm' => $confirm];

$clientRow = static fn (array $c): array => [
    'level' => 0, 'icon' => 'advertiser', 'id' => $c['clientid'], 'name' => $c['clientname'],
    'url' => "advertiser-edit.php?clientid={$c['clientid']}",
    'actions' => [
        $action($GLOBALS['strOverview'], 'campaign', "advertiser-campaigns.php?clientid={$c['clientid']}"),
        $action($GLOBALS['strStats'], 'stats', "stats.php?entity=advertiser&breakdown=history&clientid={$c['clientid']}"),
        $action($GLOBALS['strDelete'], 'trash', "advertiser-delete.php?token={$token}&clientid={$c['clientid']}", $GLOBALS['strConfirmDeleteClient']),
    ],
];
$campaignRow = static fn (array $m, int $clientId, int $level): array => [
    'level' => $level, 'icon' => 'campaign', 'id' => $m['campaignid'], 'name' => $m['campaignname'],
    'url' => "campaign-edit.php?clientid={$clientId}&campaignid={$m['campaignid']}",
    'actions' => [
        $action($GLOBALS['strOverview'], 'banner', "campaign-banners.php?clientid={$clientId}&campaignid={$m['campaignid']}"),
        $action($GLOBALS['strStats'], 'stats', "stats.php?entity=campaign&breakdown=history&clientid={$clientId}&campaignid={$m['campaignid']}"),
        $action($GLOBALS['strDelete'], 'trash', "campaign-delete.php?token={$token}&clientid={$clientId}&campaignid={$m['campaignid']}", $GLOBALS['strConfirmDeleteCampaign']),
    ],
];
$bannerRow = static fn (array $b, int $clientId, int $level): array => [
    'level' => $level, 'icon' => 'banner', 'id' => $b['bannerid'], 'name' => $b['name'],
    'url' => "banner-edit.php?clientid={$clientId}&campaignid={$b['campaignid']}&bannerid={$b['bannerid']}",
    'actions' => [
        $action($GLOBALS['strACL'], 'rules', "banner-acl.php?clientid={$clientId}&campaignid={$b['campaignid']}&bannerid={$b['bannerid']}"),
        $action($GLOBALS['strStats'], 'stats', "stats.php?entity=banner&breakdown=history&clientid={$clientId}&campaignid={$b['campaignid']}&bannerid={$b['bannerid']}"),
        $action($GLOBALS['strDelete'], 'trash', "banner-delete.php?token={$token}&clientid={$clientId}&campaignid={$b['campaignid']}&bannerid={$b['bannerid']}", $GLOBALS['strConfirmDeleteBanner']),
    ],
];
$affiliateRow = static fn (array $a): array => [
    'level' => 0, 'icon' => 'website', 'id' => $a['affiliateid'], 'name' => $a['name'],
    'url' => "affiliate-edit.php?affiliateid={$a['affiliateid']}",
    'actions' => [
        $action($GLOBALS['strOverview'], 'zone', "affiliate-zones.php?affiliateid={$a['affiliateid']}"),
        $action($GLOBALS['strStats'], 'stats', "stats.php?entity=affiliate&breakdown=history&affiliateid={$a['affiliateid']}"),
        $action($GLOBALS['strDelete'], 'trash', "affiliate-delete.php?token={$token}&affiliateid={$a['affiliateid']}", $GLOBALS['strConfirmDeleteAffiliate']),
    ],
];
$zoneRow = static fn (array $z, int $level): array => [
    'level' => $level, 'icon' => 'zone', 'id' => $z['zoneid'], 'name' => $z['zonename'],
    'problem' => ZoneTypes::getProblem($z),
    'url' => "zone-edit.php?affiliateid={$z['affiliateid']}&zoneid={$z['zoneid']}",
    'actions' => [
        $action($GLOBALS['strIncludedBanners'], 'link', "zone-include.php?affiliateid={$z['affiliateid']}&zoneid={$z['zoneid']}"),
        $action($GLOBALS['strStats'], 'stats', "stats.php?entity=zone&breakdown=history&affiliateid={$z['affiliateid']}&zoneid={$z['zoneid']}"),
        $action($GLOBALS['strDelete'], 'trash', "zone-delete.php?token={$token}&affiliateid={$z['affiliateid']}&zoneid={$z['zoneid']}", $GLOBALS['strConfirmDeleteZone']),
    ],
];

$rows = [];
foreach ($aClients as $aClient) {
    $rows[] = $clientRow($aClient);
    foreach ($aClient['campaigns'] as $aCampaign) {
        $rows[] = $campaignRow($aCampaign, (int) $aClient['clientid'], 1);
        foreach ($aCampaign['banners'] as $aBanner) {
            $rows[] = $bannerRow($aBanner, (int) $aClient['clientid'], 2);
        }
    }
}
foreach ($aCampaigns as $aCampaign) {
    $rows[] = $campaignRow($aCampaign, (int) $aCampaign['clientid'], 0);
    foreach ($aCampaign['banners'] as $aBanner) {
        $rows[] = $bannerRow($aBanner, (int) $aCampaign['clientid'], 1);
    }
}
foreach ($aBanners as $aBanner) {
    $rows[] = $bannerRow($aBanner, (int) $aBanner['clientid'], 0);
}
foreach ($aAffiliates as $aAffiliate) {
    $rows[] = $affiliateRow($aAffiliate);
    foreach ($aAffiliate['zones'] ?? [] as $aZone) {
        $rows[] = $zoneRow($aZone, 1);
    }
}
foreach ($aZones as $aZone) {
    $rows[] = $zoneRow($aZone, 0);
}

$conf = $GLOBALS['_MAX']['CONF'];
(new \RV\Admin\Template('admin-search.html.twig'))->assign([
    'page_title' => (empty($conf['ui']['applicationName']) ? PRODUCT_NAME : $conf['ui']['applicationName']) . ' - ' . strip_tags($GLOBALS['strSearch']),
    'scripts' => ['warning_before_delete' => !empty($GLOBALS['_MAX']['PREF']['ui_novice_user'])],
    'keyword' => $keyword,
    'filters' => [
        'client' => $client,
        'campaign' => $campaign,
        'banner' => $banner,
        'affiliate' => $affiliate,
        'zone' => $zone,
    ],
    'compact' => $compact,
    'rows' => $rows,
])->display();
