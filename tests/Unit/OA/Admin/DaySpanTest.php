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

namespace RV\Tests\Unit\OA\Admin;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use OA_Admin_DaySpan;
use Date;

require_once MAX_PATH . '/lib/OA/Admin/DaySpan.php';
require_once MAX_PATH . '/lib/pear/Date.php';
/**
 * A class for testing the OA_Admin_DaySpan class.
 *
 * @package    OpenXAdmin
 * @subpackage TestSuite
 */
#[Group('admin')]
class DaySpanTest extends TestCase
{
    /**
     * A method to test the set/get methods:
     *  - setSpanDays()
     *  - getStartDate()
     *  - getEndDate()
     *  - getStartDateString()
     *  - getEndDateString()
     */
    public function testSetAndGet(): void
    {
        $oDaySpan = new OA_Admin_DaySpan();

        $oTestStartDate = new Date('1987-04-12 15:10:11');
        $oTestEndDate = new Date('2004-10-12 23:59:58');

        $oDaySpan->setSpanDays($oTestStartDate, $oTestEndDate);

        // Dates should not be equal, as span dates will be "rounded"
        $this->assertNotEquals($oDaySpan->getStartDate(), $oTestStartDate);
        $this->assertNotEquals($oDaySpan->getEndDate(), $oTestEndDate);

        // Round the test dates, and ensure they match!
        $oTestStartDate->setHour(0);
        $oTestStartDate->setMinute(0);
        $oTestStartDate->setSecond(0);
        $oTestEndDate->setHour(23);
        $oTestEndDate->setMinute(59);
        $oTestEndDate->setSecond(59);
        $this->assertEquals($oDaySpan->getStartDate(), $oTestStartDate);
        $this->assertEquals($oDaySpan->getEndDate(), $oTestEndDate);

        // Test the default format for the string methods
        $this->assertEquals('1987-04-12', $oDaySpan->getStartDateString());
        $this->assertEquals('2004-10-12', $oDaySpan->getEndDateString());

        // Test custom formats for the string methods
        $this->assertEquals('12-04-1987', $oDaySpan->getStartDateString('%d-%m-%Y'));
        $this->assertEquals('12-10-04', $oDaySpan->getEndDateString('%d-%m-%y'));
    }

    /**
     * A method to test the getBeginOfWeek() method.
     */
    public function testGetBeginOfWeek(): void
    {
        $oDaySpan = new OA_Admin_DaySpan();

        unset($GLOBALS['_MAX']['PREF']['ui_week_start_day']);
        $beginOfWeek = $oDaySpan->getBeginOfWeek();
        $this->assertEquals(0, $beginOfWeek);

        $GLOBALS['_MAX']['PREF']['ui_week_start_day'] = 0;
        $beginOfWeek = $oDaySpan->getBeginOfWeek();
        $this->assertEquals(0, $beginOfWeek);

        $GLOBALS['_MAX']['PREF']['ui_week_start_day'] = 1;
        $beginOfWeek = $oDaySpan->getBeginOfWeek();
        $this->assertEquals(1, $beginOfWeek);
    }

    /**
     * A method to test the dates returned by the _getSpanDates()
     * method when used with the 'friendly' preset "today".
     */
    public function test_getSpanDatesToday(): void
    {
        $oDaySpan = new OA_Admin_DaySpan();

        $oDaySpan->oNowDate = new Date('2007-05-09');

        $aDates = $oDaySpan->_getSpanDates('today');
        $this->assertEquals('2007-05-09', $aDates['start']->format('%Y-%m-%d'));
        $this->assertEquals('2007-05-09', $aDates['end']->format('%Y-%m-%d'));

        $oDaySpan->oNowDate = new Date('2007-05-10');

        $aDates = $oDaySpan->_getSpanDates('today');
        $this->assertEquals('2007-05-10', $aDates['start']->format('%Y-%m-%d'));
        $this->assertEquals('2007-05-10', $aDates['end']->format('%Y-%m-%d'));
    }

