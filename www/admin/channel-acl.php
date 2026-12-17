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
require_once MAX_PATH . '/lib/max/other/html.php';
require_once MAX_PATH . '/lib/max/Plugin.php';
require_once MAX_PATH . '/lib/max/other/lib-acl.inc.php';

// Register input variables

phpAds_registerGlobalUnslashed('acl', 'action', 'submit', 'channelid', 'agencyid');

/*-------------------------------------------------------*/
/* Affiliate interface security                          */
/*-------------------------------------------------------*/

OA_Permission::enforceAccount(OA_ACCOUNT_MANAGER);
OA_Permission::enforceAccessToObject('channel', $channelid);

$pageName = basename($_SERVER['SCRIPT_NAME']);
$agencyId = OA_Permission::getAgencyId();
$tabindex = 1;

if (!empty($affiliateid)) {
    OA_Permission::enforceAccessToObject('affiliates', $affiliateid);

    /*-------------------------------------------------------*/
    /* Store preferences									 */
    /*-------------------------------------------------------*/
    $session['prefs']['inventory_entities'][OA_Permission::getEntityId()]['affiliateid'] = $affiliateid;
    phpAds_SessionDataStore();

    $aEntities = ['agencyid' => $agencyId, 'affiliateid' => $affiliateid, 'channelid' => $channelid];
    $aOtherChannels = Admin_DA::getChannels(['publisher_id' => $affiliateid]);
} else {
    $aEntities = ['agencyid' => $agencyId, 'channelid' => $channelid];
    $aOtherChannels = Admin_DA::getChannels(['agency_id' => $agencyId, 'channel_type' => 'agency']);
}

$acl = MAX_AclsRemap($acl ?? []);

/*-------------------------------------------------------*/
/* Process submitted form                                */
/*-------------------------------------------------------*/

if (!empty($action)) {
    $acl = MAX_AclAdjust($acl, $action);
} elseif (!empty($submit)) {
    OA_Permission::checkSessionToken();

    // Only save when inputs are valid
    if (OX_AclCheckInputsFields($acl, $pageName) === true) {
        if (MAX_AclSave($acl, $aEntities)) {
            // Queue confirmation message
            $doChannel = OA_Dal::factoryDO('channel');
            $doChannel->get($channelid);

            $translation = new OX_Translation();
            $translated_message = $translation->translate($GLOBALS['strChannelAclHasBeenUpdated'], [
                MAX::constructURL(MAX_URL_ADMIN, "channel-edit.php?" . (empty($affiliateid) ? "" : "affiliateid={$affiliateid}&") . "channelid={$channelid}"),
                htmlspecialchars($doChannel->name),
            ]);
            OA_Admin_UI::queueMessage($translated_message, 'local', 'confirm', 0);

            // Redirect
            if (!empty($affiliateid)) {
                header("Location: channel-acl.php?affiliateid={$affiliateid}&channelid={$channelid}");
            } else {
                header("Location: channel-acl.php?channelid={$channelid}");
            }
            exit;
        }
    }
} else {
    $acl = Admin_DA::getChannelLimitations(['channel_id' => $channelid]);
    // This array needs to be sorted by executionorder, this should ideally be done in SQL
    // When we move to DataObject this should be addressed
    ksort($acl);
}

/*-------------------------------------------------------*/
/* HTML framework                                        */
/*-------------------------------------------------------*/

MAX_displayNavigationChannel($pageName, $aOtherChannels, $aEntities, \RV\Admin\UI\Layout::CONTENT_TWIG);

if (!empty($affiliateid)) {
    $aParams = ['affiliateid' => $affiliateid, 'channelid' => $channelid];
} else {
    $aParams = ['agencyid' => $agencyId, 'channelid' => $channelid];
}

$oTpl = new \RV\Admin\Template('acl-edit.html.twig');
$oTpl->assign('entityId', $channelid);
$oTpl->assign('token', phpAds_SessionGetToken());
$oTpl->assign('acl', \RV\Admin\UI\Acl\AclPresenter::present($acl, $aParams, $pageName, !empty($action)));
$oTpl->assign('capping', null);
$oTpl->display();

\RV\Admin\UI\Layout::showFooter();
