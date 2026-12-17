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
require_once MAX_PATH . '/www/admin/lib-maintenance.inc.php';
require_once MAX_PATH . '/lib/OA/Maintenance/Status.php';


// Security check
OA_Permission::enforceAccount(OA_ACCOUNT_ADMIN);

phpAds_MaintenanceHeader('maintenance');

$oMaintStatus = new OA_Maintenance_Status();

if (!$oMaintStatus->isScheduledMaintenanceRunning) {
    // Scheduled maintenance WAS NOT run in the last hour
    if (!$oMaintStatus->isAutoMaintenanceRunning) {
        // Automatic maintenance WAS NOT run in the last hour
        $aIntro = [
            $strScheduledMaintenanceHasntRun,
            $oMaintStatus->isAutoMaintenanceEnabled ? $strAutoMantenaceEnabledAndHasntRun : $strAutoMantenaceDisabledAndHasntRun,
        ];
    } else {
        // Automatic maintenance WAS run in the last hour
        $aIntro = [
            $strAutomaticMaintenanceHasRun,
            $oMaintStatus->isAutoMaintenanceEnabled ? $strAutoMantenaceEnabledAndRunning : $strAutoMantenaceDisabledAndRunning,
        ];
    }
} else {
    // Scheduled maintenance WAS run in the last hour
    $aIntro = [$strScheduledMantenaceRunning];
    if ($oMaintStatus->isAutoMaintenanceEnabled) {
        $aIntro[] = $strAutoMantenaceEnabled;
    }
}

(new \RV\Admin\Template('maintenance/page.html.twig'))
    ->assign('intro', $aIntro)
    ->display();

\RV\Admin\UI\Layout::showFooter();