    /**
     * A method to test the dates returned by the _getSpanDates()
     * method when used with the 'friendly' preset "yesterday".
     */
    public function test_getSpanDatesYesterday(): void
    {
        $oDaySpan = new OA_Admin_DaySpan();

        $oDaySpan->oNowDate = new Date('2007-05-09');

        $aDates = $oDaySpan->_getSpanDates('yesterday');
        $this->assertEquals('2007-05-08', $aDates['start']->format('%Y-%m-%d'));
        $this->assertEquals('2007-05-08', $aDates['end']->format('%Y-%m-%d'));

        $oDaySpan->oNowDate = new Date('2007-05-10');

        $aDates = $oDaySpan->_getSpanDates('yesterday');
        $this->assertEquals('2007-05-09', $aDates['start']->format('%Y-%m-%d'));
        $this->assertEquals('2007-05-09', $aDates['end']->format('%Y-%m-%d'));
    }

    /**
     * A method to test the dates returned by the _getSpanDates()
     * method when used with the 'friendly' preset "this_week".
     */
    public function test_getSpanDatesThisWeek(): void
    {
        $oDaySpan = new OA_Admin_DaySpan();

        // Test with start of week on Sunday
        $GLOBALS['_MAX']['PREF']['ui_week_start_day'] = 0;

        $oDaySpan->oNowDate = new Date('2007-05-09');

        $aDates = $oDaySpan->_getSpanDates('this_week');
        $this->assertEquals('2007-05-06', $aDates['start']->format('%Y-%m-%d'));
        $this->assertEquals('2007-05-09', $aDates['end']->format('%Y-%m-%d')); // Only shows to today, not real "end of week".

        $oDaySpan->oNowDate = new Date('2007-05-10');

        $aDates = $oDaySpan->_getSpanDates('this_week');
        $this->assertEquals('2007-05-06', $aDates['start']->format('%Y-%m-%d'));
        $this->assertEquals('2007-05-10', $aDates['end']->format('%Y-%m-%d')); // Only shows to today, not real "end of week".

        // Special test on a Sunday!
        $oDaySpan->oNowDate = new Date('2007-05-06');

        $aDates = $oDaySpan->_getSpanDates('this_week');
        $this->assertEquals('2007-05-06', $aDates['start']->format('%Y-%m-%d'));
        $this->assertEquals('2007-05-06', $aDates['end']->format('%Y-%m-%d')); // Only shows to today, not real "end of week".

        // Special test on a Monday!
        $oDaySpan->oNowDate = new Date('2007-05-07');

        $aDates = $oDaySpan->_getSpanDates('this_week');
        $this->assertEquals('2007-05-06', $aDates['start']->format('%Y-%m-%d'));
        $this->assertEquals('2007-05-07', $aDates['end']->format('%Y-%m-%d')); // Only shows to today, not real "end of week".

        // Test with start of week on Monday
        $GLOBALS['_MAX']['PREF']['ui_week_start_day'] = 1;

        $oDaySpan->oNowDate = new Date('2007-05-09');

        $aDates = $oDaySpan->_getSpanDates('this_week');
        $this->assertEquals('2007-05-07', $aDates['start']->format('%Y-%m-%d'));
        $this->assertEquals('2007-05-09', $aDates['end']->format('%Y-%m-%d')); // Only shows to today, not real "end of week".

        $oDaySpan->oNowDate = new Date('2007-05-10');

        $aDates = $oDaySpan->_getSpanDates('this_week');
        $this->assertEquals('2007-05-07', $aDates['start']->format('%Y-%m-%d'));
        $this->assertEquals('2007-05-10', $aDates['end']->format('%Y-%m-%d')); // Only shows to today, not real "end of week".

        // Special test on a Sunday!
        $oDaySpan->oNowDate = new Date('2007-05-06');

        $aDates = $oDaySpan->_getSpanDates('this_week');
        $this->assertEquals('2007-04-30', $aDates['start']->format('%Y-%m-%d'));
        $this->assertEquals('2007-05-06', $aDates['end']->format('%Y-%m-%d')); // Only shows to today, not real "end of week".

        // Special test on a Monday!
        $oDaySpan->oNowDate = new Date('2007-05-07');

        $aDates = $oDaySpan->_getSpanDates('this_week');
        $this->assertEquals('2007-05-07', $aDates['start']->format('%Y-%m-%d'));
        $this->assertEquals('2007-05-07', $aDates['end']->format('%Y-%m-%d')); // Only shows to today, not real "end of week".
    }

