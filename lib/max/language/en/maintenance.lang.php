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

// Main strings
$GLOBALS['strChooseSection'] = "Choose section";
$GLOBALS['strAppendCodes'] = "Append codes";

// Maintenance
$GLOBALS['strScheduledMaintenanceHasntRun'] = "<b>Scheduled maintenance hasn't run in the past hour. This may mean that you have not set it up correctly.</b>";

$GLOBALS['strAutoMantenaceEnabledAndHasntRun'] = "	Automatic maintenance is enabled, but it has not been triggered. Automatic maintenance is triggered only when {$PRODUCT_NAME} delivers banners.
    For the best performance, you should set up <a href='{$PRODUCT_DOCSURL}/admin/maintenance' target='_blank'>scheduled maintenance</a>.";

$GLOBALS['strAutoMantenaceDisabledAndHasntRun'] = "	Automatic maintenance is currently disabled, so when {$PRODUCT_NAME} delivers banners, automatic maintenance will not be triggered.
	For the best performance, you should set up <a href='{$PRODUCT_DOCSURL}/admin/maintenance' target='_blank'>scheduled maintenance</a>.
    However, if you are not going to set up <a href='{$PRODUCT_DOCSURL}/admin/maintenance' target='_blank'>scheduled maintenance</a>,
    then you <i>must</i> <a href='account-settings-maintenance.php'>enable automatic maintenance</a> to ensure that {$PRODUCT_NAME} works correctly.";

$GLOBALS['strAutoMantenaceEnabledAndRunning'] = "	Automatic maintenance is enabled and will be triggered, as required, when {$PRODUCT_NAME} delivers banners.
	However, for the best performance, you should set up <a href='{$PRODUCT_DOCSURL}/admin/maintenance' target='_blank'>scheduled maintenance</a>.";

$GLOBALS['strAutoMantenaceDisabledAndRunning'] = "	However, automatic maintenance has recently been disabled. To ensure that {$PRODUCT_NAME} works correctly, you should
	either set up <a href='{$PRODUCT_DOCSURL}/admin/maintenance' target='_blank'>scheduled maintenance</a> or
	<a href='account-settings-maintenance.php'>re-enable automatic maintenance</a>.
	<br><br>
	For the best performance, you should set up <a href='{$PRODUCT_DOCSURL}/admin/maintenance' target='_blank'>scheduled maintenance</a>.";

$GLOBALS['strScheduledMantenaceRunning'] = "<b>Scheduled maintenance is running correctly.</b>";

$GLOBALS['strAutomaticMaintenanceHasRun'] = "<b>Automatic maintenance is running correctly.</b>";

$GLOBALS['strAutoMantenaceEnabled'] = "However, automatic maintenance is still enabled. For the best performance, you should <a href='account-settings-maintenance.php'>disable automatic maintenance</a>.";

// Priority
$GLOBALS['strRecalculatePriority'] = "Recalculate priority";

// Banner cache
$GLOBALS['strCheckBannerCache'] = "Check banner cache";
$GLOBALS['strBannerCacheErrorsFound'] = "The database banner cache check has found some errors. These banners will not work until you manually fix them.";
$GLOBALS['strBannerCacheOK'] = "There were no errors detected. Your database banner cache is up to date";
$GLOBALS['strBannerCacheDifferencesFound'] = "The database banner cache check has found that your cache is not up to date and requires rebuilding. Click here to automatically  update your cache.";
$GLOBALS['strBannerCacheRebuildButton'] = "Rebuild";
$GLOBALS['strRebuildDeliveryCache'] = "Rebuild database banner cache";
$GLOBALS['strDeliveryCacheExplanation'] = "The delivery cache keeps the banners, zones and settings the delivery engine needs, so that it doesn't query the database for each request. It is updated when you make changes; clear it if delivery doesn't reflect them.";
$GLOBALS['strDeliveryCacheStoredWith'] = "The delivery cache is stored with: %s";
$GLOBALS['strDeliveryCacheNoStore'] = "No delivery cache store is enabled: the delivery engine queries the database for each request.";
$GLOBALS['strClearDeliveryCache'] = "Clear delivery cache";
$GLOBALS['strDeliveryCacheCleared'] = "The delivery cache has been cleared.";
$GLOBALS['strDeliveryCacheClearFailed'] = "The delivery cache could not be cleared.";
$GLOBALS['strBannerCacheExplaination'] = "    The database banner cache is used to speed up delivery of banners during delivery<br />
    This cache needs to be updated when:
    <ul>
        <li>You upgrade your version of {$PRODUCT_NAME}</li>
        <li>You move your {$PRODUCT_NAME} installation to a different server</li>
    </ul>";

