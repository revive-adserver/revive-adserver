<?php

require_once '../../../../init.php';
require_once '../../config.php';
require_once MAX_PATH . '/lib/OA/Admin/DaySpan.php';

$inputVariables = [
    'entity', 'entityId',
    'startDate', 'endDate', 'dimension',
    'exportCsv', 'showAs', 'expandId'];
MAX_commonRegisterGlobalsArray($inputVariables);
PEAR::pushErrorHandling(null);

require_once 'stats-api.php';
require_once 'stats-debug.php';

// Entity
$availableEntities = [
    'advertiser',
    'campaign',
    'banner',
    'website',
    'zone',
];
if (!in_array($entity, $availableEntities)) {
    exit("Invalid input parameters");
}

$entityToRequiredAccess = [
    'advertiser' => 'clients',
    'campaign' => 'campaigns',
    'banner' => 'banners',
    'website' => 'affiliates',
    'zone' => 'zones',
];
OA_Permission::enforceAccessToObject($entityToRequiredAccess[$entity], $entityId);
$entityId = (int) $entityId;

// "View by" dimension
$availableDimensions = [];
if (in_array($entity, ['campaign', 'advertiser'])) {
    $availableDimensions['banner'] = $GLOBALS['strBanner'];
    if ($entity == 'advertiser') {
        $availableDimensions['campaign'] = $GLOBALS['strCampaign'];
    }
}
if ($entity == 'website') {
    $availableDimensions['zone'] = $GLOBALS['strZone'];
}
$availableDimensions += [
    "day" => $GLOBALS['strDay'],
    "week" => $GLOBALS['strWeek'],
    "month" => "Month",
    "year" => "Year",
    "hour-of-day" => $GLOBALS['strHour'],
];
if (empty($dimension) || !isset($availableDimensions[$dimension])) {
    $dimension = 'day';
}
$selectedDimension = $dimension;

// Period: the period form (period_preset, period_start, period_end) or the
// startDate and endDate of older links, the last 7 days by default
$isDate = static fn($value): bool => is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) && strtotime($value);
$periodPreset = (string) ($_GET['period_preset'] ?? '');
$aPresets = [
    'today' => $GLOBALS['strCollectedToday'],
    'yesterday' => $GLOBALS['strCollectedYesterday'],
    'this_week' => $GLOBALS['strCollectedThisWeek'],
    'last_week' => $GLOBALS['strCollectedLastWeek'],
    'last_7_days' => $GLOBALS['strCollectedLast7Days'],
    'this_month' => $GLOBALS['strCollectedThisMonth'],
    'last_month' => $GLOBALS['strCollectedLastMonth'],
    'specific' => $GLOBALS['strCollectedSpecificDates'],
];
if (isset($aPresets[$periodPreset])) {
    $startDate = $_GET['period_start'] ?? '';
    $endDate = $_GET['period_end'] ?? '';
}
$startDate = urldecode((string) $startDate);
$endDate = urldecode((string) $endDate);
if (!$isDate($startDate) || !$isDate($endDate)) {
    $periodPreset = 'last_7_days';
    $oDaySpan = new OA_Admin_DaySpan($periodPreset);
    $startDate = $oDaySpan->getStartDateString();
    $endDate = $oDaySpan->getEndDateString();
} elseif ($startDate > $endDate) {
    [$startDate, $endDate] = [$endDate, $startDate];
}
if (!isset($aPresets[$periodPreset])) {
    $periodPreset = 'specific';
}

// BUILDING REPORT
$videoReport = new OX_Video_Report();
$dataTable = $videoReport->getVastStatistics(
    $entity,
    $entityId,
    $dimension,
    $startDate,
    $endDate,
);
$columns = $videoReport->getColumnsIdToNameInOrder($availableDimensions[$dimension]);
$summaryRow = $videoReport->getSummaryRowFromDataTable($dataTable);

if (!empty($exportCsv)) {
    require_once "stats-export-csv.php";
    exit;
}

