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
require_once MAX_PATH . '/lib/OA/Dal.php';
require_once MAX_PATH . '/www/admin/config.php';
require_once MAX_PATH . '/www/admin/lib-statistics.inc.php';
require_once MAX_PATH . '/lib/max/other/html.php';
require_once LIB_PATH . '/Plugin/Component.php';

// Register input variables
phpAds_registerGlobal(
    'action',
    'campaignids',
    'hideinactive',
    'listorder',
    'orderdirection',
    'statusids',
    'submit',
);

// Security check
OA_Permission::enforceAccount(OA_ACCOUNT_MANAGER);
OA_Permission::enforceAccessToObject('clients', $clientid);
OA_Permission::enforceAccessToObject('trackers', $trackerid);
$doTracker = OA_Dal::staticGetDO('trackers', $trackerid);
OA_Permission::enforceTrue($doTracker && $doTracker->clientid == $clientid);


/*-------------------------------------------------------*/
/* Store preferences									 */
/*-------------------------------------------------------*/
$session['prefs']['inventory_entities'][OA_Permission::getEntityId()]['clientid'] = $clientid;
phpAds_SessionDataStore();

// Initalise any tracker based plugins
$plugins = [];
$invocationPlugins = &OX_Component::getComponents('invocationTags');
foreach ($invocationPlugins as $pluginKey => $plugin) {
    if (!empty($plugin->trackerEvent)) {
        $plugins[] = $plugin;
        $fieldName = strtolower($plugin->trackerEvent);
        phpAds_registerGlobal("{$fieldName}windowday", "{$fieldName}windowhour", "{$fieldName}windowminute", "{$fieldName}windowsecond", "{$fieldName}windows");
    }
}

/*-------------------------------------------------------*/
/* Process submitted form                                */
/*-------------------------------------------------------*/

if (!empty($trackerid)) {
    if (isset($action) && $action == 'set') {
        OA_Permission::checkSessionToken();

        $doCampaign_trackers = OA_Dal::factoryDO('campaigns_trackers');
        $doCampaign_trackers->trackerid = $trackerid;
        $doCampaign_trackers->delete();

        if (isset($campaignids) && is_array($campaignids)) {
            for ($i = 0; $i < count($campaignids); $i++) {
                /** @var DataObjects_Campaigns $doCampaigns */
                $doCampaigns = OA_Dal::factoryDO('campaigns');
                $doCampaigns->clientid = $clientid;
                $doCampaigns->campaignid = $campaignids[$i];
                if (!$doCampaigns->find()) {
                    continue;
                }

                $clickwindow = $clickwindowday[$i] * (24 * 60 * 60) + $clickwindowhour[$i] * (60 * 60) + $clickwindowminute[$i] * (60) + $clickwindowsecond[$i];
                $viewwindow = $viewwindowday[$i] * (24 * 60 * 60) + $viewwindowhour[$i] * (60 * 60) + $viewwindowminute[$i] * (60) + $viewwindowsecond[$i];

                $aFields = ["campaignid", "trackerid", "status", "viewwindow", "clickwindow"];
                // The status fields are keyed by campaign; by position in the legacy form
                $status = $statusids[$campaignids[$i]] ?? $statusids[$i] ?? MAX_CONNECTION_STATUS_PENDING;
                $values = [$campaignids[$i], $trackerid, $status, $viewwindow, $clickwindow];

                $doCampaign_trackers = OA_Dal::factoryDO('campaigns_trackers');
                for ($k = 0; $k < count($aFields); $k++) {
                    $field = $aFields[$k];
                    $doCampaign_trackers->$field = $values[$k];
                }
                $doCampaign_trackers->insert();
            }
        }

        // Queue confirmation message
        $doTrackers = OA_Dal::factoryDO('trackers');
        $doTrackers->get($trackerid);

        $translation = new OX_Translation();
        $translated_message = $translation->translate($GLOBALS['strTrackerCampaignsHaveBeenUpdated'], [
            MAX::constructURL(MAX_URL_ADMIN, "tracker-edit.php?clientid=" . $clientid . "&trackerid=" . $trackerid),
            htmlspecialchars($doTrackers->trackername),
        ]);
        OA_Admin_UI::queueMessage($translated_message, 'local', 'confirm', 0);

        header("Location: tracker-campaigns.php?clientid=" . $clientid . "&trackerid=" . $trackerid);
        exit;
    }
}



/*-------------------------------------------------------*/
/* HTML framework                                        */
/*-------------------------------------------------------*/

if (!isset($hideinactive)) {
    if (isset($session['prefs']['tracker-campaigns.php']['hideinactive'])) {
        $hideinactive = $session['prefs']['tracker-campaigns.php']['hideinactive'];
    } else {
        $pref = &$GLOBALS['_MAX']['PREF'];
        $hideinactive = ($pref['ui_hide_inactive'] == true);
    }
}

