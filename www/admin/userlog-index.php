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
require_once MAX_PATH . '/lib/max/Admin_DA.php';
require_once MAX_PATH . '/lib/max/other/lib-userlog.inc.php';
require_once MAX_PATH . '/lib/OA/Dal.php';
require_once MAX_PATH . '/www/admin/config.php';
require_once MAX_PATH . '/lib/OA/Dll/Audit.php';
require_once MAX_PATH . '/lib/OA/Admin/UI/Field/AuditDaySpanField.php';

// Security check
OA_Permission::enforceAccount(OA_ACCOUNT_ADMIN, OA_ACCOUNT_MANAGER, OA_ACCOUNT_ADVERTISER, OA_ACCOUNT_TRAFFICKER);
OA_Permission::enforceAccountPermission(OA_ACCOUNT_ADVERTISER, OA_PERM_USER_LOG_ACCESS);
OA_Permission::enforceAccountPermission(OA_ACCOUNT_TRAFFICKER, OA_PERM_USER_LOG_ACCESS);

// Register input variables
$advertiserId = MAX_getValue('advertiserId', 0);
$campaignId = MAX_getValue('campaignId', 0);
$publisherId = MAX_getValue('publisherId', 0);
$zoneId = MAX_getValue('zoneId', 0);
$startDate = MAX_getStoredValue('period_start', null);
$endDate = MAX_getStoredValue('period_end', null);
$periodPreset = MAX_getValue('period_preset', 'all_events');
// All events: no dates, not even ones stored in the session
if ('all_events' === $periodPreset) {
    $startDate = $endDate = null;
}

if (!empty($advertiserId)) {
    OA_Permission::enforceAccessToObject('clients', $advertiserId);
}
if (!empty($campaignId)) {
    OA_Permission::enforceAccessToObject('campaigns', $campaignId);
}
if (!empty($publisherId)) {
    OA_Permission::enforceAccessToObject('affiliates', $publisherId);
}
if (!empty($zoneId)) {
    OA_Permission::enforceAccessToObject('zones', $zoneId);
}


// Paging and sorting (only by date, newest first by default)
$listorder = 'updated';
$orderdirection = MAX_getStoredValue('orderdirection', 'up') === 'down' ? 'down' : 'up';
$setPerPage = max(10, min(100, (int) MAX_getSetPerPageValue(10)));
$pageID = max(1, (int) MAX_getStoredValue('pageID', 1));

$pageName = basename($_SERVER['SCRIPT_NAME']);

// Advertisers & websites to filter by
$showAdvertisers = OA_Permission::isAccount(OA_ACCOUNT_ADVERTISER, OA_ACCOUNT_MANAGER, OA_ACCOUNT_ADMIN);
$showPublishers = OA_Permission::isAccount(OA_ACCOUNT_TRAFFICKER, OA_ACCOUNT_MANAGER, OA_ACCOUNT_ADMIN);

$agencyId = OA_Permission::getAgencyId();

$aAdvertiser = $aCampaign = $aPublisher = $aZone = [];
if ($showAdvertisers) {
    if (OA_Permission::isAccount(OA_ACCOUNT_ADVERTISER)) {
        $aAdvertiserList = Admin_DA::getAdvertisers(['advertiser_id' => OA_Permission::getEntityId()]);
    } else {
        $aAdvertiserList = Admin_DA::getAdvertisers(['agency_id' => $agencyId]);
    }
    foreach ($aAdvertiserList as $aValue) {
        $aAdvertiser[$aValue['advertiser_id']] = $aValue['name'];
    }
    if (!empty($advertiserId)) {
        foreach (Admin_DA::getCampaigns(['client_id' => $advertiserId]) as $aValue) {
            $aCampaign[$aValue['campaign_id']] = $aValue['campaignname'];
        }
    }
}
if ($showPublishers) {
    if (OA_Permission::isAccount(OA_ACCOUNT_TRAFFICKER)) {
        $aPublisherList = Admin_DA::getPublishers(['publisher_id' => OA_Permission::getEntityId()]);
    } else {
        $aPublisherList = Admin_DA::getPublishers(['agency_id' => $agencyId]);
    }
    foreach ($aPublisherList as $aValue) {
        $aPublisher[$aValue['publisher_id']] = $aValue['name'];
    }
    if (!empty($publisherId)) {
        foreach (Admin_DA::getZones(['publisher_id' => $publisherId]) as $aValue) {
            $aZone[$aValue['zone_id']] = $aValue['name'];
        }
    }
}

// A campaign or zone kept from another advertiser or website no longer applies
if (!isset($aCampaign[$campaignId])) {
    $campaignId = 0;
}
if (!isset($aZone[$zoneId])) {
    $zoneId = 0;
}

$aParams = [
    'perPage' => $setPerPage,
    'order' => $orderdirection,
    'listorder' => $listorder,
    'start_date' => $startDate,
    'end_date' => $endDate,
];

