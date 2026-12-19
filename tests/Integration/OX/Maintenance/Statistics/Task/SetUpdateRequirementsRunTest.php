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

namespace RV\Tests\Integration\OX\Maintenance\Statistics\Task;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use OX_Maintenance_Statistics_Task_SetUpdateRequirements;
use OA_DB;
use OA_ServiceLocator;
use OA_DB_Table_Core;
use OX_Maintenance_Statistics;
use Date;
use ReflectionMethod;
use TestEnv;

require_once MAX_PATH . '/lib/OA/ServiceLocator.php';
require_once LIB_PATH . '/Maintenance/Statistics.php';
require_once LIB_PATH . '/Maintenance/Statistics/Task/SetUpdateRequirements.php';
require_once LIB_PATH . '/OperationInterval.php';
/**
 * A class for testing the OX_Maintenance_Statistics_Task_SetUpdateRequirements class.
 *
 * Note that the _getMaintenanceStatisticsLastRunInfo() and _getEarliestLoggedDeliveryData()
 * methods are tested in the integration test suite, on account of the plugin and database
 * connectivity requirements.
 *
 * @package    OpenXMaintenance
 * @subpackage TestSuite
 */
#[Group('mtsdb')]
class SetUpdateRequirementsRunTest extends TestCase
{
    /**
     * Test the creation of the class.
     */
    public function testCreate(): void
    {
        $oSetUpdateRequirements = new OX_Maintenance_Statistics_Task_SetUpdateRequirements();
        $this->assertTrue(is_a($oSetUpdateRequirements, 'OX_Maintenance_Statistics_Task_SetUpdateRequirements'));
    }