// Expanded row
if ($selectedDimension == 'campaign') {
    // Campaigns expand to Banners
    $selectedDimensionExpanded = 'banner';
} elseif ($selectedDimension == 'banner') {
    // Banners do not expand
    $selectedDimensionExpanded = false;
} elseif ($selectedDimension == 'zone') {
    // Zones do not expand
    $selectedDimensionExpanded = false;
} elseif ($entity == 'advertiser') {
    // Date expands to show Sub Campaigns when looking at an advertiser
    $selectedDimensionExpanded = 'campaign';
} elseif ($entity == 'campaign') {
    // Date expands to show Sub Banners when looking at a campaign
    $selectedDimensionExpanded = 'banner';
} elseif ($entity == 'website') {
    // Websites expand to Zones
    $selectedDimensionExpanded = 'zone';
} else {
    // Date do not expand when looking at Banners or Zones
    $selectedDimensionExpanded = false;
}

if ($selectedDimensionExpanded && !empty($expandId)) {
    $expandedDataTable = $videoReport->getVastStatistics(
        $entity,
        $entityId,
        $selectedDimensionExpanded,
        $startDate,
        $endDate,
        $dimension,
        $expandId,
    );
}
$isThereAnyData = ($summaryRow[1] ?? 0) > 0;

/**
 * This page with some parameters changed (null removes one).
 */
$url = static function (array $aParams): string {
    $aQuery = array_filter(array_merge($_GET, $aParams), static fn($value) => null !== $value);

    return basename($_SERVER['SCRIPT_NAME']) . '?' . http_build_query($aQuery);
};

$rowsOf = static function (array $aTable, string $dimension, bool $expandable, int $level) use ($columns, $url, $expandId): array {
    $aRows = [];
    foreach ($aTable as $rowId => $aMetrics) {
        $aValues = [];
        foreach (array_slice(array_keys($columns), 1) as $columnId) {
            $aValues[] = (int) ($aMetrics[$columnId] ?? 0);
        }
        $expanded = $expandable && (string) $expandId === (string) $rowId;
        $aRows[] = [
            'name' => (string) ($aMetrics['name'] ?? $rowId),
            'icon' => in_array($dimension, ['campaign', 'banner', 'zone'], true) ? $dimension : 'calendar',
            // Campaigns, banners and zones link to their own video statistics
            'url' => in_array($dimension, ['campaign', 'banner', 'zone'], true)
                ? $url(['entity' => $dimension, 'entityId' => $rowId, 'dimension' => null, 'expandId' => null, ['campaign' => 'campaignid', 'banner' => 'bannerid', 'zone' => 'zoneid'][$dimension] => $rowId])
                : '',
            'toggle_url' => $expandable ? $url(['expandId' => $expanded ? null : $rowId]) . '#video-table' : '',
            'expanded' => $expanded,
            'level' => $level,
            'values' => $aValues,
        ];
    }

    return $aRows;
};

$aRows = [];
foreach ($rowsOf($dataTable, $selectedDimension, (bool) $selectedDimensionExpanded, 0) as $aRow) {
    $aRows[] = $aRow;
    if ($aRow['expanded'] && !empty($expandedDataTable)) {
        array_push($aRows, ...$rowsOf($expandedDataTable, (string) $selectedDimensionExpanded, false, 1));
    }
}

$aDimensions = [];
foreach ($availableDimensions as $dimensionId => $dimensionName) {
    $aDimensions[] = ['label' => $dimensionName, 'url' => $url(['dimension' => $dimensionId, 'expandId' => null]), 'current' => $dimensionId === $selectedDimension];
}

// The other parameters of the page, kept by the period form
$aHidden = array_diff_key($_GET, array_flip(['startDate', 'endDate', 'period_preset', 'period_start', 'period_end', 'expandId', 'exportCsv']));

// VIEW
\RV\Admin\UI\Layout::showHeader("stats-vast-" . $entity);

(new \RV\Admin\Template('@videoReport/stats-video.html.twig'))
    ->assign([
        'period' => \RV\Admin\UI\PeriodPresenter::present(basename($_SERVER['SCRIPT_NAME']), $aPresets, $periodPreset, $startDate, $endDate, array_map(strval(...), array_filter($aHidden, is_scalar(...)))),
        'dimensions' => $aDimensions,
        'has_data' => $isThereAnyData,
        'no_data' => sprintf($GLOBALS['strNoStatsForPeriod'], $startDate, $endDate),
        'columns' => array_values($columns),
        'rows' => $aRows,
        'totals' => array_map(static fn($columnId) => (int) ($summaryRow[$columnId] ?? 0), array_slice(array_keys($columns), 1)),
        'csv_url' => $url(['exportCsv' => 1, 'startDate' => $startDate, 'endDate' => $endDate]),
    ])
    ->display();

\RV\Admin\UI\Layout::showFooter();
