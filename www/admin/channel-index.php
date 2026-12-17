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
require_once MAX_PATH . '/www/admin/lib-statistics.inc.php';
require_once MAX_PATH . '/lib/max/other/html.php';

// Register input variables
phpAds_registerGlobal('acl', 'action', 'submit');

// Security check
OA_Permission::enforceAccount(OA_ACCOUNT_MANAGER);


// Initialise some parameters
$pageName = basename($_SERVER['SCRIPT_NAME']);
$agencyId = OA_Permission::getEntityId();
$tabindex = 1;

/*-------------------------------------------------------*/
/* HTML framework                                        */
/*-------------------------------------------------------*/

\RV\Admin\UI\Layout::showHeader("5.7");


/*-------------------------------------------------------*/
/* Main code                                             */
/*-------------------------------------------------------*/

$oTpl = new \RV\Admin\Template('channel-index.html.twig');
$oTpl->assign('aChannels', Admin_DA::getChannels(['agency_id' => $agencyId], true));
$oTpl->assign('entityUrl', 'channel-index.php');
$oTpl->assign('entityId', 'agencyid=' . $agencyId);
$oTpl->assign('keyAddNew', $GLOBALS['keyAddNew']);
$oTpl->display();

\RV\Admin\UI\Layout::showFooter();
