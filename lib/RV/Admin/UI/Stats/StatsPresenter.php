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

namespace RV\Admin\UI\Stats;

/**
 * The delivery statistics pages (stats.php) in the Twig layout: turns a
 * statistics controller, once started, into plain data for
 * stats/entity.html.twig (advertiser, campaign, website… trees) and
 * stats/history.html.twig (by day, week, month, day of week or hour).
 *
 * The controllers are unchanged: they still load the data, check access,
 * sort, store the preferences and export. The links and form fields are the
 * ones the legacy Flexy templates used (period_preset, period_start,
 * period_end, statsBreakdown, listorder, orderdirection, expand, collapse,
 * hideinactive, startlevel, page, setPerPage).
 *
 * Values are the formatted ones of the statistics field plugins; the numbers
 * before formatting (the "_raw" of each row, see
 * OA_Admin_Statistics_Common::_formatStatsRow()) feed the chart and the share
 * bars.
 */
final class StatsPresenter
{
    /** The icon of a tree row, by the prefix of its entity */
    private const ENTITY_ICONS = [
        'g' => 'users',
        'a' => 'advertiser',
        'c' => 'campaign',
        'b' => 'banner',
        'p' => 'website',
        'z' => 'zone',
    ];

    public const PERIOD_PRESETS = [
        'today' => 'CollectedToday',
        'yesterday' => 'CollectedYesterday',
        'this_week' => 'CollectedThisWeek',
        'last_week' => 'CollectedLastWeek',
        'last_7_days' => 'CollectedLast7Days',
        'this_month' => 'CollectedThisMonth',
        'last_month' => 'CollectedLastMonth',
        'all_stats' => 'CollectedAllStats',
        'specific' => 'CollectedSpecificDates',
    ];

    private const BREAKDOWNS = [
        'day' => 'BreakdownByDay',
        'week' => 'BreakdownByWeek',
        'month' => 'BreakdownByMonth',
        'dow' => 'BreakdownByDow',
        'hour' => 'BreakdownByHour',
    ];

    /**
     * @param \OA_Admin_Statistics_Delivery_Common $oStats A started controller, after
     *                                                    OA_Admin_Statistics_Common::_generatePageURI()
     */
    public static function present(\OA_Admin_Statistics_Delivery_Common $oStats): array
    {
        $columns = self::columns($oStats);
        $isHistory = $oStats instanceof \OA_Admin_Statistics_Delivery_CommonHistory;

        $data = [
            'type' => $isHistory ? ('week' === $oStats->statsBreakdown ? 'week' : 'history') : 'entity',
            'welcome' => (string) $oStats->welcomeText,
            'period' => self::period($oStats, $isHistory),
            'export_url' => $oStats->noStatsAvailable ? null : $oStats->pageURI . 'plugin=advertiser:statshistory',
            'no_stats' => $oStats->noStatsAvailable ? $oStats->showNoStatsString() : null,
            'columns' => $columns,
            'total' => self::cells($oStats, $columns, $oStats->aTotal ?? []),
            'show_totals' => !empty($oStats->showTotals),
        ];

        if ($oStats->noStatsAvailable) {
            return $data;
        }

        if ($isHistory) {
            return $data + self::history($oStats, $columns);
        }

        return $data + self::tree($oStats, $columns);
    }

    /**
     * The visible columns, in the order of the user preferences
     *
     * @return list<array{key: string, label: string, format: string, sort: array}>
     */
    private static function columns(\OA_Admin_Statistics_Delivery_Common $oStats): array
    {
        $formats = [];
        foreach ($oStats->aPlugins as $oPlugin) {
            $formats += $oPlugin->getFormats();
        }

        $columns = [];
        foreach ($oStats->aColumns as $key => $label) {
            if ($oStats->showColumn($key)) {
                $columns[] = [
                    'key' => $key,
                    'label' => $label,
                    'format' => $formats[$key] ?? 'default',
                    'sort' => self::sort($oStats, $key, true),
                ];
            }
        }

        return $columns;
    }

    /**
     * A sortable header: like the legacy one, a column first sorted is
     * sorted descending ($reverse), the name ascending
     */
    private static function sort(\OA_Admin_Statistics_Delivery_Common $oStats, string $field, bool $reverse): array
    {
        return [
            'url' => $oStats->listOrderHref($field, $reverse),
            'direction' => $oStats->listOrderField == $field
                ? ('up' === $oStats->listOrderDirection ? 'ascending' : 'descending')
                : null,
        ];
    }

    /**
     * The values of a row for the given columns, with their links (e.g. to
     * the conversions) and numbers
     *
     * @return list<array{value: string, url: ?string, raw: float}>
     */
    private static function cells(\OA_Admin_Statistics_Delivery_Common $oStats, array $columns, array $row, string $linkParams = 'linkparams'): array
    {
        $cells = [];
        foreach ($columns as $column) {
            $key = $column['key'];
            $link = $oStats->showColumnLink($row, $key);
            $cells[] = [
                'value' => (string) ($row[$key] ?? '-'),
                'url' => $link ? $link . ($row[$linkParams] ?? '') : null,
                'raw' => (float) ($row['_raw'][$key] ?? 0),
            ];
        }

        return $cells;
    }