    /**
     * A method to test the dates returned by the _getSpanDates()
     * method when used with the 'friendly' preset "last_week".
     */
    public function test_getSpanDatesLastWeek(): void
    {
        $oDaySpan = new OA_Admin_DaySpan();

        // Test with start of week on Sunday
        $GLOBALS['_MAX']['PREF']['ui_week_start_day'] = 0;

        $oDaySpan->oNowDate = new Date('2007-05-09');

        $aDates = $oDaySpan->_getSpanDates('last_week');
        $this->assertEquals('2007-04-29', $aDates['start']->format('%Y-%m-%d'));
        $this->assertEquals('2007-05-05', $aDates['end']->format('%Y-%m-%d'));

        $oDaySpan->oNowDate = new Date('2007-05-10');

        $aDates = $oDaySpan->_getSpanDates('last_week');
        $this->assertEquals('2007-04-29', $aDates['start']->format('%Y-%m-%d'));
        $this->assertEquals('2007-05-05', $aDates['end']->format('%Y-%m-%d'));

        // Special test on a Sunday!
        $oDaySpan->oNowDate = new Date('2007-05-06');

        $aDates = $oDaySpan->_getSpanDates('last_week');
        $this->assertEquals('2007-04-29', $aDates['start']->format('%Y-%m-%d'));
        $this->assertEquals('2007-05-05', $aDates['end']->format('%Y-%m-%d'));

        // Special test on a Monday!
        $oDaySpan->oNowDate = new Date('2007-05-07');

        $aDates = $oDaySpan->_getSpanDates('last_week');
        $this->assertEquals('2007-04-29', $aDates['start']->format('%Y-%m-%d'));
        $this->assertEquals('2007-05-05', $aDates['end']->format('%Y-%m-%d'));

        // Test with start of week on Monday
        $GLOBALS['_MAX']['PREF']['ui_week_start_day'] = 1;

        $oDaySpan->oNowDate = new Date('2007-05-09');

        $aDates = $oDaySpan->_getSpanDates('last_week');
        $this->assertEquals('2007-04-30', $aDates['start']->format('%Y-%m-%d'));
        $this->assertEquals('2007-05-06', $aDates['end']->format('%Y-%m-%d'));

        $oDaySpan->oNowDate = new Date('2007-05-10');

        $aDates = $oDaySpan->_getSpanDates('last_week');
        $this->assertEquals('2007-04-30', $aDates['start']->format('%Y-%m-%d'));
        $this->assertEquals('2007-05-06', $aDates['end']->format('%Y-%m-%d'));

        // Special test on a Sunday!
        $oDaySpan->oNowDate = new Date('2007-05-06');

        $aDates = $oDaySpan->_getSpanDates('last_week');
        $this->assertEquals('2007-04-23', $aDates['start']->format('%Y-%m-%d'));
        $this->assertEquals('2007-04-29', $aDates['end']->format('%Y-%m-%d'));

        // Special test on a Monday!
        $oDaySpan->oNowDate = new Date('2007-05-07');

        $aDates = $oDaySpan->_getSpanDates('last_week');
        $this->assertEquals('2007-04-30', $aDates['start']->format('%Y-%m-%d'));
        $this->assertEquals('2007-05-06', $aDates['end']->format('%Y-%m-%d'));
    }

    /**
     * A method to test the dates returned by the _getSpanDates()
     * method when used with the 'friendly' preset "last_7_days".
     */
    public function test_getSpanDatesLast7Days(): void
    {
        $oDaySpan = new OA_Admin_DaySpan();

        $oDaySpan->oNowDate = new Date('2007-05-09');

        $aDates = $oDaySpan->_getSpanDates('last_7_days');
        $this->assertEquals('2007-05-02', $aDates['start']->format('%Y-%m-%d'));
        $this->assertEquals('2007-05-08', $aDates['end']->format('%Y-%m-%d'));

        $oDaySpan->oNowDate = new Date('2007-05-10');

        $aDates = $oDaySpan->_getSpanDates('last_7_days');
        $this->assertEquals('2007-05-03', $aDates['start']->format('%Y-%m-%d'));
        $this->assertEquals('2007-05-09', $aDates['end']->format('%Y-%m-%d'));
    }

