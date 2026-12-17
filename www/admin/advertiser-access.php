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
require_once RV_PATH . '/lib/OA/Dal.php';
require_once RV_PATH . '/lib/RV/Admin/Languages.php';
require_once RV_PATH . '/www/admin/config.php';
require_once RV_PATH . '/www/admin/lib-statistics.inc.php';
require_once RV_PATH . '/lib/OA/Session.php';
require_once RV_PATH . '/lib/OA/Admin/Menu.php';
require_once RV_PATH . '/lib/max/other/html.php';
require_once RV_PATH . '/lib/OA/Auth.php';
require_once RV_PATH . '/lib/OA/Admin/UI/UserAccess.php';

// Security check
OA_Permission::enforceAccount(OA_ACCOUNT_MANAGER, OA_ACCOUNT_ADVERTISER);
OA_Permission::enforceAccountPermission(OA_ACCOUNT_ADVERTISER, OA_PERM_SUPER_ACCOUNT);
OA_Permission::enforceAccessToObject('clients', $clientid);

/*-------------------------------------------------------*/
/* Store preferences									 */
/*-------------------------------------------------------*/
$session['prefs']['inventory_entities'][OA_Permission::getEntityId()]['clientid'] = $clientid;
phpAds_SessionDataStore();


/*-------------------------------------------------------*/
/* HTML framework                                        */
/*-------------------------------------------------------*/
addAdvertiserPageToolsAndShortcuts($clientid);
$oHeaderModel = null;
if (!empty($clientid)) {
    $oHeaderModel = buildAdvertiserHeaderModel($clientid);
    if (OA_Permission::isAccount(OA_ACCOUNT_MANAGER)) {
        OA_Admin_Menu::setAdvertiserPageContext($clientid, 'advertiser-access.php');
    }
}
\RV\Admin\UI\Layout::showHeader(null, $oHeaderModel);

/*-------------------------------------------------------*/
/* Main code                                             */
/*-------------------------------------------------------*/

$oTpl = new \RV\Admin\Template('user-access.html.twig');

// Ensure that any template variables for the authentication plugin are set
$oPlugin = OA_Auth::staticGetAuthPlugin();
$oPlugin->setTemplateVariables($oTpl);

$oTpl->assign('infomessage', OA_Session::getMessage());

$oTpl->assign('entityIdName', 'clientid');
$oTpl->assign('entityIdValue', $clientid);
$oTpl->assign('entity_id', $clientid);
$oTpl->assign('editPage', 'advertiser-user.php');
$oTpl->assign('unlinkPage', 'advertiser-user-unlink.php');
$oTpl->assign('linkUrl', "advertiser-user-start.php?clientid={$clientid}");
$oTpl->assign('keyLinkUser', $GLOBALS['keyLinkUser']);

// Dates are converted to the user's timezone and format by the template
$doUsers = OA_Dal::factoryDO('users');
$oTpl->assign('users', ['aUsers' => $doUsers->getAccountUsersByEntity('clients', $clientid)]);
$oTpl->display();

/*-------------------------------------------------------*/
/* HTML framework                                        */
/*-------------------------------------------------------*/

\RV\Admin\UI\Layout::showFooter();
