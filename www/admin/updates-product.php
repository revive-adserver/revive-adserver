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
require_once MAX_PATH . '/lib/OA/Dal.php';
require_once MAX_PATH . '/www/admin/config.php';
require_once MAX_PATH . '/www/admin/lib-maintenance.inc.php';

// Security check
OA_Permission::enforceAccount(OA_ACCOUNT_ADMIN);

// Look for updates, then show them (the page shows it is busy meanwhile)
if (isset($_GET['check'])) {
    $oSync = RV_getContainer()->get(\RV\Sync::class);
    phpAds_SessionDataRegister('maint_update', $oSync->checkForUpdates());
    phpAds_SessionDataStore();
    OX_Admin_Redirect::redirect('updates-product.php');
}

$oTpl = new \RV\Admin\Template('maintenance/updates-product.html.twig');

if (!isset($session['maint_update'])) {
    $oTpl->assign('searching', 'updates-product.php?check=1');
} else {
    // Determine environment
    $doApplicationVariable = OA_Dal::factoryDO('application_variable');
    $doApplicationVariable->name = 'oa_version';
    $doApplicationVariable->find();
    $doApplicationVariable->fetch();

    $connectionId = DBC::getCurrentConnection()->getConnectionId();
    $aVersion = $connectionId->getServerVersion();

    $current = $strCurrentlyUsing . ' ' . PRODUCT_NAME . ' v' . VERSION . ' ';
    if ($doApplicationVariable->value != VERSION) {
        $current .= '(warning: database is stamped as v' . $doApplicationVariable->value . ') ';
    }
    $current .= $strRunningOn . ' ' . str_replace('/', ' ', preg_replace("/ .*$/D", '', (string) ($_SERVER['SERVER_SOFTWARE'] ?? ''))) . ', ';
    $current .= 'PHP ' . phpversion() . ' ' . $strAndPlain . ' ' . phpAds_dbmsname;
    $current .= ' ' . $aVersion['major'] . '.' . $aVersion['minor'] . '.' . $aVersion['patch'] . '-' . $aVersion['extra'] . '.';

    $maint_update = $session['maint_update'];
    unset($session['maint_update']);
    phpAds_SessionDataStore();

    $aUpdates = [];
    if ($maint_update[0] > 0 && $maint_update[0] != 800) {
        $aNotice = ['type' => 'error', 'html' => htmlspecialchars("{$strErrorOccurred}: {$maint_update[1]} (code: {$maint_update[0]})") . '<br>' . $strUpdateServerDown];
    } elseif ($maint_update[0] == 800) {
        $aNotice = ['type' => 'success', 'html' => $strNoNewVersionAvailable];
    } elseif ($maint_update[0] == -1) {
        $aNotice = ['type' => 'error', 'html' => $strServerCommunicationError];
    } elseif ($maint_update[0] == -2) {
        $aNotice = ['type' => 'warning', 'html' => $strCheckForUpdatesDisabled];
    } elseif (is_array($maint_update[1])) {
        $aUpdates = \RV\Sync::normalizeUpdates($maint_update[1]);
        $securityUpdates = array_filter($aUpdates, static fn ($update) => $update['security_fix'] == 1);
        if ($securityUpdates !== []) {
            $aUpdates = array_values($securityUpdates);
            $aNotice = ['type' => 'error', 'html' => $strSecurityUpdate];
        } else {
            $aNotice = ['type' => 'info', 'html' => $strNewVersionAvailable];
        }
    } else {
        $aNotice = ['type' => 'error', 'html' => htmlspecialchars($strErrorOccurred) . '<br>' . $strUpdateServerDown];
    }

    $oTpl->assign([
        'intro' => [htmlspecialchars($current)],
        'notice' => $aNotice,
        'updates' => $aUpdates,
    ]);
}

phpAds_MaintenanceHeader('product', 'updates');
$oTpl->display();

\RV\Admin\UI\Layout::showFooter();