// The advertiser and the website filters exclude each other
if ($showAdvertisers && empty($publisherId)) {
    $aParams['advertiser_id'] = $advertiserId;
    $aParams['campaign_id'] = $campaignId;
}
if ($showPublishers && empty($advertiserId)) {
    $aParams['publisher_id'] = $publisherId;
    $aParams['zone_id'] = $zoneId;
}

// Account security
if (OA_Permission::isAccount(OA_ACCOUNT_MANAGER)) {
    $aParams['account_id'] = OA_Permission::getAccountId();
}
if (OA_Permission::isAccount(OA_ACCOUNT_ADVERTISER)) {
    $aParams['advertiser_account_id'] = OA_Permission::getAccountId();
}
if (OA_Permission::isAccount(OA_ACCOUNT_TRAFFICKER)) {
    $aParams['website_account_id'] = OA_Permission::getAccountId();
}

$oUserlog = new OA_Dll_Audit();
$totalItems = (int) $oUserlog->countAuditLog($aParams);
$pages = max(1, (int) ceil($totalItems / $setPerPage));
$pageID = min($pageID, $pages);
$aParams['startRecord'] = ($pageID - 1) * $setPerPage;

$aEvents = [];
foreach ($oUserlog->getAuditLog($aParams) as $aValue) {
    // The translated context, e.g. "Banner"
    $k = 'str' . str_replace(' ', '', (string) $aValue['context']);
    $aEvents[] = [
        'auditid' => $aValue['auditid'],
        'updated' => $aValue['updated'],
        'username' => $aValue['username'],
        'action' => $aValue['action'],
        'context' => empty($GLOBALS[$k]) ? $aValue['contextDescription'] : $GLOBALS[$k],
        'name' => $aValue['details']['key_desc'] ?? '',
        'contextid' => $aValue['contextid'],
        'parentcontext' => $aValue['parentcontext'] ?? '',
        'parentcontextid' => $aValue['parentcontextid'] ?? '',
        'has_children' => !empty($aValue['hasChildren']),
    ];
}

// The filters, kept by the links of the pager and the sorting
$aFilters = array_filter([
    'advertiserId' => $advertiserId,
    'campaignId' => $campaignId,
    'publisherId' => $publisherId,
    'zoneId' => $zoneId,
    'period_preset' => $periodPreset,
    'period_start' => $startDate,
    'period_end' => $endDate,
    'setPerPage' => $setPerPage,
]);
$url = 'userlog-index.php?' . http_build_query($aFilters);

$aPresets = (new OA_Admin_UI_Audit_DaySpanField('period'))->getDefaultSelectionNames();

phpAds_UserlogHeader('index');

(new \RV\Admin\Template('userlog/index.html.twig'))
    ->assign([
        'audit_enabled' => !empty($GLOBALS['_MAX']['CONF']['audit']['enabled']),
        'period' => \RV\Admin\UI\PeriodPresenter::present('userlog-index.php', $aPresets, $periodPreset, $startDate, $endDate, array_filter([
            'advertiserId' => $advertiserId,
            'campaignId' => $campaignId,
            'publisherId' => $publisherId,
            'zoneId' => $zoneId,
            'setPerPage' => $setPerPage,
        ])),
        'filters' => [
            'advertisers' => $showAdvertisers ? $aAdvertiser : null,
            'campaigns' => $aCampaign,
            'publishers' => $showPublishers ? $aPublisher : null,
            'zones' => $aZone,
            'advertiser_id' => (int) $advertiserId,
            'campaign_id' => (int) $campaignId,
            'publisher_id' => (int) $publisherId,
            'zone_id' => (int) $zoneId,
        ],
        'events' => $aEvents,
        'url' => $url,
        'orderdirection' => $orderdirection,
        'pager' => [
            'page' => $pageID,
            'pages' => $pages,
            'total' => $totalItems,
            'from' => $totalItems > 0 ? ($pageID - 1) * $setPerPage + 1 : 0,
            'to' => min($totalItems, $pageID * $setPerPage),
            'per_page' => $setPerPage,
            'url' => $url . '&orderdirection=' . $orderdirection . '&pageID=',
        ],
    ])
    ->display();

\RV\Admin\UI\Layout::showFooter();

// Store filter variables in session
$session['prefs'][$pageName]['advertiserId'] = $advertiserId;
$session['prefs'][$pageName]['campaignId'] = $campaignId;
$session['prefs'][$pageName]['publisherId'] = $publisherId;
$session['prefs'][$pageName]['zoneId'] = $zoneId;
$session['prefs'][$pageName]['period_preset'] = $periodPreset;
$session['prefs'][$pageName]['setPerPage'] = $setPerPage;
$session['prefs'][$pageName]['listorder'] = $listorder;
$session['prefs'][$pageName]['orderdirection'] = $orderdirection;

phpAds_SessionDataStore();