// Cache
$GLOBALS['strCache'] = "Delivery cache";
$GLOBALS['strDeliveryCacheSharedMem'] = "	Shared memory is currently being used for storing the delivery cache.";
$GLOBALS['strDeliveryCacheDatabase'] = "	The database is currently being used for storing the delivery cache.";
$GLOBALS['strDeliveryCacheFiles'] = "	The delivery cache is currently being stored into multiple files on your server.";

// Storage
$GLOBALS['strStorage'] = "Storage";
$GLOBALS['strMoveToDirectory'] = "Move images stored inside the database to a directory";
$GLOBALS['strStorageExplaination'] = "	The images used by local banners are stored inside the database or stored in a directory. If you store the images inside
	a directory the load on the database will be reduced and this will lead to an increase in speed.";

// Security
$GLOBALS['strSecurity'] = "Security";
$GLOBALS['strSecurityExplanation'] = "Some directories in the {$PRODUCT_NAME} package are not supposed to be served by 
    your webserver directly, for security reasons. Leaving such files and directories accessible might disclose unwanted
    information and pose a security threat. A quick security check has been run and you will find the results below.";
$GLOBALS['strSecurityChecking'] = "Checking whether your browser can fetch the protected files…";
$GLOBALS['strSecurityOK'] = "Your browser was not able to fetch the protected files, that's great news!";
$GLOBALS['strSecurityKO'] = "Your browser was able to fetch some files that should not be accessible. For example:";
$GLOBALS['strSecurityReadMore'] = "Click here to find more information on how to secure your installation.";

// Encoding
$GLOBALS['strEncoding'] = "Encoding";
$GLOBALS['strEncodingCheckExplanation'] = "The encoding used to connect to the database is set in the configuration file, as <code>clientCharset</code> in the <code>[databaseCharset]</code> section. It has to be the one your data was stored with, otherwise accented letters and other special characters are not displayed properly.";
$GLOBALS['strEncodingDataOK'] = "Your data is displayed properly with the current configuration.";
$GLOBALS['strEncodingDataWrong'] = "Your data is not displayed properly. It looks like it was stored using <code>%s</code>: that is what <code>clientCharset</code> should be set to.";
$GLOBALS['strEncodingDataMixed'] = "Some of your data is not displayed properly, and there is no encoding that would fix all of it. It was probably stored using different encodings.";
$GLOBALS['strEncodingMatch'] = "There is no text to check yet, but the configuration matches the encoding of the tables.";
$GLOBALS['strEncodingMismatch'] = "There is no text to check yet, but the configuration does not match the encoding of the tables.";
$GLOBALS['strEncodingTables'] = "Tables";
$GLOBALS['strEncodingConnection'] = "Current connection";
$GLOBALS['strEncodingNotSet'] = "Not set";
$GLOBALS['strEncodingSamples'] = "Some of your names containing special characters";
$GLOBALS['strEncodingNoSamples'] = "There are no names containing special characters.";

// Product Updates
$GLOBALS['strSearchingUpdates'] = "Looking for updates. Please wait...";
$GLOBALS['strAvailableUpdates'] = "Available updates";
$GLOBALS['strAlternativeUpdateOptions'] = "Alternatively, if upgrading to a newer major or minor release is not feasible, consider this option:";
$GLOBALS['strDownloadZip'] = "Download (.zip)";
$GLOBALS['strDownloadGZip'] = "Download (.tar.gz)";

$GLOBALS['strUpdateAlert'] = "A new version of {$PRODUCT_NAME} is available.                 \\n\\nDo you want to get more information \\nabout this update?";
$GLOBALS['strUpdateAlertSecurity'] = "A new version of {$PRODUCT_NAME} is available.                 \\n\\nIt is highly recommended to upgrade \\nas soon as possible, because this \\nversion contains one or more security fixes.";

$GLOBALS['strUpdateServerDown'] = "Due to an unknown reason it isn't possible to retrieve <br>information about possible updates. Please try again later.";

$GLOBALS['strNoNewVersionAvailable'] = "	Your version of {$PRODUCT_NAME} is up-to-date. There are currently no updates available.";

$GLOBALS['strServerCommunicationError'] = "    <b>Communication with the update server timed out, so {$PRODUCT_NAME} is not
    able to check if a newer version is available at this stage. Please try again later.</b>";

$GLOBALS['strCheckForUpdatesDisabled'] = "    <b>Check for updates is disabled. Please enable via the
    <a href='account-settings-update.php'>update settings</a> screen.</b>";