if (!isset($listorder)) {
    if (isset($session['prefs']['tracker-campaigns.php']['listorder'])) {
        $listorder = $session['prefs']['tracker-campaigns.php']['listorder'];
    } else {
        $listorder = '';
    }
}

if (!isset($orderdirection)) {
    if (isset($session['prefs']['tracker-campaigns.php']['orderdirection'])) {
        $orderdirection = $session['prefs']['tracker-campaigns.php']['orderdirection'];
    } else {
        $orderdirection = '';
    }
}



$doClients = OA_Dal::factoryDO('clients');
$doClients->whereAdd('clientid <>' . $trackerid);
if (OA_Permission::isAccount(OA_ACCOUNT_MANAGER)) {
    $doClients->agencyid = OA_Permission::getAgencyId();
}
$doClients->find();
$aOtherAdvertisers = [];
while ($doClients->fetch() && $row = $doClients->toArray()) {
    $aOtherAdvertisers[] = $row;
}
MAX_displayNavigationTracker($clientid, $trackerid, $aOtherAdvertisers, \RV\Admin\UI\Layout::CONTENT_TWIG);

$doTrackers = OA_Dal::factoryDO('trackers');
$tracker = $doTrackers->get($trackerid) ? $doTrackers->toArray() : [];

$doCampaign_trackers = OA_Dal::factoryDO('campaigns_trackers');
$doCampaign_trackers->trackerid = $trackerid;
$campaign_tracker_row = $doCampaign_trackers->getAll([], $indexBy = 'campaignid');

$doCampaigns = OA_Dal::factoryDO('campaigns');
$doCampaigns->clientid = $clientid;
$doCampaigns->addListOrderBy($listorder, $orderdirection);
$doCampaigns->find();

$aRows = [];
$campaignshidden = 0;
$canEditCampaigns = OA_Permission::isAccount(OA_ACCOUNT_ADMIN, OA_ACCOUNT_MANAGER);
while ($doCampaigns->fetch() && $campaign = $doCampaigns->toArray()) {
    $active = $campaign['status'] == OA_ENTITY_STATUS_RUNNING;
    if (!$active && $hideinactive == '1') {
        $campaignshidden++;
        continue;
    }
    $linked = isset($campaign_tracker_row[$campaign['campaignid']]);
    $aRows[] = [
        'id' => $campaign['campaignid'],
        'name' => $campaign['campaignname'],
        'url' => $canEditCampaigns ? "campaign-trackers.php?clientid={$campaign['clientid']}&campaignid={$campaign['campaignid']}" : null,
        'active' => $active,
        'linked' => $linked,
        'status' => $linked ? $campaign_tracker_row[$campaign['campaignid']]['status'] : ($tracker['status'] ?? MAX_CONNECTION_STATUS_PENDING),
        'view' => _secondsToWindowArray((int) $campaign['viewwindow']),
        'click' => _secondsToWindowArray((int) $campaign['clickwindow']),
    ];
}

$aStatuses = [];
foreach ($GLOBALS['_MAX']['STATUSES'] as $statusId => $statusName) {
    if (in_array($statusId, [1, 2, 4])) {
        $aStatuses[$statusId] = $GLOBALS[$statusName];
    }
}

$oTpl = new \RV\Admin\Template('tracker-link.html.twig');
$oTpl->assign([
    'entity_id' => $trackerid,
    'page' => 'tracker-campaigns.php',
    'hidden' => ['clientid' => $clientid, 'trackerid' => $trackerid],
    'token' => phpAds_SessionGetToken(),
    'windows' => null,
    'heading' => $GLOBALS['strLinkedCampaigns'],
    'entityIcon' => 'campaign',
    'idName' => 'campaignids',
    'statusLabel' => $GLOBALS['strStatus'],
    'statuses' => $aStatuses,
    'rows' => $aRows,
    'emptyText' => $GLOBALS['strNoCampaignsToLink'],
    'filter' => ['hideinactive' => (bool) $hideinactive, 'hidden' => $campaignshidden],
    'url' => "tracker-campaigns.php?clientid={$clientid}&trackerid={$trackerid}",
    'listorder' => $listorder,
    'orderdirection' => $orderdirection,
]);
$oTpl->display();

/*-------------------------------------------------------*/
/* Store preferences                                     */
/*-------------------------------------------------------*/

$session['prefs']['tracker-campaigns.php']['hideinactive'] = $hideinactive;
$session['prefs']['tracker-campaigns.php']['listorder'] = $listorder;
$session['prefs']['tracker-campaigns.php']['orderdirection'] = $orderdirection;

phpAds_SessionDataStore();

\RV\Admin\UI\Layout::showFooter();
