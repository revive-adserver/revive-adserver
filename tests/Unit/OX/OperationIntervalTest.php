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

namespace RV\Tests\Unit\OX;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use RV;
use OX_OperationInterval;
use PEAR;
use TestEnv;
use Date;

require_once RV_PATH . '/lib/RV.php';
require_once MAX_PATH . '/lib/Max.php';
require_once MAX_PATH . '/lib/OA.php';
require_once OX_PATH . '/lib/OX.php';
require_once LIB_PATH . '/OperationInterval.php';
require_once OX_PATH . '/lib/pear/Date.php';
/**
 * A class for testing the OX_OperationInterval class.
 *
 * @package    OpenX
 * @subpackage TestSuite
 */
#[Group('mtc')]
class OperationIntervalTest extends TestCase
{
    /**
     * A method to test the checkOperationIntervalValue() method.
     *
     */
    public function testCheckOperationIntervalValue(): void
    {
        RV::disableErrorHandling();
        for ($i = -1; $i <= 61; $i++) {
            $result = OX_OperationInterval::checkOperationIntervalValue($i);
            if (
                in_array($i, [1, 2, 3, 4, 5, 6, 10, 12, 15, 20, 30, 60])
            ) {
                $this->assertTrue((bool) $result);
            } else {
                $this->assertTrue((bool) PEAR::isError($result));
            }
            $result = OX_OperationInterval::checkOperationIntervalValue(120);
            $this->assertTrue((bool) PEAR::isError($result));
        }
        RV::enableErrorHandling();
    }

    /**
     * A method to test the convertDateRangeToOperationIntervalID() method.
     */
    public function testConvertDateRangeToOperationIntervalID(): void
    {
        // Test the first operation interval ID range in the week the test was written,
        // using a default operation interval of 60 minutes
        $start = new Date('2004-08-15 00:00:00');
        $end = new Date('2004-08-15 00:59:59');
        $result = OX_OperationInterval::convertDateRangeToOperationIntervalID($start, $end, 60);
        $this->assertEquals(0, $result);
        // Test the same range with a new operation interval of 30 minutes to make
        // sure that the range is recognised as spanning two operation interval IDs
        $result = OX_OperationInterval::convertDateRangeToOperationIntervalID($start, $end, 30);
        $this->assertFalse((bool) $result);
        // Test the second operation interval ID range in the week the test was written,
        // using an operation interval of 30 minutes, and a non-definative date range
        $start = new Date('2004-08-15 00:35:00');
        $end = new Date('2004-08-15 00:40:00');
        $result = OX_OperationInterval::convertDateRangeToOperationIntervalID($start, $end, 30);
        $this->assertEquals(1, $result);
    }

    /**
     * A method to test the convertDateToOperationIntervalID() method.
     */
    public function testConvertDateToOperationIntervalID(): void
    {
        // Test a date in the first operation interval ID in the week before the test was
        // written, using a default operation interval of 60 minutes
        $date = new Date('2004-08-08 00:40:00');
        $result = OX_OperationInterval::convertDateToOperationIntervalID($date, 60);
        $this->assertEquals(0, $result);
        // Test a date in the last operation interval ID in the week before the test was
        // written, using an operation interval of 30 minutes
        $date = new Date('2004-08-14 23:40:00');
        $result = OX_OperationInterval::convertDateToOperationIntervalID($date, 30);
        $this->assertEquals(335, $result);
    }

    /**
     * A method to test the convertDateToOperationIntervalStartAndEndDates() method.
     */
    public function testConvertDateToOperationIntervalStartAndEndDates(): void
    {
        // Test a date in the first operation interval ID in the week before the test was
        // written, using a default operation interval of 60 minutes
        $date = new Date('2004-08-08 00:40:00');
        $aDates = OX_OperationInterval::convertDateToOperationIntervalStartAndEndDates($date, 60);
        $this->assertEquals(new Date('2004-08-08 00:00:00'), $aDates['start']);
        $this->assertEquals(new Date('2004-08-08 00:59:59'), $aDates['end']);
        // Test the same date, but with an operation interval of 30 minutes
        $aDates = OX_OperationInterval::convertDateToOperationIntervalStartAndEndDates($date, 30);
        $this->assertEquals(new Date('2004-08-08 00:30:00'), $aDates['start']);
        $this->assertEquals(new Date('2004-08-08 00:59:59'), $aDates['end']);
    }

