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
require_once MAX_PATH . '/lib/OA/Admin/Option.php';
require_once MAX_PATH . '/lib/OA/Admin/Settings.php';

require_once MAX_PATH . '/lib/OX/Admin/Redirect.php';
require_once MAX_PATH . '/lib/max/Plugin/Translation.php';
require_once MAX_PATH . '/www/admin/config.php';

// Security check
OA_Permission::enforceAccount(OA_ACCOUNT_ADMIN);

// Create a new option object for displaying the setting's page's HTML form
$oOptions = new OA_Admin_Option('settings');
$prefSection = 'update';

// Prepare an array for storing error messages
$aErrormessage = [];

// If the settings page is a submission, deal with the form data
$oSettings = new OA_Admin_Settings();
if ($oSettings->isFormSubmitted()) {
    // Prepare an array of the HTML elements to process, and the
    // location to save the values in the settings configuration
    // file
    $aElements = [];
    // Synchronisation Settings
    $aElements += [
        'sync_checkForUpdates' => [
            'sync' => 'checkForUpdates',
            'bool' => true,
        ],
        'sync_shareStack' => [
            'sync' => 'shareStack',
            'bool' => true,
        ],
        'sync_minimumStability' => [
            'sync' => 'minimumStability',
        ],
    ];
    // Save the settings!
    if (in_array($_POST['sync_minimumStability'] ?? null, ['stable', 'dev'], true)) {
        $result = $oSettings->processSettingsFromForm($aElements);
    } else {
        $aErrormessage[0][] = $strInvalidReleaseStability;
        $result = null;
    }
    if ($result) {
        // Queue confirmation message
        $setPref = $oOptions->getSettingsPreferences($prefSection);
        $title = $setPref[$prefSection]['name'];
        $translation = new OX_Translation();
        $translated_message = $translation->translate(
            $GLOBALS['strXSettingsHaveBeenUpdated'],
            [htmlspecialchars($title)],
        );
        OA_Admin_UI::queueMessage($translated_message, 'local', 'confirm', 0);

        // The settings configuration file was written correctly,
        // go to the "next" settings page from here
        OX_Admin_Redirect::redirect(basename($_SERVER['SCRIPT_NAME']));
    }
    // Could not write the settings configuration file, store this
    // error message and continue
    if ($aErrormessage === []) {
        $aErrormessage[0][] = $strUnableToWriteConfig;
    }
}

// Set the correct section of the settings pages and display the drop-down menu
$setPref = $oOptions->getSettingsPreferences($prefSection);
$title = $setPref[$prefSection]['name'];

// Display the settings page's header and sections
$oHeaderModel = new OA_Admin_UI_Model_PageHeaderModel($title);
\RV\Admin\UI\Layout::showHeader('account-settings-index', $oHeaderModel);

// Prepare an array of HTML elements to display for the form, and
// output using the $oOption object
$aSettings = [
    [
        'text' => $strCheckForUpdates,
        'items' => [
            [
                'type' => 'checkbox',
                'name' => 'sync_checkForUpdates',
                'text' => $strAdminCheckUpdates,
            ],
        ],
    ],
    [
        'text' => $strWhenCheckingForUpdates,
        'items' => [
            [
                'type' => 'select',
                'name' => 'sync_minimumStability',
                'text' => $strMinimumReleaseStability,
                'items' => [
                    'stable' => $strStableReleases,
                    'dev' => $strDevelopmentReleases,
                ],
                'value' => 'stable',
            ],
            [
                'type' => 'break',
            ],
            [
                'type' => 'checkbox',
                'name' => 'sync_shareStack',
                'text' => $strAdminShareStack,
                'depends' => 'sync_checkForUpdates==1',
            ],
        ],
    ],
];
$oOptions->show($aSettings, $aErrormessage);

// Display the page footer
\RV\Admin\UI\Layout::showFooter();
