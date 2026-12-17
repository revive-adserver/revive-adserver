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
require_once MAX_PATH . '/www/admin/lib-statistics.inc.php';
require_once MAX_PATH . '/lib/max/other/common.php';
require_once MAX_PATH . '/lib/max/Admin_DA.php';
require_once MAX_PATH . '/lib/max/other/html.php';
require_once MAX_PATH . '/lib/max/other/stats.php';
require_once MAX_PATH . '/lib/pear/Date.php';

// strPagerRange
Language_Loader::load('userlog');

// Security check
OA_Permission::enforceAccount(OA_ACCOUNT_MANAGER, OA_ACCOUNT_ADVERTISER, OA_ACCOUNT_TRAFFICKER);

// Get input variables
$pref = $GLOBALS['_MAX']['PREF'];
$hideinactive = MAX_getStoredValue('hideinactive', ($pref['ui_hide_inactive'] == true), null, true);
$listorder = MAX_getStoredValue('listorder', 'date_time');
$orderdirection = MAX_getStoredValue('orderdirection', 'up');
$aNodes = MAX_getStoredArray('nodes', []);
$editStatuses = MAX_getStoredValue('editStatuses', false, null, true);
$day = MAX_getStoredValue('day', null, 'stats-conversions.php');
$howLong = MAX_getStoredValue('howLong', 'd');
$hour = MAX_getStoredValue('hour', null, 'stats-conversions.php', true);
$setPerPage = MAX_getSetPerPageValue(15);
$pageID = (int) MAX_getStoredValue('pageID', 1);

if (!empty($day)) {
    // Reset period
    $period_preset = '';
    // Always refresh howLong and hour
    $howLong = MAX_getValue('howLong', 'd');
    $hour = MAX_getValue('hour');
} else {
    $period_preset = MAX_getStoredValue('period_preset', 'today');
    $period_start = MAX_getStoredValue('period_start', date('Y-m-d'));
    $period_end = MAX_getStoredValue('period_end', date('Y-m-d'));
}

if (null !== $hour && '' !== $hour) {
    $hour = sprintf('%02d', (int) $hour);
}

$expand = MAX_getValue('expand', '');
$collapse = MAX_getValue('collapse');

if ($clientid) {
    OA_Permission::enforceAccessToObject('clients', $clientid);
}
if ($campaignid) {
    OA_Permission::enforceAccessToObject('campaigns', $campaignid);
}
if ($bannerid) {
    OA_Permission::enforceAccessToObject('banners', $bannerid);
}
if ($affiliateid) {
    OA_Permission::enforceAccessToObject('affiliates', $affiliateid);
}
if ($zoneid) {
    OA_Permission::enforceAccessToObject('zones', $zoneid);
}

// Build $addUrl variable which will be added to any required link on this page, eg: expand, collapse, editStatuses
$entityIds = [
    'entity' => 'conversions',
    'clientid' => $clientid,
    'campaignid' => $campaignid,
    'bannerid' => $bannerid,
    'affiliateid' => $affiliateid,
    'zoneid' => $zoneid,
    'setPerPage' => $setPerPage,
    'pageID' => $pageID,
];
$addUrl = "entity=conversions&clientid=$clientid&campaignid=$campaignid&bannerid=$bannerid&affiliateid=$affiliateid&zoneid=$zoneid&setPerPage=$setPerPage&pageID=$pageID";

if (!empty($day)) {
    $entityIds += [
        'day' => $day,
        'hour' => $hour,
        'howLong' => $howLong,
    ];
    $addUrl .= "&day=" . urlencode($day) . "&hour=" . urlencode($hour) . "&howLong=" . urlencode($howLong);
} else {
    $entityIds += [
        'period_preset' => $period_preset,
        'period_start' => $period_start,
        'period_end' => $period_end,
    ];
    $addUrl .= "&period_preset=" . urlencode($period_preset) . "&period_start=" . urlencode($period_start) . "&period_end=" . urlencode($period_end);
}
// Adjust which nodes are opened closed...
MAX_adjustNodes($aNodes, $expand, $collapse);

if (!OA_Permission::isAccount(OA_ACCOUNT_MANAGER)) {
    // editing statuses is allowed only for admin and agency
    $editStatuses = false;
} elseif ($editStatuses) {
    addPageShortcut($strShortcutShowStatuses, 'stats.php?entity=conversions&editStatuses=0&' . $addUrl, 'iconZoom');
} else {
    addPageShortcut($strShortcutEditStatuses, 'stats.php?entity=conversions&editStatuses=1&' . $addUrl, 'iconEdit');
}

// @todo: hack - get edit status working when expading/collapsing
if ($editStatuses) {
    $entityIds['editStatuses'] = 1;
    $addUrl .= '&editStatuses=1';
}