    private static function period(\OA_Admin_Statistics_Delivery_Common $oStats, bool $isHistory): array
    {
        $preset = (string) ($oStats->aGlobalPrefs['period_preset'] ?? 'today');
        $start = (string) ($oStats->aDates['day_begin'] ?? '');
        $end = (string) ($oStats->aDates['day_end'] ?? '');

        // The other parameters of the page, kept when the form is sent; the
        // "View by" buttons send statsBreakdown after the one kept here
        $hidden = self::params($oStats, ['period_preset', 'period_start', 'period_end']);

        // "View by" goes with the period, as in the legacy pages (not on the daily ones)
        $breakdowns = [];
        if ($isHistory && !empty($oStats->showDaySpanSelector)) {
            foreach (self::BREAKDOWNS as $value => $label) {
                $breakdowns[] = [
                    'value' => $value,
                    'label' => $GLOBALS['str' . $label],
                    'current' => $oStats->statsBreakdown === $value,
                ];
            }
        }

        $presets = array_map(static fn(string $label): string => $GLOBALS['str' . $label], self::PERIOD_PRESETS);

        return \RV\Admin\UI\PeriodPresenter::present($oStats->pageName, $presets, $preset, $start, $end, $hidden) + [
            'show' => !empty($oStats->showDaySpanSelector),
            'breakdowns' => $breakdowns,
        ];
    }

    /**
     * The page parameters, without the given ones, as plain values (the
     * controllers store them HTML-escaped)
     *
     * @param list<string> $without
     *
     * @return array<string, string>
     */
    private static function params(\OA_Admin_Statistics_Delivery_Common $oStats, array $without): array
    {
        $params = [];
        foreach ($oStats->aPageParams as $name => $value) {
            if (!in_array($name, $without, true) && !is_array($value)) {
                $params[$name] = html_entity_decode((string) $value, ENT_QUOTES);
            }
        }

        return $params;
    }

    /**
     * The advertisers → campaigns → banners (or websites → zones) tree
     */
    private static function tree(\OA_Admin_Statistics_Delivery_CommonEntity $oStats, array $columns): array
    {
        $uri = $oStats->pageURI;
        $shareKey = null;
        foreach ($columns as $i => $column) {
            if ('sum_views' === $column['key']) {
                $shareKey = $i;
            }
        }

        // Impressions of the parent of each level: the total for the top one
        $parentViews = [(float) ($oStats->aTotal['_raw']['sum_views'] ?? 0)];
        $rows = [];
        foreach ($oStats->aEntitiesData ?? [] as $e) {
            $level = (int) $e['level'];
            $prefix = (string) $e['prefix'];
            $cells = self::cells($oStats, $columns, $e);
            $views = (float) ($e['_raw']['sum_views'] ?? 0);

            $share = null;
            $parent = $parentViews[$level] ?? 0;
            if (null !== $shareKey && $parent > 0 && $views > 0) {
                $share = $views / $parent;
            }
            $parentViews[$level + 1] = $views;

            $link = $oStats->entityLink($prefix);
            $rows[] = [
                'level' => $level,
                'name' => ('' !== (string) ($e['name'] ?? '')) ? (string) $e['name'] : $GLOBALS['strUntitled'],
                'icon' => self::ENTITY_ICONS[$prefix] ?? 'dot',
                'active' => !empty($e['active']),
                'url' => $link ? $link . '&' . $e['linkparams'] : null,
                'children' => !empty($e['num_children']),
                'expanded' => !empty($e['expanded']),
                'toggle_url' => $uri . (empty($e['expanded']) ? 'expand=' : 'collapse=') . urlencode($prefix . $e['id']),
                'cells' => $cells,
                'share' => $share,
                'share_column' => $shareKey,
            ];
        }

        // Hide parent advertisers/campaigns/websites: switched on when the level is above them
        $levels = [];
        foreach ($oStats->showHideLevels ?? [] as $level => $aLevel) {
            $label = $aLevel['text'];
            foreach (['Advertisers', 'Campaigns', 'Affiliates'] as $entities) {
                if ($label === ($GLOBALS['strShowParent' . $entities] ?? null)) {
                    $label = $GLOBALS['strHideParent' . $entities];
                }
            }
            $levels[] = [
                'label' => $label,
                'checked' => $level < $oStats->startLevel,
                'url' => $uri . 'startlevel=' . $level,
            ];
        }

        return [
            'name_sort' => self::sort($oStats, 'name', false),
            'rows' => $rows,
            'hide_inactive' => $oStats->showHideInactive ? [
                'checked' => (bool) $oStats->hideInactive,
                'url' => $uri . 'hideinactive=' . ($oStats->hideInactive ? 0 : 1),
                'hidden' => $oStats->hideInactive && $oStats->hiddenEntities ? (string) $oStats->hiddenEntitiesText : null,
            ] : null,
            'levels' => $levels,
            'expand_all_url' => $uri . 'expand=all',
            'collapse_all_url' => $uri . 'expand=none',
            'expand_all_key' => $GLOBALS['keyExpandAll'] ?? 'e',
            'collapse_all_key' => $GLOBALS['keyCollapseAll'] ?? 'c',
        ];
    }