    public function testAddOperationIntervalTimeSpan(): void
    {
        $date = new Date('2004-08-08 00:40:00');
        $nextDate = OX_OperationInterval::addOperationIntervalTimeSpan($date, 60);
        $this->assertEquals(new Date('2004-08-08 01:40:00'), $nextDate);
        // Test the same date, but with an operation interval of 30 minutes
        $nextDate = OX_OperationInterval::addOperationIntervalTimeSpan($date, 30);
        $this->assertEquals(new Date('2004-08-08 01:10:00'), $nextDate);
    }

    /**
     * A method to test the convertDateToPreviousOperationIntervalStartAndEndDates() method.
     */
    public function testConvertDateToPreviousOperationIntervalStartAndEndDates(): void
    {
        // Test a date in the first operation interval ID in the week before the test was
        // written, using a default operation interval of 60 minutes
        $date = new Date('2004-08-08 00:40:00');
        $aDates = OX_OperationInterval::convertDateToPreviousOperationIntervalStartAndEndDates($date, 60);
        $this->assertEquals(new Date('2004-08-07 23:00:00'), $aDates['start']);
        $this->assertEquals(new Date('2004-08-07 23:59:59'), $aDates['end']);
        // Test the same date, but with an operation interval of 30 minutes
        $aDates = OX_OperationInterval::convertDateToPreviousOperationIntervalStartAndEndDates($date, 30);
        $this->assertEquals(new Date('2004-08-08 00:00:00'), $aDates['start']);
        $this->assertEquals(new Date('2004-08-08 00:29:59'), $aDates['end']);
    }

    /**
     * A method to test the convertDateToNextOperationIntervalStartAndEndDates() method.
     */
    public function testConvertDateToNextOperationIntervalStartAndEndDates(): void
    {
        // Test a date in the first operation interval ID in the week before the test was
        // written, using a default operation interval of 60 minutes
        $date = new Date('2004-08-08 00:40:00');
        $aDates = OX_OperationInterval::convertDateToNextOperationIntervalStartAndEndDates($date, 60);
        $this->assertEquals(new Date('2004-08-08 01:00:00'), $aDates['start']);
        $this->assertEquals(new Date('2004-08-08 01:59:59'), $aDates['end']);
        // Test the same date, but with an operation interval of 30 minutes
        $aDates = OX_OperationInterval::convertDateToNextOperationIntervalStartAndEndDates($date, 30);
        $this->assertEquals(new Date('2004-08-08 01:00:00'), $aDates['start']);
        $this->assertEquals(new Date('2004-08-08 01:29:59'), $aDates['end']);
    }

    /**
     * A method to test the previousOperationIntervalID() method.
     */
    public function testPreviousOperationIntervalID(): void
    {
        $operationIntervalID = 1;
        $operationInterval = 60;
        $operationIntervalID = OX_OperationInterval::previousOperationIntervalID($operationIntervalID, $operationInterval);
        $this->assertEquals(0, $operationIntervalID);
        $operationIntervalID = OX_OperationInterval::previousOperationIntervalID($operationIntervalID, $operationInterval);
        $this->assertEquals(167, $operationIntervalID);
        $operationIntervalID = OX_OperationInterval::previousOperationIntervalID($operationIntervalID, $operationInterval);
        $this->assertEquals(166, $operationIntervalID);

        $operationIntervalID = 1;
        $operationInterval = 60;
        $intervals = 3;
        $operationIntervalID = OX_OperationInterval::previousOperationIntervalID($operationIntervalID, $operationInterval, $intervals);
        $this->assertEquals(166, $operationIntervalID);
        $operationIntervalID = OX_OperationInterval::previousOperationIntervalID($operationIntervalID, $operationInterval, $intervals);
        $this->assertEquals(163, $operationIntervalID);

        $operationIntervalID = 1;
        $operationInterval = 30;
        $operationIntervalID = OX_OperationInterval::previousOperationIntervalID($operationIntervalID, $operationInterval);
        $this->assertEquals(0, $operationIntervalID);
        $operationIntervalID = OX_OperationInterval::previousOperationIntervalID($operationIntervalID, $operationInterval);
        $this->assertEquals(335, $operationIntervalID);
        $operationIntervalID = OX_OperationInterval::previousOperationIntervalID($operationIntervalID, $operationInterval);
        $this->assertEquals(334, $operationIntervalID);

        $operationIntervalID = 1;
        $operationInterval = 30;
        $intervals = 3;
        $operationIntervalID = OX_OperationInterval::previousOperationIntervalID($operationIntervalID, $operationInterval, $intervals);
        $this->assertEquals(334, $operationIntervalID);
        $operationIntervalID = OX_OperationInterval::previousOperationIntervalID($operationIntervalID, $operationInterval, $intervals);
        $this->assertEquals(331, $operationIntervalID);
    }

