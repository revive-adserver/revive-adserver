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
    'trackerids',
    'clickwindowday',
    'clickwindowhour',
    'clickwindowminute',
    'clickwindows',
    'clickwindowsecond',
    'hideinactive',
    'listorder',
    'orderdirection',
    'statusids',
    'submit',
    'viewwindowday',
    'viewwindowhour',
    'viewwindowminute',
    'viewwindows',
    'viewwindowsecond',
);


// Security check
OA_Permission::enforceAccount(OA_ACCOUNT_MANAGER);
OA_Permission::enforceAccessToObject('clients', $clientid);
OA_Permission::enforceAccessToObject('campaigns', $campaignid);

/*-------------------------------------------------------*/
/* Store preferences									 */
/*-------------------------------------------------------*/
$session['prefs']['inventory_entities'][OA_Permission::getEntityId()]['clientid'] = $clientid;
$session['prefs']['inventory_entities'][OA_Permission::getEntityId()]['campaignid'][$clientid] = $campaignid;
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

if (!empty($campaignid)) {
    if (isset($action) && $action == 'set') {
        OA_Permission::checkSessionToken();

        $clickWindow = _windowValuesToseconds($clickwindowday, $clickwindowhour, $clickwindowminute, $clickwindowsecond);
        $viewWindow = _windowValuesToseconds($viewwindowday, $viewwindowhour, $viewwindowminute, $viewwindowsecond);

        $doCampaigns = OA_Dal::staticGetDO('campaigns', $campaignid);
        $doCampaigns->viewwindow = $viewWindow;
        $doCampaigns->clickwindow = $clickWindow;
        $doCampaigns->update();

        $doCampaigns_trackers = OA_Dal::factoryDO('campaigns_trackers');
        $doCampaigns_trackers->campaignid = $campaignid;
        $doCampaigns_trackers->delete();
        if (isset($trackerids) && is_array($trackerids)) {
            for ($i = 0; $i < count($trackerids); $i++) {
                /** @var DataObjects_Trackers $doTrackers */
                $doTrackers = OA_Dal::factoryDO('trackers');
                $doTrackers->clientid = $doCampaigns->clientid;
                $doTrackers->trackerid = $trackerids[$i];
                if (!$doTrackers->find()) {
                    continue;
                }

                $aFields = ['campaignid', 'trackerid', 'status'];
                // The status fields are keyed by tracker; by position in the legacy form
                $values = [$campaignid, $trackerids[$i], $statusids[$trackerids[$i]] ?? $statusids[$i] ?? MAX_CONNECTION_STATUS_PENDING];

                $fieldsSize = count($aFields);
                $doCampaigns_trackers = OA_Dal::factoryDO('campaigns_trackers');
                for ($k = 0; $k < $fieldsSize; $k++) {
                    $field = $aFields[$k];
                    $doCampaigns_trackers->$field = $values[$k];
                }
                $doCampaigns_trackers->insert();
            }
        }

        // Queue confirmation message
        $translation = new OX_Translation();
        $translated_message = $translation->translate($GLOBALS['strCampaignTrackersHaveBeenUpdated'], [
            MAX::constructURL(MAX_URL_ADMIN, "campaign-edit.php?clientid=" . $clientid . "&campaignid=" . $campaignid),
            htmlspecialchars($doCampaigns->campaignname),
        ]);
        OA_Admin_UI::queueMessage($translated_message, 'local', 'confirm', 0);

        OX_Admin_Redirect::redirect("campaign-trackers.php?clientid=" . $clientid . "&campaignid=" . $campaignid);
    }
}



/*-------------------------------------------------------*/
/* HTML framework                                        */
/*-------------------------------------------------------*/


if (!isset($listorder)) {
    if (isset($session['prefs']['campaign-trackers.php']['listorder'])) {
        $listorder = $session['prefs']['campaign-trackers.php']['listorder'];
    } else {
        $listorder = '';
    }
}

if (!isset($orderdirection)) {
    if (isset($session['prefs']['campaign-trackers.php']['orderdirection'])) {
        $orderdirection = $session['prefs']['campaign-trackers.php']['orderdirection'];
    } else {
        $orderdirection = '';
    }
}

// Initialise some parameters
$agencyId = OA_Permission::getAgencyId();
$aEntities = ['clientid' => $clientid, 'campaignid' => $campaignid];

// Display navigation
$aOtherAdvertisers = Admin_DA::getAdvertisers(['agency_id' => $agencyId]);
$aOtherCampaigns = Admin_DA::getPlacements(['advertiser_id' => $clientid]);
MAX_displayNavigationCampaign($campaignid, $aOtherAdvertisers, $aOtherCampaigns, $aEntities, \RV\Admin\UI\Layout::CONTENT_TWIG);

$doCampaigns = OA_Dal::factoryDO('campaigns');
$campaign = $doCampaigns->get($campaignid) ? $doCampaigns->toArray() : [];

$doCampaign_trackers = OA_Dal::factoryDO('campaigns_trackers');
$doCampaign_trackers->campaignid = $campaignid;
$campaign_tracker_row = $doCampaign_trackers->getAll([], $indexBy = 'trackerid');

$doTrackers = OA_Dal::factoryDO('trackers');
$doTrackers->clientid = $clientid;
$doTrackers->addListOrderBy($listorder, $orderdirection);
$doTrackers->find();

$aRows = [];
$canEditTrackers = OA_Permission::isAccount(OA_ACCOUNT_ADMIN, OA_ACCOUNT_MANAGER);
while ($doTrackers->fetch() && $tracker = $doTrackers->toArray()) {
    $linked = isset($campaign_tracker_row[$tracker['trackerid']]);
    $aRows[] = [
        'id' => $tracker['trackerid'],
        'name' => $tracker['trackername'],
        'url' => $canEditTrackers ? "tracker-edit.php?clientid={$tracker['clientid']}&trackerid={$tracker['trackerid']}" : null,
        'active' => true,
        'linked' => $linked,
        'status' => $linked ? $campaign_tracker_row[$tracker['trackerid']]['status'] : $tracker['status'],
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
    'entity_id' => $campaignid,
    'page' => 'campaign-trackers.php',
    'hidden' => ['clientid' => $clientid, 'campaignid' => $campaignid],
    'token' => phpAds_SessionGetToken(),
    'windows' => [
        'view' => _secondsToWindowArray((int) ($campaign['viewwindow'] ?? 0)),
        'click' => _secondsToWindowArray((int) ($campaign['clickwindow'] ?? 0)),
    ],
    'heading' => $GLOBALS['strLinkedTrackers'],
    'entityIcon' => 'tracker',
    'idName' => 'trackerids',
    'statusLabel' => $GLOBALS['strDefaultStatus'],
    'statuses' => $aStatuses,
    'rows' => $aRows,
    'emptyText' => $GLOBALS['strNoTrackersToLink'],
    'filter' => null,
    'url' => "campaign-trackers.php?clientid={$clientid}&campaignid={$campaignid}",
    'listorder' => $listorder,
    'orderdirection' => $orderdirection,
]);
$oTpl->display();

/*-------------------------------------------------------*/
/* Store preferences                                     */
/*-------------------------------------------------------*/

$session['prefs']['campaign-trackers.php']['listorder'] = $listorder;
$session['prefs']['campaign-trackers.php']['orderdirection'] = $orderdirection;

phpAds_SessionDataStore();

\RV\Admin\UI\Layout::showFooter();
