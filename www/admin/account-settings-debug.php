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

require_once MAX_PATH . '/lib/max/Plugin/Translation.php';
require_once MAX_PATH . '/www/admin/config.php';


// Security check
OA_Permission::enforceAccount(OA_ACCOUNT_ADMIN);

// Create a new option object for displaying the setting's page's HTML form
$oOptions = new OA_Admin_Option('settings');
$prefSection = "debug";

// Prepare an array for storing error messages
$aErrormessage = [];

// If the settings page is a submission, deal with the form data
$oSettings = new OA_Admin_Settings();
if ($oSettings->isFormSubmitted()) {
    // Prepare an array of the HTML elements to process, and the
    // location to save the values in the settings configuration
    // file
    $aElements = [];
    // Security settings
    $aElements += [
        'security_passwordMinLength' => ['security' => 'passwordMinLength'],
        'security_badLoginLogPath' => ['security' => 'badLoginLogPath'],
        'security_loginUserMaxFailures' => ['security' => 'loginUserMaxFailures'],
        'security_loginUserWindow' => ['security' => 'loginUserWindow'],
        'security_loginUserBlockTime' => ['security' => 'loginUserBlockTime'],
        'security_loginIpMaxFailures' => ['security' => 'loginIpMaxFailures'],
        'security_loginIpWindow' => ['security' => 'loginIpWindow'],
        'security_loginIpBlockTime' => ['security' => 'loginIpBlockTime'],
        'security_loginKnownIpDays' => ['security' => 'loginKnownIpDays'],
        'security_trustedProxies' => ['security' => 'trustedProxies'],
        'security_allowLinkingExistingUsers' => [
            'security' => 'allowLinkingExistingUsers',
            'bool' => true,
        ],
    ];
    // Audit Trail
    $aElements += [
        'audit_enabled' => [
            'audit' => 'enabled',
            'bool' => true,
        ],
        'audit_enabledForZoneLinking' => [
            'audit' => 'enabledForZoneLinking',
            'bool' => true,
        ],
    ];
    // Debug Logging Settings
    $aElements += [
        'debug_production' => [
            'debug' => 'production',
            'bool' => true,
        ],
        'log_enabled' => [
            'log' => 'enabled',
            'bool' => true,
        ],
        'log_methodNames' => [
            'log' => 'methodNames',
            'bool' => true,
        ],
        'log_lineNumbers' => [
            'log' => 'lineNumbers',
            'bool' => true,
        ],
        'log_type' => ['log' => 'type'],
        'log_name' => ['log' => 'name'],
        'log_priority' => ['log' => 'priority'],
        'log_ident' => ['log' => 'ident'],
        'log_paramsUsername' => ['log' => 'paramsUsername'],
        'log_paramsPassword' => ['log' => 'paramsPassword'],
    ];
    // Check the login limits: an invalid value would silently be replaced by the default one
    $aInvalid = [];
    $aSubmitted = $_POST + $_GET; // processSettingsFromForm() uses both
    foreach (array_keys(\RV\Auth\LoginRateLimiter::SETTINGS) as $setting) {
        $value = $aSubmitted["security_{$setting}"] ?? null;
        if (null !== $value && !\RV\Auth\LoginRateLimiter::isValidSetting($setting, $value)) {
            $aInvalid[] = $GLOBALS['strSecurityL' . substr($setting, 1)];
        }
    }
    foreach (\RV\Auth\ClientIpResolver::parseProxies((string) ($aSubmitted['security_trustedProxies'] ?? '')) as $proxy) {
        if (!\RV\Auth\ClientIpResolver::isValidProxy($proxy)) {
            $aInvalid[] = $proxy;
        }
    }
    foreach ($aInvalid as $invalid) {
        $aErrormessage[0][] = sprintf($GLOBALS['strSecurityInvalidSetting'], htmlspecialchars($invalid));
    }
    // Save the settings!
    $result = $aInvalid === [] && $oSettings->processSettingsFromForm($aElements);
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
        OX_Admin_Redirect::redirect(basename($_SERVER['SCRIPT_NAME']));
    }
    // Could not write the settings configuration file, store this
    // error message and continue
    if ($aInvalid === []) {
        $aErrormessage[0][] = $strUnableToWriteConfig;
    }
}

// Set the correct section of the settings pages and display the drop-down menu
$setPref = $oOptions->getSettingsPreferences($prefSection);
$title = $setPref[$prefSection]['name'];

// Display the settings page's header and sections
$oHeaderModel = new OA_Admin_UI_Model_PageHeaderModel($title);
\RV\Admin\UI\Layout::showHeader('account-settings-index', $oHeaderModel);

// Set the correct value of Debug Priority Level
$GLOBALS['_MAX']['CONF']['log']['priority'] = $oOptions->pearLogPriorityToConstrantName($GLOBALS['_MAX']['CONF']['log']['priority']);


