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
require_once MAX_PATH . '/lib/OA/Dll/Audit.php';
require_once MAX_PATH . '/lib/OA/Cache.php';
require_once LIB_PATH . '/Admin/Redirect.php';

OA_Permission::enforceAccount(OA_ACCOUNT_ADMIN, OA_ACCOUNT_MANAGER);

// Without the dashboard, go to the inventory
if (!$GLOBALS['_MAX']['CONF']['ui']['dashboardEnabled']) {
    $isAdmin = OA_Permission::isAccount(OA_ACCOUNT_ADMIN);
    OA_Admin_Menu::_clearCache($isAdmin ? OA_ACCOUNT_ADMIN : OA_ACCOUNT_MANAGER);
    OX_Admin_Redirect::redirect($isAdmin ? 'agency-index.php' : 'advertiser-index.php');
}

$auditEnabled = !empty($GLOBALS['_MAX']['CONF']['audit']['enabled']);

\RV\Admin\UI\Layout::showHeader('dashboard', new OA_Admin_UI_Model_PageHeaderModel($GLOBALS['strHome']));

(new \RV\Admin\Template('dashboard.html.twig'))
    ->assign([
        'today' => RV_Admin_DateTimeFormat::formatLocalDate(date('Y-m-d')),
        'stats' => \RV\Admin\Dashboard::statistics(),
        'audit_enabled' => $auditEnabled,
        'campaigns' => $auditEnabled ? \RV\Admin\Dashboard::campaignActivity() : [],
        'has_campaigns' => \RV\Admin\Dashboard::hasCampaigns(),
        'changes' => $auditEnabled ? \RV\Admin\Dashboard::recentChanges() : [],
        'is_admin' => OA_Permission::isAccount(OA_ACCOUNT_ADMIN),
    ])
    ->display();

\RV\Admin\UI\Layout::showFooter();