    /**
     * A method to test the run() method.
     */
    public function testRun(): void
    {
        // Create a reference to the OpenX configuration so that settings
        // can be changed while the tests are running
        $aConf = &$GLOBALS['_MAX']['CONF'];

        // Create the database connection and service locator objects
        $oDbh = OA_DB::singleton();
        $oServiceLocator = OA_ServiceLocator::instance();

        // Create the "log_maintenance_statistics" table required for the tests
        $oTables = OA_DB_Table_Core::singleton();
        $oTables->createTable('log_maintenance_statistics');

        // Create the "controller" OX_Maintenance_Statistics class, and
        // register in the service locator
        $oMaintenanceStatistics = new OX_Maintenance_Statistics();
        $oServiceLocator->register('Maintenance_Statistics_Controller', $oMaintenanceStatistics);

        // Prepare an array of times that the MSE should be run at, to
        // test the effects of different times and data sets
        $aMSERunTimes = [
            0 => new Date('2008-08-12 13:00:01'),
            1 => new Date('2008-08-12 13:30:01'),
            2 => new Date('2008-08-12 14:00:01'),
        ];


        // Create an array of valid operation interval values for runnung tests
        $aOperationIntervals = [30, 60];

        /*-------------------------------------------------------------*/
        /* NO DATA TESTS                                               */
        /*                                                             */
        /* Run tests where with operation intervals of 30 and 60 mins, */
        /* where there is no data in the database, and test that the   */
        /* result is that the MSE will not be run.                     */
        /*-------------------------------------------------------------*/

        foreach ($aMSERunTimes as $key => $oRunDate) {
            // Register the "current" date/time that the MSE is running at
            $oServiceLocator->register('now', $oRunDate);

            foreach ($aOperationIntervals as $operationInterval) {
                // Set the correct operation interval
                $aConf['maintenance']['operationInterval'] = $operationInterval;

                // Prepare the partially mocked instance of the
                // OX_Maintenance_Statistics_Task_SetUpdateRequirements class with
                // the expectations and return values required for the test run

                $oSetUpdateRequirements = $this->createPartialMock(OX_Maintenance_Statistics_Task_SetUpdateRequirements::class, [
                    '_getMaintenanceStatisticsLastRunInfo',
                    '_getEarliestLoggedDeliveryData',
                ]);

                $this->expectCalls($oSetUpdateRequirements, '_getMaintenanceStatisticsLastRunInfo', [[[OX_DAL_MAINTENANCE_STATISTICS_UPDATE_OI, $oRunDate], null], [[OX_DAL_MAINTENANCE_STATISTICS_UPDATE_HOUR, $oRunDate], null]]);
                $this->expectCalls($oSetUpdateRequirements, '_getEarliestLoggedDeliveryData', [[[OX_DAL_MAINTENANCE_STATISTICS_UPDATE_OI], null], [[OX_DAL_MAINTENANCE_STATISTICS_UPDATE_HOUR], null]]);

                // Create the OX_Maintenance_Statistics_Task_SetUpdateRequirements
                // object and run the task
                (new ReflectionMethod(OX_Maintenance_Statistics_Task_SetUpdateRequirements::class, '__construct'))->invoke($oSetUpdateRequirements);
                $oSetUpdateRequirements->run();

                // Test the results of the task run
                $this->assertFalse((bool) $oSetUpdateRequirements->oController->updateIntermediate);
                $this->assertFalse((bool) $oSetUpdateRequirements->oController->updateFinal);
            }
        }

        /*-------------------------------------------------------------*/
        /* ONLY LOGGED DELIVERY DATA TESTS                             */
        /*                                                             */
        /* Run tests where with operation intervals of 30 and 60 mins, */
        /* where there is only delivery data in the database (i.e. no  */
        /* previous MSE run) and test that the result is that the MSE  */
        /* will be run from the appropriate date/time.                 */
        /*-------------------------------------------------------------*/

        // Set the value that will be returned for the last MSE run
        // update value, based on the earliest logged data, in terms of
        // the operation interval
        $oEarliestLoggedDataDateOI = new Date('2008-08-12 13:29:59');

        // Set the value that will be returned for the last MSE run
        // update value, based on the earliest logged data, in terms of
        // the hour
        $oEarliestLoggedDataDateHour = new Date('2008-08-12 12:59:59');

        foreach ($aMSERunTimes as $key => $oRunDate) {
            // Register the "current" date/time that the MSE is running at
            $oServiceLocator->register('now', $oRunDate);

            foreach ($aOperationIntervals as $operationInterval) {
                // Set the correct operation interval
                $aConf['maintenance']['operationInterval'] = $operationInterval;

                // Prepare the partially mocked instance of the
                // OX_Maintenance_Statistics_Task_SetUpdateRequirements class with
                // the expectations and return values required for the test run

                $oSetUpdateRequirements = $this->createPartialMock(OX_Maintenance_Statistics_Task_SetUpdateRequirements::class, [
                    '_getMaintenanceStatisticsLastRunInfo',
                    '_getEarliestLoggedDeliveryData',
                ]);

                $this->expectCalls($oSetUpdateRequirements, '_getMaintenanceStatisticsLastRunInfo', [[[OX_DAL_MAINTENANCE_STATISTICS_UPDATE_OI, $oRunDate], null], [[OX_DAL_MAINTENANCE_STATISTICS_UPDATE_HOUR, $oRunDate], null]]);
                $this->expectCalls($oSetUpdateRequirements, '_getEarliestLoggedDeliveryData', [[[OX_DAL_MAINTENANCE_STATISTICS_UPDATE_OI], $oEarliestLoggedDataDateOI], [[OX_DAL_MAINTENANCE_STATISTICS_UPDATE_HOUR], $oEarliestLoggedDataDateHour]]);

                // Create the OX_Maintenance_Statistics_Task_SetUpdateRequirements
                // object and run the task
                (new ReflectionMethod(OX_Maintenance_Statistics_Task_SetUpdateRequirements::class, '__construct'))->invoke($oSetUpdateRequirements);
                $oSetUpdateRequirements->run();

                // Test the results of the task run
                if ($key == 0) {
                    // There is no data logged before "now"; therefore, no udpates will be run
                    $this->assertFalse((bool) $oSetUpdateRequirements->oController->updateIntermediate);
                    $this->assertFalse((bool) $oSetUpdateRequirements->oController->updateFinal);
                } elseif ($key == 1) {
                    // There is logged data before "now", but a complete operation interval
                    // will only have been passed at this stage IF the operation interval is
                    // 30 minutes; in that case, the MSE will update the intermedaite tables;
                    // otherwise, no updates will be run
                    if ($operationInterval == 30) {
                        $this->assertTrue((bool) $oSetUpdateRequirements->oController->updateIntermediate);
                        $this->assertFalse((bool) $oSetUpdateRequirements->oController->updateFinal);
                    } else {
                        $this->assertFalse((bool) $oSetUpdateRequirements->oController->updateIntermediate);
                        $this->assertFalse((bool) $oSetUpdateRequirements->oController->updateFinal);
                    }
                } elseif ($key == 2) {
                    // There is logged data before "now", and a complete operation interval
                    // will have been passed at this stage, and the update boundary is on the
                    // hour, so the MSE will update the intermedaite and final tables
                    $this->assertTrue((bool) $oSetUpdateRequirements->oController->updateIntermediate);
                    $this->assertTrue((bool) $oSetUpdateRequirements->oController->updateFinal);
                }
            }
        }

        /*-------------------------------------------------------------*/
        /* REAL PAST MSE OI RUN ONLY TESTS                             */
        /*                                                             */
        /* Run tests where with operation intervals of 30 and 60 mins, */
        /* where there the MSE has run previously on the basis of the  */
        /* operation interval, but not for the hour, and test that the */
        /* result is that the MSE will be run from the appropriate     */
        /* date/time.                                                  */
        /*-------------------------------------------------------------*/

        // Set the value that will be returned for the last MSE run
        // update value, based on the the operation interval
        $oLastMSERunOI = new Date('2008-08-12 13:29:59');

        // Set the value that will be returned for the last MSE run
        // update value, based on the earliest logged data, in terms of
        // the hour
        $oEarliestLoggedDataDateHour = new Date('2008-08-12 12:59:59');

        foreach ($aMSERunTimes as $key => $oRunDate) {
            // Register the "current" date/time that the MSE is running at
            $oServiceLocator->register('now', $oRunDate);

            foreach ($aOperationIntervals as $operationInterval) {
                // Set the correct operation interval
                $aConf['maintenance']['operationInterval'] = $operationInterval;

                // Prepare the partially mocked instance of the
                // OX_Maintenance_Statistics_Task_SetUpdateRequirements class with
                // the expectations and return values required for the test run

                $oSetUpdateRequirements = $this->createPartialMock(OX_Maintenance_Statistics_Task_SetUpdateRequirements::class, [
                    '_getMaintenanceStatisticsLastRunInfo',
                    '_getEarliestLoggedDeliveryData',
                ]);

                $this->expectCalls($oSetUpdateRequirements, '_getMaintenanceStatisticsLastRunInfo', [[[OX_DAL_MAINTENANCE_STATISTICS_UPDATE_OI, $oRunDate], $oLastMSERunOI], [[OX_DAL_MAINTENANCE_STATISTICS_UPDATE_HOUR, $oRunDate], null]]);
                $this->expectCalls($oSetUpdateRequirements, '_getEarliestLoggedDeliveryData', [[[OX_DAL_MAINTENANCE_STATISTICS_UPDATE_HOUR], $oEarliestLoggedDataDateHour]]);

                // Create the OX_Maintenance_Statistics_Task_SetUpdateRequirements
                // object and run the task
                (new ReflectionMethod(OX_Maintenance_Statistics_Task_SetUpdateRequirements::class, '__construct'))->invoke($oSetUpdateRequirements);
                $oSetUpdateRequirements->run();

                // Test the results of the task run
                if ($key == 0) {
                    // There is no data logged before "now"; therefore, no udpates will be run
                    $this->assertFalse((bool) $oSetUpdateRequirements->oController->updateIntermediate);
                    $this->assertFalse((bool) $oSetUpdateRequirements->oController->updateFinal);
                } elseif ($key == 1) {
                    // There is logged data before "now", but a complete operation interval
                    // will only have been passed at this stage IF the operation interval is
                    // 30 minutes; in that case, the MSE will update the intermedaite tables;
                    // otherwise, no updates will be run
                    if ($operationInterval == 30) {
                        $this->assertTrue((bool) $oSetUpdateRequirements->oController->updateIntermediate);
                        $this->assertFalse((bool) $oSetUpdateRequirements->oController->updateFinal);
                    } else {
                        $this->assertFalse((bool) $oSetUpdateRequirements->oController->updateIntermediate);
                        $this->assertFalse((bool) $oSetUpdateRequirements->oController->updateFinal);
                    }
                } elseif ($key == 2) {
                    // There is logged data before "now", and a complete operation interval
                    // will have been passed at this stage, and the update boundary is on the
                    // hour, so the MSE will update the intermedaite and final tables
                    $this->assertTrue((bool) $oSetUpdateRequirements->oController->updateIntermediate);
                    $this->assertTrue((bool) $oSetUpdateRequirements->oController->updateFinal);
                }
            }
        }

        /*-------------------------------------------------------------*/
        /* REAL PAST MSE RUN TESTS                                     */
        /*                                                             */
        /* Run tests where with operation intervals of 30 and 60 mins, */
        /* where there the MSE has run previously, and test that the   */
        /* result is that the MSE will be run from the appropriate     */
        /* date/time.                                                  */
        /*-------------------------------------------------------------*/

        // Set the value that will be returned for the last MSE run
        // update value, based on the the operation interval
        $oLastMSERunOI = new Date('2008-08-12 13:29:59');

        // Set the value that will be returned for the last MSE run
        // update value, based on the the hour
        $oLastMSERunHour = new Date('2008-08-12 12:59:59');

        foreach ($aMSERunTimes as $key => $oRunDate) {
            // Register the "current" date/time that the MSE is running at
            $oServiceLocator->register('now', $oRunDate);

            foreach ($aOperationIntervals as $operationInterval) {
                // Set the correct operation interval
                $aConf['maintenance']['operationInterval'] = $operationInterval;

                // Prepare the partially mocked instance of the
                // OX_Maintenance_Statistics_Task_SetUpdateRequirements class with
                // the expectations and return values required for the test run

                $oSetUpdateRequirements = $this->createPartialMock(OX_Maintenance_Statistics_Task_SetUpdateRequirements::class, [
                    '_getMaintenanceStatisticsLastRunInfo',
                    '_getEarliestLoggedDeliveryData',
                ]);

                $this->expectCalls($oSetUpdateRequirements, '_getMaintenanceStatisticsLastRunInfo', [[[OX_DAL_MAINTENANCE_STATISTICS_UPDATE_OI, $oRunDate], $oLastMSERunOI], [[OX_DAL_MAINTENANCE_STATISTICS_UPDATE_HOUR, $oRunDate], $oLastMSERunHour]]);
                $oSetUpdateRequirements->expects($this->never())->method('_getEarliestLoggedDeliveryData');

                // Create the OX_Maintenance_Statistics_Task_SetUpdateRequirements
                // object and run the task
                (new ReflectionMethod(OX_Maintenance_Statistics_Task_SetUpdateRequirements::class, '__construct'))->invoke($oSetUpdateRequirements);
                $oSetUpdateRequirements->run();

                // Test the results of the task run
                if ($key == 0) {
                    // There is no data logged before "now"; therefore, no udpates will be run
                    $this->assertFalse((bool) $oSetUpdateRequirements->oController->updateIntermediate);
                    $this->assertFalse((bool) $oSetUpdateRequirements->oController->updateFinal);
                } elseif ($key == 1) {
                    // There is logged data before "now", but a complete operation interval
                    // will only have been passed at this stage IF the operation interval is
                    // 30 minutes; in that case, the MSE will update the intermedaite tables;
                    // otherwise, no updates will be run
                    if ($operationInterval == 30) {
                        $this->assertTrue((bool) $oSetUpdateRequirements->oController->updateIntermediate);
                        $this->assertFalse((bool) $oSetUpdateRequirements->oController->updateFinal);
                    } else {
                        $this->assertFalse((bool) $oSetUpdateRequirements->oController->updateIntermediate);
                        $this->assertFalse((bool) $oSetUpdateRequirements->oController->updateFinal);
                    }
                } elseif ($key == 2) {
                    // There is logged data before "now", and a complete operation interval
                    // will have been passed at this stage, and the update boundary is on the
                    // hour, so the MSE will update the intermedaite and final tables
                    $this->assertTrue((bool) $oSetUpdateRequirements->oController->updateIntermediate);
                    $this->assertTrue((bool) $oSetUpdateRequirements->oController->updateFinal);
                }
            }
        }

        // Reset the testing environment
        TestEnv::restoreEnv();
    }
}
