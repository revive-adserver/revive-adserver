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

namespace RV\Tests\Integration\OA\Maintenance;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use OA_ServiceLocator;
use Date;
use OA_Maintenance_Status;
use OA_Dal_ApplicationVariables;

require_once MAX_PATH . '/lib/OA/Maintenance/Status.php';
/**
 * A class for performing a unit test of the Maintenance Status functions
 *
 * @package    OpenXMaintenance
 * @subpackage TestSuite
 */
#[Group('mtc')]
class StatusTest extends TestCase
{
    protected function setUp(): void
    {
        $oServiceLocator = OA_ServiceLocator::instance();
        $oNow = new Date('2008-04-01 12:30:00');
        $oServiceLocator->register('now', $oNow);

        parent::setUp();
    }

    /**
     * A method to get a new instance of OA_Maintenance_Status
     *
     * @return OA_Maintenance_Status
     */
    public function &getInstance()
    {
        $oMaintStatus = new OA_Maintenance_Status();
        return $oMaintStatus;
    }

    /**
     * A method to get the "now" date class, eventually subtracting
     * some time
     *
     * @param int $subtractSeconds
     * @return Date
     */
    public function &getDate($subtractSeconds = 0)
    {
        $oServiceLocator = OA_ServiceLocator::instance();
        $oNow = new Date($oServiceLocator->get('now'));
        if ($subtractSeconds) {
            $oNow->subtractSeconds($subtractSeconds);
        }
        return $oNow;
    }

    /**
     * A helper method to set applicationvariables
     *
     * @param Date $oScheduledDate
     * @param Date $oDate
     */
    public function setVariables($oScheduledDate, $oDate)
    {
        if (isset($oScheduledDate)) {
            OA_Dal_ApplicationVariables::set('maintenance_cron_timestamp', $oScheduledDate->getDate(DATE_FORMAT_UNIXTIME));
        } else {
            OA_Dal_ApplicationVariables::delete('maintenance_cron_timestamp');
        }
        if (isset($oDate)) {
            OA_Dal_ApplicationVariables::set('maintenance_timestamp', $oDate->getDate(DATE_FORMAT_UNIXTIME));
        } else {
            OA_Dal_ApplicationVariables::delete('maintenance_timestamp');
        }
    }

    /**
     * A helper method to assert "Running" properties
     *
     * @param bool $isScheduledMaintenanceRunning
     * @param bool $isAutoMaintenanceRunning
     */
    public function check($isScheduledMaintenanceRunning, $isAutoMaintenanceRunning)
    {
        $aBt = debug_backtrace();

        $oMaintStatus = $this->getInstance();
        $this->assertEquals(
            $oMaintStatus->isScheduledMaintenanceRunning,
            (bool) $isScheduledMaintenanceRunning,
            ($isScheduledMaintenanceRunning ? 'True' : 'False') . " was expected for scheduled mainteanance on line {$aBt[0]['line']}",
        );
        $this->assertEquals(
            $oMaintStatus->isAutoMaintenanceRunning,
            (bool) $isAutoMaintenanceRunning,
            ($isAutoMaintenanceRunning ? 'True' : 'False') . " was expected for automatic mainteanance on line {$aBt[0]['line']}",
        );
    }

    public function testAutoEnabled(): void
    {
        $GLOBALS['_MAX']['CONF']['maintenance']['autoMaintenance'] = false;
        $oMaintStatus = $this->getInstance();
        $this->assertFalse((bool) $oMaintStatus->isAutoMaintenanceEnabled);

        $GLOBALS['_MAX']['CONF']['maintenance']['autoMaintenance'] = true;
        $oMaintStatus = $this->getInstance();
        $this->assertTrue((bool) $oMaintStatus->isAutoMaintenanceEnabled);
    }

    public function testConstructor(): void
    {
        $this->setVariables(null, null);
        $this->check(false, false);

        // Check 1 day ago
        $this->setVariables(null, $this->getDate(86400));
        $this->check(false, false);
        $this->setVariables($this->getDate(86400), null);
        $this->check(false, false);
        $this->setVariables($this->getDate(86400), $this->getDate(86400));
        $this->check(false, false);

        // Check 1 hour ago
        $this->setVariables(null, $this->getDate(3600));
        $this->check(false, false);
        $this->setVariables($this->getDate(3600), null);
        $this->check(false, false);
        $this->setVariables($this->getDate(3600), $this->getDate(3600));
        $this->check(false, false);

        // Check 31  mins ago
        $this->setVariables(null, $this->getDate(1860));
        $this->check(false, false);
        $this->setVariables($this->getDate(1860), null);
        $this->check(false, false);
        $this->setVariables($this->getDate(1860), $this->getDate(1860));
        $this->check(false, false);

        // Check 30 mins ago
        $this->setVariables(null, $this->getDate(1800));
        $this->check(false, true);
        $this->setVariables($this->getDate(1800), null);
        $this->check(true, false);
        $this->setVariables($this->getDate(1800), $this->getDate(1800));
        $this->check(true, false);

        // Check 29  mins ago
        $this->setVariables(null, $this->getDate(1740));
        $this->check(false, true);
        $this->setVariables($this->getDate(1740), null);
        $this->check(true, false);
        $this->setVariables($this->getDate(1740), $this->getDate(1740));
        $this->check(true, false);

        // Check now
        $this->setVariables(null, $this->getDate());
        $this->check(false, true);
        $this->setVariables($this->getDate(), null);
        $this->check(true, false);
        $this->setVariables($this->getDate(), $this->getDate());
        $this->check(true, false);

        // Check future
        $this->setVariables(null, $this->getDate(-1));
        $this->check(false, true);
        $this->setVariables($this->getDate(-1), null);
        $this->check(true, false);
        $this->setVariables($this->getDate(-1), $this->getDate(1));
        $this->check(true, false);
    }
}
