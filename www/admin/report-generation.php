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

// Include required files
require_once MAX_PATH . '/lib/OA/Admin/Reports/Index.php';

// Register input variables
phpAds_registerGlobal('report');

// Security check
OA_Permission::enforceAccount(OA_ACCOUNT_ADMIN, OA_ACCOUNT_MANAGER, OA_ACCOUNT_ADVERTISER, OA_ACCOUNT_TRAFFICKER);

$aReport = (new OA_Admin_Reports_Index())->getReportForm((string) $report, $_GET['error'] ?? null);
if (null === $aReport) {
    // A report the user can't run: back to the list
    OX_Admin_Redirect::redirect('report-index.php');
}

\RV\Admin\UI\Layout::showHeader('report-index', new OA_Admin_UI_Model_PageHeaderModel($aReport['name']));

(new \RV\Admin\Template('reports/generation.html.twig'))
    ->assign('report', $aReport)
    ->display();

\RV\Admin\UI\Layout::showFooter();
