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

use RV\Admin\UI\PeriodPresenter;

require_once MAX_PATH . '/lib/OA/Admin/DaySpan.php';

/**
 * Tests the period form's data: each preset with the dates rv-admin.js fills
 * in when it is picked.
 *
 * @package    RV_Admin
 * @subpackage TestSuite
 */
class Test_RV_Admin_UI_PeriodPresenter extends UnitTestCase
{
    private const PRESETS = [
        'today' => 'Today',
        'last_7_days' => 'Last 7 days',
        'all_stats' => 'All statistics',
        'specific' => 'Specific dates',
    ];

    public function testPresetsHaveTheirDates()
    {
        $view = PeriodPresenter::present('stats.php', self::PRESETS, 'today', '2026-01-01', '2026-01-01', ['clientid' => '1']);

        $this->assertEqual($view['action'], 'stats.php');
        $this->assertEqual($view['hidden'], ['clientid' => '1']);
        $this->assertEqual(array_column($view['presets'], 'value'), array_keys(self::PRESETS));
        $this->assertEqual(array_column($view['presets'], 'label'), array_values(self::PRESETS));

        $presets = array_column($view['presets'], null, 'value');
        $oDaySpan = new OA_Admin_DaySpan('today');
        $today = $oDaySpan->getStartDate()->format('%Y-%m-%d');
        $this->assertEqual([$presets['today']['start'], $presets['today']['end']], [$today, $today]);

        $this->assertEqual($presets['last_7_days']['end'], date('Y-m-d', strtotime($today . ' -1 day')));
        $this->assertEqual($presets['last_7_days']['start'], date('Y-m-d', strtotime($today . ' -7 days')));

        // No dates of their own
        $this->assertEqual([$presets['all_stats']['start'], $presets['all_stats']['end']], ['', '']);
        $this->assertEqual([$presets['specific']['start'], $presets['specific']['end']], ['', '']);
    }

    public function testThePeriodShown()
    {
        $view = PeriodPresenter::present('stats.php', self::PRESETS, 'specific', '2026-01-01', '2026-01-31');
        $this->assertEqual([$view['preset'], $view['start'], $view['end']], ['specific', '2026-01-01', '2026-01-31']);

        // All statistics: whatever dates the page worked out aren't shown
        $view = PeriodPresenter::present('stats.php', self::PRESETS, 'all_stats', '2020-03-01', '2026-01-31');
        $this->assertEqual([$view['start'], $view['end']], ['', '']);

        $view = PeriodPresenter::present('stats.php', self::PRESETS, 'specific', null, null);
        $this->assertEqual([$view['start'], $view['end']], ['', '']);
    }

    public function testTheFirstWeekdayComesFromThePreferences()
    {
        $saved = $GLOBALS['_MAX']['PREF']['ui_week_start_day'] ?? null;
        try {
            $GLOBALS['_MAX']['PREF']['ui_week_start_day'] = '1';
            $this->assertIdentical(PeriodPresenter::present('stats.php', [], 'today', null, null)['first_weekday'], 1);
        } finally {
            $GLOBALS['_MAX']['PREF']['ui_week_start_day'] = $saved;
        }
    }
}
