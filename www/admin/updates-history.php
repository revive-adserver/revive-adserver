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
require_once MAX_PATH . '/lib/OA/Upgrade/Upgrade.php';
require_once MAX_PATH . '/www/admin/config.php';
require_once MAX_PATH . '/www/admin/lib-maintenance.inc.php';

$oUpgrader = new OA_Upgrade();



// Security check
OA_Permission::enforceAccount(OA_ACCOUNT_ADMIN);

$oUpgrader->initDatabaseConnection();

if (array_key_exists('btn_clean_audit', $_POST)) {
    OA_Permission::checkSessionToken();

    $upgrade_id = $_POST['upgrade_action_id'];
    $oUpgrader->oAuditor->cleanAuditArtifacts($upgrade_id);
}

$aRows = [];
foreach ($oUpgrader->oAuditor->queryAuditAllDescending() ?: [] as $v) {
    $backupsExist = ($v['backups'] || !empty($v['logfile']) || !empty($v['confbackup']))
        && !in_array($v['logfile'], ['cleaned by user', 'file not found'], true)
        && !in_array($v['confbackup'], ['cleaned by user', 'file not found'], true);

    $aTables = [];
    if ($v['backups']) {
        foreach ($oUpgrader->oAuditor->queryAuditBackupTablesByUpgradeId($v['upgrade_action_id']) ?: [] as $aTable) {
            $aTables[] = [
                'origin' => $aTable['tablename'],
                'backup' => $aTable['tablename_backup'],
                'size' => round($aTable['backup_size'] * 10, 2) . ' kb',
                'rows' => $aTable['backup_rows'],
            ];
        }
    }

    $aRows[] = [
        'id' => $v['upgrade_action_id'],
        'name' => $v['upgrade_name'],
        'from' => $v['version_from'],
        'to' => $v['version_to'],
        'status' => $v['upgrade_name'] == 'version stamp' ? $strUpdatedDbVersionStamp : ($aProductStatus[$v['description']] ?? $v['description']),
        'failed' => str_contains(strtoupper((string) $v['description']), 'FAIL'),
        'date' => $v['updated'],
        'artifacts' => $backupsExist ? $v['backups'] + !empty($v['logfile']) + !empty($v['confbackup']) : 0,
        'backups' => $v['backups'],
        'logfile' => $v['logfile'],
        'confbackup' => $v['confbackup'],
        'tables' => $aTables,
        'deletable' => $backupsExist,
    ];
}

$aNotices = [];
foreach ($oUpgrader->getErrors() as $err) {
    $aNotices[] = ['type' => 'error', 'text' => $err];
}
foreach ($oUpgrader->getMessages() as $msg) {
    $aNotices[] = ['type' => 'info', 'text' => $msg];
}

phpAds_MaintenanceHeader('history', 'updates');

(new \RV\Admin\Template('maintenance/updates-history.html.twig'))
    ->assign([
        'messages' => $aNotices,
        'rows' => $aRows,
        'token' => phpAds_SessionGetToken(),
    ])
    ->display();

\RV\Admin\UI\Layout::showFooter();