    /**
     * A method to test the nextOperationIntervalID() method.
     */
    public function testNextOperationIntervalID(): void
    {
        $operationIntervalID = 166;
        $operationInterval = 60;
        $operationIntervalID = OX_OperationInterval::nextOperationIntervalID($operationIntervalID, $operationInterval);
        $this->assertEquals(167, $operationIntervalID);
        $operationIntervalID = OX_OperationInterval::nextOperationIntervalID($operationIntervalID, $operationInterval);
        $this->assertEquals(0, $operationIntervalID);
        $operationIntervalID = OX_OperationInterval::nextOperationIntervalID($operationIntervalID, $operationInterval);
        $this->assertEquals(1, $operationIntervalID);

        $operationIntervalID = 166;
        $operationInterval = 60;
        $intervals = 3;
        $operationIntervalID = OX_OperationInterval::nextOperationIntervalID($operationIntervalID, $operationInterval, $intervals);
        $this->assertEquals(1, $operationIntervalID);

        $operationIntervalID = 334;
        $operationInterval = 30;
        $operationIntervalID = OX_OperationInterval::nextOperationIntervalID($operationIntervalID, $operationInterval);
        $this->assertEquals(335, $operationIntervalID);
        $operationIntervalID = OX_OperationInterval::nextOperationIntervalID($operationIntervalID, $operationInterval);
        $this->assertEquals(0, $operationIntervalID);
        $operationIntervalID = OX_OperationInterval::nextOperationIntervalID($operationIntervalID, $operationInterval);
        $this->assertEquals(1, $operationIntervalID);

        $operationIntervalID = 334;
        $operationInterval = 30;
        $intervals = 3;
        $operationIntervalID = OX_OperationInterval::nextOperationIntervalID($operationIntervalID, $operationInterval, $intervals);
        $this->assertEquals(1, $operationIntervalID);
    }

    /**
     * A method to test the checkDatesInSameHour() method.
     */
    public function testCheckDatesInSameHour(): void
    {
        $start = new Date('2004-09-11 19:00:00');
        $end = new Date('2004-09-11 19:00:00');
        $return = OX_OperationInterval::checkDatesInSameHour($start, $end);
        $this->assertTrue((bool) $return);
        $start = new Date('2004-09-11 19:59:59');
        $end = new Date('2004-09-11 19:59:59');
        $return = OX_OperationInterval::checkDatesInSameHour($start, $end);
        $this->assertTrue((bool) $return);
        $start = new Date('2004-09-11 19:00:00');
        $end = new Date('2004-09-11 19:00:01');
        $return = OX_OperationInterval::checkDatesInSameHour($start, $end);
        $this->assertTrue((bool) $return);
        $start = new Date('2004-09-11 19:00:00');
        $end = new Date('2004-09-11 19:59:59');
        $return = OX_OperationInterval::checkDatesInSameHour($start, $end);
        $this->assertTrue((bool) $return);
        $start = new Date('2004-09-11 19:59:59');
        $end = new Date('2004-09-11 20:00:00');
        $return = OX_OperationInterval::checkDatesInSameHour($start, $end);
        $this->assertFalse((bool) $return);
        $start = new Date('2004-09-11 18:00:00');
        $end = new Date('2004-09-12 18:00:00');
        $return = OX_OperationInterval::checkDatesInSameHour($start, $end);
        $this->assertFalse((bool) $return);
        $start = new Date('2004-08-11 18:00:00');
        $end = new Date('2004-09-11 18:00:00');
        $return = OX_OperationInterval::checkDatesInSameHour($start, $end);
        $this->assertFalse((bool) $return);
        $start = new Date('2003-09-11 18:00:00');
        $end = new Date('2004-09-11 18:00:00');
        $return = OX_OperationInterval::checkDatesInSameHour($start, $end);
        $this->assertFalse((bool) $return);
    }