    /**
     * A method to test the dates returned by the _getSpanDates()
     * method when used with the 'friendly' preset "this_month".
     */
    public function test_getSpanDatesThisMonth(): void
    {
        $oDaySpan = new OA_Admin_DaySpan();

        $oDaySpan->oNowDate = new Date('2007-05-09');

        $aDates = $oDaySpan->_getSpanDates('this_month');
        $this->assertEquals('2007-05-01', $aDates['start']->format('%Y-%m-%d'));
        $this->assertEquals('2007-05-09', $aDates['end']->format('%Y-%m-%d'));  // Only shows to today, not real "end of month".

        $oDaySpan->oNowDate = new Date('2007-05-10');

        $aDates = $oDaySpan->_getSpanDates('this_month');
        $this->assertEquals('2007-05-01', $aDates['start']->format('%Y-%m-%d'));
        $this->assertEquals('2007-05-10', $aDates['end']->format('%Y-%m-%d'));  // Only shows to today, not real "end of month".
    }

    /**
     * A method to test the dates returned by the _getSpanDates()
     * method when used with the 'friendly' preset "this_month_full".
     */
    public function test_getSpanDatesThisMonthFull(): void
    {
        $oDaySpan = new OA_Admin_DaySpan();

        $oDaySpan->oNowDate = new Date('2007-05-09');

        $aDates = $oDaySpan->_getSpanDates('this_month_full');
        $this->assertEquals('2007-05-01', $aDates['start']->format('%Y-%m-%d'));
        $this->assertEquals('2007-05-31', $aDates['end']->format('%Y-%m-%d'));

        $oDaySpan->oNowDate = new Date('2007-05-10');

        $aDates = $oDaySpan->_getSpanDates('this_month_full');
        $this->assertEquals('2007-05-01', $aDates['start']->format('%Y-%m-%d'));
        $this->assertEquals('2007-05-31', $aDates['end']->format('%Y-%m-%d'));
    }

    /**
     * A method to test the dates returned by the _getSpanDates()
     * method when used with the 'friendly' preset "this_month_remainder".
     */
    public function test_getSpanDatesThisMonthRemainder(): void
    {
        $oDaySpan = new OA_Admin_DaySpan();

        $oDaySpan->oNowDate = new Date('2007-05-09');

        $aDates = $oDaySpan->_getSpanDates('this_month_remainder');
        $this->assertEquals('2007-05-09', $aDates['start']->format('%Y-%m-%d')); // Only shows from today, not real "start of month".
        $this->assertEquals('2007-05-31', $aDates['end']->format('%Y-%m-%d'));

        $oDaySpan->oNowDate = new Date('2007-05-10');

        $aDates = $oDaySpan->_getSpanDates('this_month_remainder');
        $this->assertEquals('2007-05-10', $aDates['start']->format('%Y-%m-%d')); // Only shows from today, not real "start of month".
        $this->assertEquals('2007-05-31', $aDates['end']->format('%Y-%m-%d'));
    }

    /**
     * A method to test the dates returned by the _getSpanDates()
     * method when used with the 'friendly' preset "next_month".
     */
    public function test_getSpanDatesNextMonth(): void
    {
        $oDaySpan = new OA_Admin_DaySpan();

        $oDaySpan->oNowDate = new Date('2007-05-09');

        $aDates = $oDaySpan->_getSpanDates('next_month');
        $this->assertEquals('2007-06-01', $aDates['start']->format('%Y-%m-%d'));
        $this->assertEquals('2007-06-30', $aDates['end']->format('%Y-%m-%d'));

        $oDaySpan->oNowDate = new Date('2007-05-10');

        $aDates = $oDaySpan->_getSpanDates('next_month');
        $this->assertEquals('2007-06-01', $aDates['start']->format('%Y-%m-%d'));
        $this->assertEquals('2007-06-30', $aDates['end']->format('%Y-%m-%d'));
    }

    /**
     * A method to test the dates returned by the _getSpanDates()
     * method when used with the 'friendly' preset "last_month".
     */
    public function test_getSpanDatesLastMonth(): void
    {
        $oDaySpan = new OA_Admin_DaySpan();

        $oDaySpan->oNowDate = new Date('2007-05-09');

        $aDates = $oDaySpan->_getSpanDates('last_month');
        $this->assertEquals('2007-04-01', $aDates['start']->format('%Y-%m-%d'));
        $this->assertEquals('2007-04-30', $aDates['end']->format('%Y-%m-%d'));

        $oDaySpan->oNowDate = new Date('2007-05-10');

        $aDates = $oDaySpan->_getSpanDates('last_month');
        $this->assertEquals('2007-04-01', $aDates['start']->format('%Y-%m-%d'));
        $this->assertEquals('2007-04-30', $aDates['end']->format('%Y-%m-%d'));
    }

