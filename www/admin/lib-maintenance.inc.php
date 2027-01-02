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

// Required files
require_once MAX_PATH . '/lib/max/language/Loader.php';

// Load the required language files
Language_Loader::load('maintenance');

/**
 * The sections of the maintenance (or product updates) pages, for the
 * administrator: a map of section to title. Each is the page
 * {$mainSection}-{$section}.php.
 *
 * @param string $mainSection "maintenance" or "updates"
 * @return array<string, string>
 */
function phpAds_MaintenanceSections($mainSection = 'maintenance')
{
    $conf = $GLOBALS['_MAX']['CONF'];

    if (!OA_Permission::isAccount(OA_ACCOUNT_ADMIN)) {
        return [];
    }

    if ($mainSection == 'updates') {
        return [
            'product' => $GLOBALS['strCheckForUpdates'],
            'history' => $GLOBALS['strViewPastUpdates'],
        ];
    }

    $aSections = [
        'maintenance' => $GLOBALS['strMaintenance'],
        'banners' => $GLOBALS['strBanners'],
        'priority' => $GLOBALS['strPriority'],
        'cache' => $GLOBALS['strCache'],
    ];

    $login = 'ftp://' . $conf['store']['ftpUsername'] . ':' . $conf['store']['ftpPassword'] . '@' .
             $conf['store']['ftpHost'] . '/' . $conf['store']['ftpPath'];
    if ($conf['allowedBanners']['web'] == true && (($conf['store']['mode'] == 0 &&
        $conf['store']['webDir'] != '') || ($conf['store']['mode'] == 1 &&
        $login != '')) && $conf['webpath']['images'] != '') {
        $aSections['storage'] = $GLOBALS['strStorage'];
    }

    if ($conf['delivery']['acls']) {
        $aSections['acls'] = $GLOBALS['strDeliveryLimitations'];
    }

    $aSections['appendcodes'] = $GLOBALS['strAppendCodes'];
    $aSections['encoding'] = $GLOBALS['strEncoding'];
    $aSections['menus'] = $GLOBALS['strMenus'];
    $aSections['plugins'] = $GLOBALS['strPlugins'];
    $aSections['security'] = $GLOBALS['strSecurity'];
    $aSections['login-blocks'] = $GLOBALS['strLoginBlocks'];
    $aSections['user-passwords'] = $GLOBALS['strUserPasswords'];

    return $aSections;
}

/**
 * The sections of the maintenance (or product updates) pages as sub-pages of
 * the left menu, for the Twig layout: to call before
 * RV\Admin\UI\Layout::showHeader().
 *
 * @param string $subSection The current section
 * @param string $mainSection "maintenance" or "updates"
 */
function phpAds_MaintenanceSubMenu($subSection, $mainSection = 'maintenance')
{
    foreach (phpAds_MaintenanceSections($mainSection) as $section => $title) {
        addLeftMenuSubItem($section, $title, "{$mainSection}-{$section}.php");
    }
    setCurrentLeftMenuSubItem($subSection);
}

/**
 * The header of a maintenance (or product updates) page in the Twig layout:
 * the sections in the left menu and the current one as the title.
 *
 * @param string $subSection The current section
 * @param string $mainSection "maintenance" or "updates"
 */
function phpAds_MaintenanceHeader($subSection, $mainSection = 'maintenance')
{
    phpAds_MaintenanceSubMenu($subSection, $mainSection);

    $aSections = phpAds_MaintenanceSections($mainSection);
    $oHeaderModel = isset($aSections[$subSection]) ? new OA_Admin_UI_Model_PageHeaderModel($aSections[$subSection]) : null;

    \RV\Admin\UI\Layout::showHeader($mainSection . '-index', $oHeaderModel);
}