    /**
     * A method to test the checkIntervalDates() method.
     */
    public function testCheckIntervalDates(): void
    {
        $conf = &$GLOBALS['_MAX']['CONF'];
        // Set the operation interval
        $conf['maintenance']['operationInterval'] = 30;
        // Test less than one operation interval
        $start = new Date('2004-09-26 00:00:00');
        $end = new Date('2004-09-26 00:15:00');
        $this->assertFalse((bool) OX_OperationInterval::checkIntervalDates($start, $end));
        // Test more than one operation inteterval
        $start = new Date('2004-09-26 00:00:00');
        $end = new Date('2004-09-26 00:45:00');
        $this->assertFalse((bool) OX_OperationInterval::checkIntervalDates($start, $end));
        // Test exactly one operation interval
        $start = new Date('2004-09-26 00:00:00');
        $end = new Date('2004-09-26 00:29:59');
        $this->assertTrue((bool) OX_OperationInterval::checkIntervalDates($start, $end));
        // Set the operation interval
        $conf['maintenance']['operationInterval'] = 60;
        // Test less than one operation interval/hour
        $start = new Date('2004-09-26 00:00:00');
        $end = new Date('2004-09-26 00:30:00');
        $this->assertFalse((bool) OX_OperationInterval::checkIntervalDates($start, $end));
        // Test more than one operation inteterval/hour
        $start = new Date('2004-09-26 00:00:00');
        $end = new Date('2004-09-26 01:15:00');
        $this->assertFalse((bool) OX_OperationInterval::checkIntervalDates($start, $end));
        // Test exactly one operation interval/hour
        $start = new Date('2004-09-26 00:00:00');
        $end = new Date('2004-09-26 00:59:59');
        $this->assertTrue((bool) OX_OperationInterval::checkIntervalDates($start, $end));
        // Set the operation interval
        $conf['maintenance']['operationInterval'] = 120;
        // Test less than one hour
        $start = new Date('2004-09-26 00:00:00');
        $end = new Date('2004-09-26 00:15:00');
        $this->assertFalse((bool) OX_OperationInterval::checkIntervalDates($start, $end));
        // Test more than one hour
        $start = new Date('2004-09-26 00:00:00');
        $end = new Date('2004-09-26 04:00:00');
        $this->assertFalse((bool) OX_OperationInterval::checkIntervalDates($start, $end));
        // Test exactly one hour
        $start = new Date('2004-09-26 00:00:00');
        $end = new Date('2004-09-26 00:59:59');
        $this->assertTrue((bool) OX_OperationInterval::checkIntervalDates($start, $end));
    }

    /**
     * A method to test the getOperationInterval() method.
     */
    public function testGetOperationInterval(): void
    {
        $this->assertEquals(
            OX_OperationInterval::getOperationInterval(),
            $GLOBALS['_MAX']['CONF']['maintenance']['operationInterval'],
        );
    }

    /**
     * A method to test the getIntervalsRemaining() method.
     */
    public function testGetIntervalsRemaining(): void
    {
        $GLOBALS['_MAX']['CONF']['maintenance']['operationInterval'] = 60;

        foreach ([
            ['2006-02-08 07:00:00', '2006-02-08 06:59:59', 0],
            ['2006-02-08 07:00:00', '2006-02-08 07:00:00', 0],
            ['2006-02-08 07:00:00', '2006-02-08 07:59:59', 1],
            ['2006-02-08 07:00:00', '2006-02-08 08:00:00', 1],
            ['2006-02-08 07:00:00', '2006-02-08 23:59:59', 17],
            // End of the day in time zones with a half hour offset
            ['2006-02-08 18:00:00', '2006-02-08 18:29:59', 1],
            ['2006-02-08 17:00:00', '2006-02-08 18:29:59', 2],
        ] as [$start, $end, $expected]) {
            $this->assertSame($expected, OX_OperationInterval::getIntervalsRemaining(new Date($start), new Date($end)));
        }

        TestEnv::restoreConfig();
    }
}
