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
require_once MAX_PATH . '/lib/max/language/Loader.php';
require_once MAX_PATH . '/lib/OA/Dal.php';
require_once MAX_PATH . '/lib/OA/Dal/ApplicationVariables.php';
require_once MAX_PATH . '/www/admin/config.php';

Language_Loader::load('settings');

// Security check
OA_Permission::enforceAccount(OA_ACCOUNT_ADMIN);

$platformHash = OA_Dal_ApplicationVariables::generatePlatformHash();
if (OA_Dal_ApplicationVariables::set('platform_hash', $platformHash)) {
    $aNotice = ['type' => 'success', 'html' => htmlspecialchars($GLOBALS['strNewPlatformHash'] . ' ' . $platformHash)];
    $oSync = RV_getContainer()->get(\RV\Sync::class);
    RV::disableErrorHandling();
    $oSync->checkForUpdates();
    RV::enableErrorHandling();
} else {
    OA::debug('Error inserting Platform Hash into database', PEAR_LOG_ERR);
    $aNotice = ['type' => 'error', 'html' => htmlspecialchars($GLOBALS['strPlatformHashInsertingError'])];
}

\RV\Admin\UI\Layout::showHeader('account-settings-index', new OA_Admin_UI_Model_PageHeaderModel($GLOBALS['strPlatformHashRegenerate']));

(new \RV\Admin\Template('maintenance/page.html.twig'))
    ->assign('notice', $aNotice)
    ->display();

\RV\Admin\UI\Layout::showFooter();
