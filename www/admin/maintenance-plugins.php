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

// Security check
OA_Permission::enforceAccount(OA_ACCOUNT_ADMIN);

phpAds_registerGlobal('action', 'returnurl');

$aNotice = null;
$aReport = null;
$aExport = null;
if (!empty($action)) {
    OA_Permission::checkSessionToken();
    switch ($action) {
        case 'rep':
            // generates brief display and detailed log
            // with debug info on plugin installations and status
            require_once(LIB_PATH . '/Extension/ExtensionCommon.php');
            $oExtensionManager = new OX_Extension_Common();
            $aPlugins = $oExtensionManager->getPluginsDiagnostics();
            $aReport = ['plugins' => $aPlugins['simple'], 'errors' => $aPlugins['errors']];
            if ($fp = fopen(MAX_PATH . '/var/plugins-report.log', 'w')) {
                fwrite($fp, "********** Display array var_dump **********\n");
                fwrite($fp, print_r($aPlugins['simple'], true));
                fwrite($fp, "\n********** Errors array var_dump: **********\n");
                fwrite($fp, print_r($aPlugins['errors'], true));
                fwrite($fp, "\n********** getPluginsDiagnostics() var_dump: **********\n");
                fwrite($fp, print_r($aPlugins['detail'], true));
                fclose($fp);
            }
            break;
        case 'pref':
            // this rebuilds the cached array that holds the text and links
            // for the account-preferences drop-down list
            require_once(LIB_PATH . '/Extension/ExtensionCommon.php');
            $oExtensionManager = new OX_Extension_Common();
            $oExtensionManager->cachePreferenceOptions();
            $aNotice = ['type' => 'success', 'html' => htmlspecialchars($strRebuildPreferencesList . ': ' . $strPluginsDone)];
            break;
        case 'hook':
            // this rebuilds the cached array that holds the component hook registration array
            require_once(LIB_PATH . '/Extension/ExtensionCommon.php');
            $oExtensionManager = new OX_Extension_Common();
            $oExtensionManager->cacheComponentHooks();
            $aNotice = ['type' => 'success', 'html' => htmlspecialchars($strRebuildComponentHooks . ': ' . $strPluginsDone)];
            break;
        case 'reg':
            // currently rewrites delivery hooks to conf
            require_once(LIB_PATH . '/Extension/ExtensionDelivery.php');
            $oExtensionManager = new OX_Extension_Delivery();
            $oExtensionManager->runTasksOnDemand();
            $aNotice = ['type' => 'success', 'html' => htmlspecialchars($strRebuildDeliveryHooks . ': ' . $strPluginsDone)];
            break;
        case 'exp':
            require_once LIB_PATH . '/Plugin/PluginExport.php';
            $oExporter = new OX_PluginExport();
            $aPlugins = [];
            $aErrors = [];
            foreach ($GLOBALS['_MAX']['CONF']['plugins'] as $name => $enabled) {
                $aPlugins[$name]['file'] = '';
                $aPlugins[$name]['error'] = false;
                if ($file = $oExporter->exportPlugin($name)) {
                    $aPlugins[$name]['file'] = $file;
                } else {
                    $aPlugins[$name]['error'] = true;
                    $aErrors = array_merge($aErrors, (array) $oExporter->aErrors);
                }
            }
            $aExport = ['plugins' => $aPlugins, 'errors' => $aErrors];
            break;
        default:
    }
}

$token = '&token=' . urlencode(phpAds_SessionGetToken());

phpAds_MaintenanceHeader('plugins');

(new \RV\Admin\Template('maintenance/plugins.html.twig'))
    ->assign([
        'notice' => $aNotice,
        'intro' => [$strPluginsPrecis],
        'actions' => [
            ['url' => 'maintenance-plugins.php?action=hook' . $token, 'label' => $strRebuildComponentHooks],
            ['url' => 'maintenance-plugins.php?action=pref' . $token, 'label' => $strRebuildPreferencesList],
            ['url' => 'maintenance-plugins.php?action=reg' . $token, 'label' => $strRebuildDeliveryHooks],
            ['url' => 'maintenance-plugins.php?action=rep' . $token, 'label' => $strPluginReport],
            ['url' => 'maintenance-plugins.php?action=exp' . $token, 'label' => $strExportAllPlugins],
        ],
        'report' => $aReport,
        'export' => $aExport,
    ])
    ->display();

\RV\Admin\UI\Layout::showFooter();