$GLOBALS['strNewVersionAvailable'] = "	<b>A new version of {$PRODUCT_NAME} is available.</b><br /> It is recommended to install this update,
	because it may fix some currently existing problems and will add new features. For more information
	about upgrading please read the documentation which is included in the files below.</b>";

$GLOBALS['strSecurityUpdate'] = "	<b>It is highly recommended to install this update as soon as possible, because it contains a number
	of security fixes.</b> The version of {$PRODUCT_NAME} which you are currently using might
	be vulnerable to certain attacks and is probably not secure. For more information
	about upgrading please read the documentation which is included in the files below.</b>";

$GLOBALS['strNotAbleToCheck'] = "	<b>Because the XML extention isn't available on your server, {$PRODUCT_NAME} is not
    able to check if a newer version is available.</b>";

$GLOBALS['strForUpdatesLookOnWebsite'] = "	If you want to know if there is a newer version available, please take a look at our website.";

$GLOBALS['strClickToVisitWebsite'] = "Click here to visit our website";
$GLOBALS['strCurrentlyUsing'] = "You are currently using";
$GLOBALS['strRunningOn'] = "running on";
$GLOBALS['strAndPlain'] = "and";

//  Deliver Limitations
$GLOBALS['strDeliveryLimitations'] = "Delivery Rules";
$GLOBALS['strAllBannerChannelCompiled'] = "All banner/delivery rule set compiled delivery rule values have been recompiled";
$GLOBALS['strBannerChannelResult'] = "Here are the results of the banner/delivery rule set compiled delivery rule validation";
$GLOBALS['strChannelCompiledLimitationsValid'] = "All compiled delivery rules for delivery rule sets are valid";
$GLOBALS['strBannerCompiledLimitationsValid'] = "All compiled delivery rules for banners are valid";
$GLOBALS['strErrorsFound'] = "Errors found";
$GLOBALS['strRepairCompiledLimitations'] = "Some inconsistencies were found above, you can repair these using the button below, this will recompile the compiled limitation for every banner/delivery rule set in the system<br />";
$GLOBALS['strRecompile'] = "Recompile";
$GLOBALS['strDeliveryEngineDisagreeNotice'] = "Under some circumstances the delivery engine can disagree with the stored delivery rules for banners and delivery rule sets, use the folowing link to validate the delivery rules in the database";
$GLOBALS['strCheckACLs'] = "Check delivery rules";

//  Append codes
$GLOBALS['strAppendCodesDesc'] = "Under some circumstances the delivery engine can disagree with the stored append codes for trackers, use the folowing link to validate the append codes in the database";
$GLOBALS['strCheckAppendCodes'] = "Check Append codes";
$GLOBALS['strAppendCodesRecompiled'] = "All compiled append codes values have been recompiled";
$GLOBALS['strAppendCodesResult'] = "Here are the results of the compiled append codes validation";
$GLOBALS['strAppendCodesValid'] = "All tracker compiled appendcodes are valid";
$GLOBALS['strRepairAppenedCodes'] = "Some inconsistencies were found above, you can repair these using the button below, this will recompile the append codes for every tracker in the system";

$GLOBALS['strPlugins'] = "Plugins";
$GLOBALS['strPluginsPrecis'] = "Diagnose and repair problems with {$PRODUCT_NAME} plugins";
$GLOBALS['strRebuildComponentHooks'] = "Rebuild Component Hooks Cache";
$GLOBALS['strRebuildPreferencesList'] = "Rebuild Preferences List";
$GLOBALS['strRebuildDeliveryHooks'] = "Rebuild Delivery Hooks Cache";
$GLOBALS['strPluginReport'] = "Plugin Report";
$GLOBALS['strExportAllPlugins'] = "Export All Plugins";
$GLOBALS['strPluginReportWritten'] = "A detailed report has been written to var/plugins-report.log";
$GLOBALS['strPluginVersion'] = "Version";
$GLOBALS['strPluginErrors'] = "Errors";
$GLOBALS['strPluginFile'] = "File";
$GLOBALS['strPluginEnabled'] = "Enabled";
$GLOBALS['strPluginDisabled'] = "Disabled";
$GLOBALS['strNoPluginsInstalled'] = "No plugins installed.";
$GLOBALS['strNoPluginsExported'] = "No plugins exported.";
$GLOBALS['strPluginsDone'] = "Done.";

