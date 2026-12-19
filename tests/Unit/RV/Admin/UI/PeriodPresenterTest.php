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

namespace RV\Tests\Unit\RV\Admin\UI;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use OA_Admin_DaySpan;
use RV\Admin\UI\PeriodPresenter;

require_once MAX_PATH . '/lib/OA/Admin/DaySpan.php';
/**
 * Tests the period form's data: each preset with the dates rv-admin.js fills
 * in when it is picked.
 *
 * @package    RV_Admin
 * @subpackage TestSuite
 */
#[Group('admin')]
class PeriodPresenterTest extends TestCase
{
    private const PRESETS = [
        'today' => 'Today',
        'last_7_days' => 'Last 7 days',
        'all_stats' => 'All statistics',
        'specific' => 'Specific dates',
    ];

    public function testPresetsHaveTheirDates(): void
    {
        $view = PeriodPresenter::present('stats.php', self::PRESETS, 'today', '2026-01-01', '2026-01-01', ['clientid' => '1']);

        $this->assertEquals('stats.php', $view['action']);
        $this->assertEquals(['clientid' => '1'], $view['hidden']);
        $this->assertEquals(array_column($view['presets'], 'value'), array_keys(self::PRESETS));
        $this->assertEquals(array_column($view['presets'], 'label'), array_values(self::PRESETS));

        $presets = array_column($view['presets'], null, 'value');
        $oDaySpan = new OA_Admin_DaySpan('today');
        $today = $oDaySpan->getStartDate()->format('%Y-%m-%d');
        $this->assertEquals([$presets['today']['start'], $presets['today']['end']], [$today, $today]);

        $this->assertEquals($presets['last_7_days']['end'], date('Y-m-d', strtotime($today . ' -1 day')));
        $this->assertEquals($presets['last_7_days']['start'], date('Y-m-d', strtotime($today . ' -7 days')));

        // No dates of their own
        $this->assertEquals(['', ''], [$presets['all_stats']['start'], $presets['all_stats']['end']]);
        $this->assertEquals(['', ''], [$presets['specific']['start'], $presets['specific']['end']]);
    }

    public function testThePeriodShown(): void
    {
        $view = PeriodPresenter::present('stats.php', self::PRESETS, 'specific', '2026-01-01', '2026-01-31');
        $this->assertEquals(['specific', '2026-01-01', '2026-01-31'], [$view['preset'], $view['start'], $view['end']]);

        // All statistics: whatever dates the page worked out aren't shown
        $view = PeriodPresenter::present('stats.php', self::PRESETS, 'all_stats', '2020-03-01', '2026-01-31');
        $this->assertEquals(['', ''], [$view['start'], $view['end']]);

        $view = PeriodPresenter::present('stats.php', self::PRESETS, 'specific', null, null);
        $this->assertEquals(['', ''], [$view['start'], $view['end']]);
    }

    public function testTheFirstWeekdayComesFromThePreferences(): void
    {
        $saved = $GLOBALS['_MAX']['PREF']['ui_week_start_day'] ?? null;
        try {
            $GLOBALS['_MAX']['PREF']['ui_week_start_day'] = '1';
            $this->assertSame(1, PeriodPresenter::present('stats.php', [], 'today', null, null)['first_weekday']);
        } finally {
            $GLOBALS['_MAX']['PREF']['ui_week_start_day'] = $saved;
        }
    }
}