// Display navigation
if (OA_Permission::isAccount(OA_ACCOUNT_TRAFFICKER)) {
    // Navigation for publisher
    $conf = &$GLOBALS['_MAX']['CONF'];
    $conf['logging']['adRequests'] = false;
    $affiliateid = OA_Permission::getEntityId();

    MAX_showPageHeader("1.1", null, \RV\Admin\UI\Layout::CONTENT_TWIG);
} elseif (OA_Permission::isAccount(OA_ACCOUNT_ADVERTISER)) {
    // Navigation for advertiser
    $clientid = OA_Permission::getEntityId();

    MAX_showPageHeader("1.1", null, \RV\Admin\UI\Layout::CONTENT_TWIG);
} else {
    // Navigation for admin and agency
    MAX_showPageHeader("2.1", null, \RV\Admin\UI\Layout::CONTENT_TWIG);
}
// Initialise some parameters
$pageName = basename($_SERVER['SCRIPT_NAME']);

// The dates of the period, or of the day chosen in the statistics
if (empty($day)) {
    $aDates = MAX_getDatesByPeriod($period_preset, $period_start, $period_end);
} else {
    $aDates = [];
    $oDayDate = new Date();
    $oDayDate->setDate($day, DATE_FORMAT_TIMESTAMP);
    if (!empty($hour)) {
        // If hour is set build day date including hour
        $aDates['day_hour'] = $oDayDate->format('%Y-%m-%d') . ' ' . $hour;
    } else {
        // Build month, day, day_begin and day_end dependends on $howLong
        switch ($howLong) {
            case 'm':
                $aDates['month'] = $oDayDate->format('%Y-%m');
                break;
            case 'w':
                $aDates['day_begin'] = $oDayDate->format('%Y-%m-%d');
                $oDayDate->addSeconds(60 * 60 * 24 * 7); // Add 7 days
                $aDates['day_end'] = $oDayDate->format('%Y-%m-%d');
                break;
            case 'd':
            default:
                $aDates['day'] = $oDayDate->format('%Y-%m-%d');
                break;
        }
    }
}

$aParams = [];
$aParams['agency_id'] = OA_Permission::getAgencyId();

$aParams['clientid'] = $clientid;
$aParams['campaignid'] = $campaignid;
$aParams['bannerid'] = $bannerid;
$aZonesIds = null; // Admin_DA class expects null if no zones to be used
if (empty($zoneid) && !empty($affiliateid)) {
    $aZonesIds = Admin_DA::fromCache('getZonesIdsByAffiliateId', $affiliateid);
}
if (!empty($zoneid)) {
    $aZonesIds = [$zoneid];
}
$aParams['zonesIds'] = $aZonesIds;

// Get conversions: all of them first, to count them, then those of the page
$aParams['perPage'] = '999999';
$totalItems = count(Admin_DA::fromCache('getConversions', $aParams + $aDates));

$pages = max(1, (int) ceil($totalItems / $setPerPage));
$pageID = min(max(1, $pageID), $pages);
$aParams['totalItems'] = $totalItems;
$aParams['perPage'] = $setPerPage;
$aParams['startRecord'] = ($pageID - 1) * $setPerPage;

$aConversions = Admin_DA::fromCache('getConversions', $aParams + $aDates);

// The page with its parameters, without those the links set
$baseUrl = 'stats.php?' . $addUrl;
$listUrl = 'stats.php?' . http_build_query(array_filter(
    ['listorder' => $listorder, 'orderdirection' => $orderdirection] + $entityIds,
    fn($v) => null !== $v && '' !== $v,
));

$statusKeys = [
    MAX_CONNECTION_STATUS_IGNORE => 'ignore',
    MAX_CONNECTION_STATUS_PENDING => 'pending',
    MAX_CONNECTION_STATUS_ONHOLD => 'onhold',
    MAX_CONNECTION_STATUS_APPROVED => 'approved',
    MAX_CONNECTION_STATUS_DISAPPROVED => 'disapproved',
    MAX_CONNECTION_STATUS_DUPLICATE => 'duplicate',
];
$aStatuses = [];
foreach ($GLOBALS['_MAX']['STATUSES'] as $statusId => $statusStr) {
    $aStatuses[] = ['id' => $statusId, 'label' => $GLOBALS[$statusStr], 'key' => $statusKeys[$statusId] ?? ''];
}