// Plugins pages
$GLOBALS['strPluginGroup'] = "Group";
$GLOBALS['strPluginAuthor'] = "Author";
$GLOBALS['strPluginCreationDate'] = "Creation date";
$GLOBALS['strPluginLicense'] = "License";
$GLOBALS['strPluginWebsite'] = "Website";
$GLOBALS['strPluginExtends'] = "Extends";
$GLOBALS['strPluginGroupSettings'] = "Settings";
$GLOBALS['strPluginCompatibleWith'] = "Compatible with";
$GLOBALS['strPluginSchema'] = "Database schema";
$GLOBALS['strPluginExtension'] = "Extension";
$GLOBALS['strPluginComponent'] = "Component";
$GLOBALS['strPluginComponents'] = "Components";
$GLOBALS['strPluginNotInstalled'] = "Not installed";
$GLOBALS['strPluginEnable'] = "Enable";
$GLOBALS['strPluginDisable'] = "Disable";
$GLOBALS['strPluginUninstall'] = "Uninstall";
$GLOBALS['strPluginUninstallTitle'] = "Uninstall %s";
$GLOBALS['strPluginUninstallConfirm'] = "Uninstalling removes the plugin's code, settings and database tables. This cannot be undone.";
$GLOBALS['strPluginInstallNew'] = "Install a new plugin";
$GLOBALS['strPluginInstallHelp'] = "Upload the plugin package, a .zip file.";
$GLOBALS['strPluginImport'] = "Import (code only)";
$GLOBALS['strPluginUpgradeTitle'] = "Upgrade this plugin";
$GLOBALS['strPluginUpgradeHelp'] = "Upload a newer package of the same plugin, a .zip file.";
$GLOBALS['strPluginTools'] = "Tools";
$GLOBALS['strPluginDiagnose'] = "Diagnose";
$GLOBALS['strPluginExportCode'] = "Export code";
$GLOBALS['strPluginBackupTables'] = "Back up tables";
$GLOBALS['strPluginReadme'] = "Read me";
$GLOBALS['strPluginBackToList'] = "Back to the plugins";
$GLOBALS['strPluginBackTo'] = "Back to %s";
$GLOBALS['strNoPluginGroups'] = "No component groups.";
$GLOBALS['strPluginNoProblems'] = "No problems detected.";
$GLOBALS['strPluginExported'] = "Plugin exported to %s";

$GLOBALS['strMenus'] = "Menus";
$GLOBALS['strMenusPrecis'] = "Rebuild the menu cache";
$GLOBALS['strRebuildMenuCache'] = "Rebuild Menu Cache";
$GLOBALS['strMenusCachedOk'] = "Menu cache has been rebuilt";

// Users
$GLOBALS['strUserPasswords'] = "User passwords";
$GLOBALS['strUserPasswordsExplaination'] = "Starting with version 5.4, {$PRODUCT_NAME} stores passwords in a safer format.
Use this tool to check if any users still have passwords stored in the old format, and to send selected users an email enabling them to enter a new password.
The tool can also be used to remind new users that they should set their first password.";
$GLOBALS['strCheckUserPasswords'] = "Check user passwords";
$GLOBALS['strUserPasswordsEverythingOK'] = "No user requires a password reset, everything is OK.";
$GLOBALS['strUserPasswordsEmailsSent'] = "The emails for the users you have selected have been sent.";

// Login blocks
$GLOBALS['strLoginBlocks'] = "Blocked logins";
$GLOBALS['strLoginBlocksExplanation'] = "Users and IP addresses temporarily blocked because of too many failed logins. The limits can be changed in the Security Settings.
Unblocking also resets the count of the failed logins.";
$GLOBALS['strLoginBlocksUsers'] = "Blocked users";
$GLOBALS['strLoginBlocksIps'] = "Blocked IP addresses";
$GLOBALS['strLoginBlocksNone'] = "None";
$GLOBALS['strLoginBlocksIp'] = "IP address";
$GLOBALS['strLoginBlocksUnknownUser'] = "(username that doesn't exist)";
$GLOBALS['strLoginBlocksFrom'] = "Blocked since";
$GLOBALS['strLoginBlocksTo'] = "Until";
$GLOBALS['strLoginBlocksRejected'] = "Refused attempts";
$GLOBALS['strLoginBlocksRelease'] = "Unblock";
$GLOBALS['strLoginBlocksReleased'] = "The block has been removed.";
$GLOBALS['strLoginBlocksNotFound'] = "The block had already ended.";
$GLOBALS['strLoginBlocksMore'] = "Only %1\$s out of %2\$s are listed.";
$GLOBALS['strLoginBlocksError'] = "The blocks can't be read from the database, so the failed logins are probably not limited either. See the debug log for details.";