    /**
     * The history by day, month, day of week, hour or week
     */
    private static function history(\OA_Admin_Statistics_Delivery_CommonHistory $oStats, array $columns): array
    {
        $rows = [];
        $weeks = [];

        foreach ($oStats->aStatsData ?? [] as $key => $h) {
            $tone = match (true) {
                str_contains((string) ($h['htmlclass'] ?? ''), 'reddark') => 'under',
                str_contains((string) ($h['htmlclass'] ?? ''), 'redlight') => 'over',
                default => null,
            };

            if ('week' === $oStats->statsBreakdown) {
                $days = [];
                foreach ($h['data'] ?? [] as $date => $d) {
                    $days[] = [
                        'key' => (string) $date,
                        'label' => (string) ($d['day'] ?? $date),
                        'cells' => self::cells($oStats, $columns, $d),
                    ];
                }
                $weeks[] = ['label' => (string) $h['week'], 'days' => $days, 'cells' => self::cells($oStats, $columns, $h)];
                $label = (string) $h['week'];
                $url = null;
            } else {
                $label = (string) ($h['date_f'] ?? $key);
                $url = $h['link'] ?? null;
            }

            $rows[] = [
                'key' => (string) $key,
                'label' => $label,
                'url' => $url ?: null,
                'tone' => $tone,
                'cells' => self::cells($oStats, $columns, $h, 'convlinkparams'),
            ];
        }

        // Week days in the order of the user preference, by their full names
        $weekDays = [];
        foreach (array_keys($oStats->weekDays ?? []) as $dow) {
            $weekDays[] = $GLOBALS['strDayFullNames'][$dow] ?? $oStats->weekDays[$dow];
        }

        $pager = null;
        if ($oStats->oPager) {
            $pager = new \RV\Admin\UI\Pager(
                $oStats->oPager->total,
                $oStats->oPager->perPage,
                $oStats->oPager->page,
                $oStats->pageURI . 'page=',
                perPageOptions: $oStats->oPager->perPageOptions,
                perPageAction: $oStats->pageName,
                perPageParams: self::params($oStats, ['setPerPage']),
            );
        }

        return [
            'key_label' => $oStats->statsKey,
            'key_sort' => self::sort($oStats, $oStats->statsBreakdown, true),
            'breakdown' => $oStats->statsBreakdown,
            'rows' => $rows,
            'weeks' => $weeks,
            'week_days' => $weekDays,
            'pager' => $pager,
            'chart' => self::chart($oStats, $columns, $rows),
        ];
    }

    /**
     * The data of the chart: the rows of the table, the numbers of the
     * columns that can be plotted (not ids)
     */
    private static function chart(\OA_Admin_Statistics_Delivery_CommonHistory $oStats, array $columns, array $rows): ?array
    {
        $series = [];
        foreach ($columns as $i => $column) {
            if ('id' !== $column['format']) {
                $series[$i] = ['key' => $column['key'], 'label' => $column['label'], 'format' => $column['format']];
            }
        }
        if (!$series || !$rows) {
            return null;
        }

        // Oldest first, whatever the sort of the table, except for hours and days of week
        $chartRows = $rows;
        if (in_array($oStats->statsBreakdown, ['day', 'week', 'month'], true)) {
            usort($chartRows, static fn(array $a, array $b) => strcmp($a['key'], $b['key']));
        } elseif ('hour' === $oStats->statsBreakdown) {
            usort($chartRows, static fn(array $a, array $b) => (int) $a['key'] <=> (int) $b['key']);
        }

        $default = array_key_first($series);
        foreach ($series as $i => $s) {
            if ('sum_views' === $s['key']) {
                $default = $i;
            }
        }

        return [
            'breakdown' => $oStats->statsBreakdown,
            'series' => array_values($series),
            'metric' => $series[$default]['key'],
            'rows' => array_map(static fn(array $row) => [
                'key' => $row['key'],
                'label' => $row['label'],
                'url' => $row['url'],
                'raw' => array_values(array_map(static fn($i) => $row['cells'][$i]['raw'], array_keys($series))),
                'values' => array_values(array_map(static fn($i) => $row['cells'][$i]['value'], array_keys($series))),
            ], $chartRows),
        ];
    }
}