$rows = [];
MAX_sortArray($aConversions, ($listorder == 'id' ? 'date_time' : $listorder), $orderdirection == 'up');
foreach ($aConversions as $conversionId => $conversion) {
    $conversionExpanded = MAX_isExpanded($conversionId, $expand, $aNodes, 'a');

    $row = [
        'id' => $conversionId,
        'date_time' => $conversion['date_time'],
        'status' => (int) $conversion['connection_status'],
        'status_label' => $GLOBALS[$GLOBALS['_MAX']['STATUSES'][$conversion['connection_status']]],
        'status_key' => $statusKeys[$conversion['connection_status']] ?? '',
        'tracker_id' => $conversion['tracker_id'],
        'tracker_name' => $conversion['trackername'],
        'campaign_id' => $conversion['campaignid'],
        'campaign_name' => $conversion['campaignname'],
        'expanded' => $conversionExpanded,
        'toggle_url' => "$baseUrl&" . ($conversionExpanded ? 'collapse' : 'expand') . "=a$conversionId",
        'details' => null,
    ];

    if ($conversionExpanded) {
        $secondsLeft = strtotime($conversion['date_time']) - strtotime($conversion['connection_date_time']);
        $days = (int) ($secondsLeft / 86400);  // 86400 seconds in a day
        $partDay = $secondsLeft - ($days * 86400);
        $hours = (int) ($partDay / 3600);  // 3600 seconds in an hour
        $partHour = $partDay - ($hours * 3600);
        $minutes = (int) ($partHour / 60);  // 60 seconds in a minute
        $seconds = $partHour - ($minutes * 60);

        $variables = [];
        foreach (Admin_DA::fromCache('getConnectionVariables', $conversionId) as $conVariable) {
            // Do not show hidden variables to publishers
            if (OA_Permission::isAccount(OA_ACCOUNT_TRAFFICKER) && $conVariable['hidden'] == 't') {
                continue;
            }
            $variables[] = [
                'name' => empty($conVariable['description']) ? $conVariable['name'] : $conVariable['description'],
                'value' => $conVariable['value'],
            ];
        }

        $row['details'] = [
            'ip_address' => $conversion['tracker_ip_address'],
            'country' => $conversion['tracker_country'],
            'action' => match ((int) $conversion['connection_action']) {
                MAX_CONNECTION_AD_CLICK => 'Click',
                MAX_CONNECTION_AD_ARRIVAL => 'Arrival',
                MAX_CONNECTION_MANUAL => 'Manual',
                default => 'View',
            },
            'connection_type' => $GLOBALS[$GLOBALS['_MAX']['CONN_TYPES'][$conversion['connection_type']]],
            'window_delay' => "{$days}d {$hours}h {$minutes}m {$seconds}s",
            'comments' => $conversion['comments'],
            'variables' => $variables,
        ];
    }
    $rows[] = $row;
}

$aPresets = array_map(static fn(string $label): string => $GLOBALS['str' . $label], \RV\Admin\UI\Stats\StatsPresenter::PERIOD_PRESETS);

(new \RV\Admin\Template('stats/conversions.html.twig'))->assign([
    'period' => empty($day) ? \RV\Admin\UI\PeriodPresenter::present('stats.php', $aPresets, (string) $period_preset, $period_start, $period_end, array_filter([
        'entity' => 'conversions',
        'clientid' => $clientid,
        'campaignid' => $campaignid,
        'bannerid' => $bannerid,
        'affiliateid' => $affiliateid,
        'zoneid' => $zoneid,
    ])) : null,
    'dates' => empty($day) ? null : implode(' - ', $aDates),
    'rows' => $rows,
    'statuses' => $aStatuses,
    'edit' => (bool) $editStatuses,
    'list_url' => $listUrl,
    'base_url' => $baseUrl,
    'listorder' => $listorder,
    'orderdirection' => $orderdirection,
    'hidden' => array_filter([
        'clientid' => $clientid,
        'campaignid' => $campaignid,
        'bannerid' => $bannerid,
        'affiliateid' => $affiliateid,
        'zoneid' => $zoneid,
        'day' => $day,
        'hour' => $hour,
        'howLong' => $howLong,
        'period_preset' => $period_preset,
        'period_start' => $period_preset == 'specific' ? $period_start : null,
        'period_end' => $period_preset == 'specific' ? $period_end : null,
        'returnurl' => 'stats.php',
        'token' => phpAds_SessionGetToken(),
        'entity' => 'conversions',
        'setPerPage' => $setPerPage,
        'pageID' => $pageID,
    ], fn($v) => null !== $v && '' !== $v),
    'pager' => [
        'page' => $pageID,
        'pages' => $pages,
        'total' => $totalItems,
        'from' => $totalItems > 0 ? ($pageID - 1) * $setPerPage + 1 : 0,
        'to' => min($totalItems, $pageID * $setPerPage),
        'per_page' => $setPerPage,
        'url' => preg_replace('/&pageID=\d*/', '', $listUrl) . '&pageID=',
        'hidden' => array_filter(
            ['listorder' => $listorder, 'orderdirection' => $orderdirection, 'pageID' => 1] + $entityIds,
            fn($v, $k) => null !== $v && '' !== $v && 'setPerPage' !== $k,
            ARRAY_FILTER_USE_BOTH,
        ),
    ],
])->display();

// Store preferences
$session['prefs'][$pageName]['hideinactive'] = $hideinactive;
$session['prefs'][$pageName]['listorder'] = $listorder;
$session['prefs'][$pageName]['nodes'] = implode(",", $aNodes);
$session['prefs'][$pageName]['orderdirection'] = $orderdirection;
$session['prefs'][$pageName]['day'] = $day;
$session['prefs'][$pageName]['howLong'] = $howLong;
$session['prefs'][$pageName]['hour'] = $hour;
$session['prefs'][$pageName]['editStatuses'] = $editStatuses;
$session['prefs']['GLOBALS']['period_preset'] = $period_preset;
$session['prefs']['GLOBALS']['period_start'] = $period_start;
$session['prefs']['GLOBALS']['period_end'] = $period_end;
phpAds_SessionDataStore();

\RV\Admin\UI\Layout::showFooter();