    /**
     * A method to test the setSpanPresetValue() method.
     */
    public function testSetSpanPresetValue(): void
    {
        $oDaySpan = new OA_Admin_DaySpan();

        $oDaySpan->oNowDate = new Date('2007-05-09');

        $oDaySpan->setSpanPresetValue('today');
        $this->assertEquals('2007-05-09', $oDaySpan->getStartDateString());
        $this->assertEquals('2007-05-09', $oDaySpan->getEndDateString());

        $oDaySpan->oNowDate = new Date('2007-05-10');

        $oDaySpan->setSpanPresetValue('today');
        $this->assertEquals('2007-05-10', $oDaySpan->getStartDateString());
        $this->assertEquals('2007-05-10', $oDaySpan->getEndDateString());
    }

    /**
     * A method to test the getPreset() method.
     */
    public function testGetPreset(): void
    {
        // Test with no dates set
        $oDaySpan = new OA_Admin_DaySpan();
        $oDaySpan->oStartDate = null;
        $oDaySpan->oEndDate = null;
        $result = $oDaySpan->getPreset();
        $this->assertNull($oDaySpan->oStartDate);
        $this->assertNull($oDaySpan->oEndDate);
        $this->assertEquals('specific', $result);

        // Test with "today"
        $oDaySpan = new OA_Admin_DaySpan();
        $result = $oDaySpan->getPreset();
        $this->assertEquals('today', $result);

        // Test with specific range
        $oDaySpan = new OA_Admin_DaySpan();
        $oTestStartDate = new Date('1987-04-12 15:10:11');
        $oTestEndDate = new Date('2004-10-12 23:59:59');
        $oDaySpan->setSpanDays($oTestStartDate, $oTestEndDate);
        $result = $oDaySpan->getPreset();
        $this->assertEquals('specific', $result);
    }

    /**
     * A method to test the the getDaysInSpan() method.
     */
    public function testGetDaysInSpan(): void
    {
        $oDaySpan = new OA_Admin_DaySpan();

        $oTestStartDate = new Date('1999-12-31 12:34:56');
        $oDaySpan->setSpanDays($oTestStartDate, $oTestStartDate);
        $this->assertEquals(1, $oDaySpan->getDaysInSpan());

        $oTestStartDate = new Date('1999-12-31 12:34:56');
        $oTestEndDate = new Date('2000-01-01 12:43:32');
        $oDaySpan->setSpanDays($oTestStartDate, $oTestEndDate);
        $this->assertEquals(2, $oDaySpan->getDaysInSpan());

        $oTestStartDate = new Date('1999-12-31 12:34:56');
        $oTestEndDate = new Date('2000-03-01 12:43:32');
        $oDaySpan->setSpanDays($oTestStartDate, $oTestEndDate);
        $this->assertEquals($oDaySpan->getDaysInSpan(), 1 + 31 + 29 + 1); // 31st of Dec + All of Jan + All of Feb (leap year!) + 1st of Mar
    }

    /**
     * A method to test the getDayArray() method.
     */
    public function testGetDayArray(): void
    {
        $oDaySpan = new OA_Admin_DaySpan();

        $oTestStartDate = new Date('2006-09-26');
        $oTestEndDate = new Date('2006-09-26');
        $aExpectedResult = ['2006-09-26'];
        $oDaySpan->setSpanDays($oTestStartDate, $oTestEndDate);
        $this->assertEquals($aExpectedResult, $oDaySpan->getDayArray());

        $oTestStartDate = new Date('2006-09-26');
        $oTestEndDate = new Date('2006-10-03');
        $aExpectedResult = [
            '2006-09-26',
            '2006-09-27',
            '2006-09-28',
            '2006-09-29',
            '2006-09-30',
            '2006-10-01',
            '2006-10-02',
            '2006-10-03',
        ];
        $oDaySpan->setSpanDays($oTestStartDate, $oTestEndDate);
        $this->assertEquals($aExpectedResult, $oDaySpan->getDayArray());
    }
}