// Prepare an array of HTML elements to display for the form, and
// output using the $oOption object
$aSettings = [
    [
        'text' => $strSecuritySettings,
        'items' => [
            [
                'type' => 'text',
                'name' => 'security_passwordMinLength',
                'text' => $strSecurityPasswordMinLength,
            ],
            [
                'type' => 'break',
            ],
            [
                'type' => 'text',
                'name' => 'security_badLoginLogPath',
                'text' => $strSecurityBadLoginPath,
                'size' => 35,
            ],
            [
                'type' => 'break',
            ],
            [
                'type' => 'text',
                'name' => 'security_loginUserMaxFailures',
                'text' => $strSecurityLoginUserMaxFailures,
                'check' => 'wholeNumber',
                'size' => 10,
            ],
            [
                'type' => 'break',
            ],
            [
                'type' => 'text',
                'name' => 'security_loginUserWindow',
                'text' => $strSecurityLoginUserWindow,
                'check' => 'wholeNumber',
                'size' => 10,
            ],
            [
                'type' => 'break',
            ],
            [
                'type' => 'text',
                'name' => 'security_loginUserBlockTime',
                'text' => $strSecurityLoginUserBlockTime,
                'check' => 'wholeNumber',
                'size' => 10,
            ],
            [
                'type' => 'break',
            ],
            [
                'type' => 'text',
                'name' => 'security_loginIpMaxFailures',
                'text' => $strSecurityLoginIpMaxFailures,
                'check' => 'wholeNumber',
                'size' => 10,
            ],
            [
                'type' => 'break',
            ],
            [
                'type' => 'text',
                'name' => 'security_loginIpWindow',
                'text' => $strSecurityLoginIpWindow,
                'check' => 'wholeNumber',
                'size' => 10,
            ],
            [
                'type' => 'break',
            ],
            [
                'type' => 'text',
                'name' => 'security_loginIpBlockTime',
                'text' => $strSecurityLoginIpBlockTime,
                'check' => 'wholeNumber',
                'size' => 10,
            ],
            [
                'type' => 'break',
            ],
            [
                'type' => 'text',
                'name' => 'security_loginKnownIpDays',
                'text' => $strSecurityLoginKnownIpDays,
                'check' => 'wholeNumber',
                'size' => 10,
            ],
            [
                'type' => 'break',
            ],
            [
                'type' => 'text',
                'name' => 'security_trustedProxies',
                'text' => $strSecurityTrustedProxies,
                'size' => 35,
            ],
            [
                'type' => 'break',
            ],
            [
                'type' => 'checkbox',
                'name' => 'security_allowLinkingExistingUsers',
                'text' => $strSecurityAllowLinkingExistingUsers,
            ],
        ],
    ],
    [
        'text' => $strAuditTrailSettings,
        'items' => [
            [
                'type' => 'checkbox',
                'name' => 'audit_enabled',
                'text' => $strEnableAudit,
            ],
            [
                'type' => 'checkbox',
                'name' => 'audit_enabledForZoneLinking',
                'text' => $strEnableAuditForZoneLinking,
            ],
        ],
    ],
    [
        'text' => $strDebug,
        'items' => [
            [
                'type' => 'checkbox',
                'name' => 'debug_production',
                'text' => $strProductionSystem,
            ],
            [
                'type' => 'break',
            ],
            [
                'type' => 'checkbox',
                'name' => 'log_enabled',
                'text' => $strEnableDebug,
            ],
            [
                'type' => 'break',
            ],
            [
                'type' => 'checkbox',
                'name' => 'log_methodNames',
                'text' => $strDebugMethodNames,
                'depends' => 'log_enabled==1',
            ],
            [
                'type' => 'break',
            ],
            [
                'type' => 'checkbox',
                'name' => 'log_lineNumbers',
                'text' => $strDebugLineNumbers,
                'depends' => 'log_enabled==1',
            ],
            [
                'type' => 'break',
            ],
            [
                'type' => 'select',
                'name' => 'log_type',
                'text' => $strDebugType,
                'items' => [
                    'file' => $strDebugTypeFile,
                    /* These have to be hidden utill we fix Developer Trac Ticket #789
                    'mcal'   => $strDebugTypeMcal,
                    'sql'    => $strDebugTypeSql,
                    'syslog' => $strDebugTypeSyslog
                    */
                ],
                'depends' => 'log_enabled==1',
            ],
            [
                'type' => 'break',
            ],
            [
                'type' => 'text',
                'name' => 'log_name',
                'text' => $strDebugName,
                'req' => true,
                'depends' => 'log_enabled==1',
            ],
            [
                'type' => 'break',
            ],
            [
                'type' => 'select',
                'name' => 'log_priority',
                'text' => $strDebugPriority,
                'items' => [
                    'PEAR_LOG_DEBUG' => $strPEAR_LOG_DEBUG,
                    'PEAR_LOG_INFO' => $strPEAR_LOG_INFO,
                    'PEAR_LOG_NOTICE' => $strPEAR_LOG_NOTICE,
                    'PEAR_LOG_WARNING' => $strPEAR_LOG_WARNING,
                    'PEAR_LOG_ERR' => $strPEAR_LOG_ERR,
                    'PEAR_LOG_CRIT' => $strPEAR_LOG_CRIT,
                    'PEAR_LOG_ALERT' => $strPEAR_LOG_ALERT,
                    'PEAR_LOG_EMERG' => $strPEAR_LOG_EMERG,
                ],
                'depends' => 'log_enabled==1',
            ],
            [
                'type' => 'break',
            ],
            [
                'type' => 'text',
                'name' => 'log_ident',
                'text' => $strDebugIdent,
                'req' => true,
                'depends' => 'log_enabled==1',
            ],
        ],
    ],
];
$oOptions->show($aSettings, $aErrormessage);

// Display the page footer
\RV\Admin\UI\Layout::showFooter();
