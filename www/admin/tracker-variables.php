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

// Register input variables
phpAds_registerGlobal(
    'action',
    'variablemethod',
);

// Since there may be an unknown number of variables posted (which are accessed by $_POST directly in the code below),
// clean the whole $_POST array
MAX_commonRemoveSpecialChars($_POST);

/*-------------------------------------------------------*/
/* Affiliate interface security                          */
/*-------------------------------------------------------*/

OA_Permission::enforceAccount(OA_ACCOUNT_MANAGER);
OA_Permission::enforceAccessToObject('clients', $clientid);
OA_Permission::enforceAccessToObject('trackers', $trackerid);

/*-------------------------------------------------------*/
/* Store preferences									 */
/*-------------------------------------------------------*/
$session['prefs']['inventory_entities'][OA_Permission::getEntityId()]['clientid'] = $clientid;
phpAds_SessionDataStore();

/*-------------------------------------------------------*/
/* HTML framework                                        */
/*-------------------------------------------------------*/

if (!isset($variables)) {
    if (isset($session['prefs']['tracker-variables.php']['variables']) && $session['prefs']['tracker-variables.php']['trackerid'] == $trackerid) {
        $variables = $session['prefs']['tracker-variables.php']['variables'];
    }
}

$aErrors = [];

if (!empty($trackerid)) {
    // Get publisher list
    $dalAffiliates = OA_Dal::factoryDAL('affiliates');
    $rsAffiliates = $dalAffiliates->getPublishersByTracker($trackerid);
    $rsAffiliates->find();

    $publishers = [];
    while ($rsAffiliates->fetch() && $row = $rsAffiliates->toArray()) {
        $publishers[$row['affiliateid']] = strip_tags(phpAds_BuildAffiliateName($row['affiliateid'], $row['name']));
    }

    if (!isset($variablemethod)) {
        // get variable method
        $doTrackers = OA_Dal::factoryDO('trackers');
        if ($doTrackers->get($trackerid)) {
            $variablemethod = $doTrackers->variablemethod;
        }
    }

    if (!isset($variables)) {
        // get variables from db
        $doVariables = OA_Dal::factoryDO('variables');
        $doVariables->trackerid = $trackerid;
        $doVariables->find();

        $variables = [];
        while ($doVariables->fetch() && $vars = $doVariables->toArray()) {
            // Remove assignment
            $vars['variablecode'] = addslashes(trim(preg_replace('/^.+?=/', '', $vars['variablecode'])));

            $vars['publisher_visible'] = [];
            $vars['publisher_hidden'] = [];

            $variables[$vars['variableid']] = $vars;
        }

        // get publisher visibility from db
        $doVariables = OA_Dal::factoryDO('variables');
        $doVariables->trackerid = $trackerid;
        $doVariable_publisher = OA_Dal::factoryDO('variable_publisher');
        $doVariables->joinAdd($doVariable_publisher);
        $doVariables->find();

        while ($doVariables->fetch() && $pubs = $doVariables->toArray()) {
            if ($pubs['visible'] && $variables[$pubs['variable_id']]['hidden'] == 't') {
                $variables[$pubs['variable_id']]['publisher_visible'][] = $pubs['publisher_id'];
            } elseif (!$pubs['visible'] && $variables[$pubs['variable_id']]['hidden'] != 't') {
                $variables[$pubs['variable_id']]['publisher_hidden'][] = $pubs['publisher_id'];
            }
        }

        // Remove keys]
        if (isset($variables)) {
            $variables = array_values($variables);
        }
    } else {
        // Get values on the form
        for ($f = 0; $f < count($variables) + 1; $f++) {
            if (isset($_POST['name' . $f])) {
                $variables[$f]['name'] = $_POST['name' . $f];
                $variables[$f]['description'] = $_POST['description' . $f];
                $variables[$f]['datatype'] = $_POST['datatype' . $f];
                $variables[$f]['purpose'] = $_POST['purpose' . $f];
                $variables[$f]['reject_if_empty'] = $_POST['reject_if_empty' . $f] ?? '';
                $variables[$f]['is_unique'] = $_POST['is_unique' . $f] ?? '';
                // Set window delays
                $uniqueWindowSeconds = 0;
                if (!empty($_POST['uniquewindow' . $f])) {
                    $uniqueWindow = $_POST['uniquewindow' . $f];
                    if ($uniqueWindow['second'] != '-') {
                        $uniqueWindowSeconds += (int) $uniqueWindow['second'];
                    }
                    if ($uniqueWindow['minute'] != '-') {
                        $uniqueWindowSeconds += (int) $uniqueWindow['minute'] * 60;
                    }
                    if ($uniqueWindow['hour'] != '-') {
                        $uniqueWindowSeconds += (int) $uniqueWindow['hour'] * 60 * 60;
                    }
                    if ($uniqueWindow['day'] != '-') {
                        $uniqueWindowSeconds += (int) $uniqueWindow['day'] * 60 * 60 * 24;
                    }
                }
                $variables[$f]['unique_window'] = $uniqueWindowSeconds;
                $variables[$f]['variablecode'] = $_POST['variablecode' . $f];

                $variables[$f]['publisher_visible'] = [];
                $variables[$f]['publisher_hidden'] = [];

                switch ($_POST['visibility' . $f]) {
                    case 'all':
                        $variables[$f]['hidden'] = 't';
                        break;
                    case 'none':
                        $variables[$f]['hidden'] = 'f';
                        break;
                    default:
                        $variables[$f]['hidden'] = $_POST['p_default' . $f] ? 'f' : 't';
                        if ($_POST['p_default' . $f]) {
                            $variables[$f]['publisher_hidden'] = isset($_POST['p_hide' . $f]) && is_array($_POST['p_hide' . $f]) ? $_POST['p_hide' . $f] : [];
                        } else {
                            $variables[$f]['publisher_visible'] = isset($_POST['p_show' . $f]) && is_array($_POST['p_show' . $f]) ? $_POST['p_show' . $f] : [];
                        }
                }
            }
        }
    }

    // Check for errors
    foreach ($variables as $k => $v) {
        if (!isset($action['del'][$k]) && !preg_match("/^[a-zA-Z_]\\w*\$/", $v['name'])) {
            $aErrors[$k] = 'Invalid variable name';
        }
    }

    // insert a new variable
    if (isset($action['new'])) {
        $variables[] = [
            'publisher_visible' => [],
            'publisher_hidden' => [],
            'name' => '',
            'hidden' => 'f',
            'description' => '',
            'datatype' => 'string',
            'purpose' => '',
            'reject_if_empty' => '',
            'is_unique' => null,
            'unique_window' => 0,
            'variablecode' => '',
        ];
    }


    // has user clicked on save changes?
    if (isset($action['save']) && [] === $aErrors) {
        OA_Permission::checkSessionToken();

        // save variablemethod
        $doTrackers = OA_Dal::factoryDO('trackers');
        $doTrackers->get($trackerid);
        $doTrackers->variablemethod = $variablemethod;
        $doTrackers->update();

        $isUniqueAlreadyExists = false;
        foreach ($variables as $k => $v) {
            // Set purpose to NULL when generic was chosen
            if (!empty($v['purpose'])) {
                $v['purpose'] = $v['purpose'];
            } else {
                $v['purpose'] = "NULL";
            }

            if ($v['is_unique']) {
                if ($isUniqueAlreadyExists) {
                    $variables[$k]['is_unique'] = $v['is_unique'] = 0;
                } else {
                    $variables[$k]['is_unique'] = $v['is_unique'] = 1;
                }
                $isUniqueAlreadyExists = true;
            }

            $v['variablecode'] = match ($variablemethod) {
                'js' => "var {$v['name']} = \\'%%" . strtoupper($v['name']) . "_VALUE%%\\'",
                'dom' => '',
                'custom' => "var {$v['name']} = \\'" . $v['variablecode'] . "\\'",
                default => "var {$v['name']} = escape(\\'%%" . strtoupper($v['name']) . "_VALUE%%\\')",
            };

            // Always delete variable_publisher entries
            if (!empty($v['variableid'])) {
                $doVariable_publisher = OA_Dal::factoryDO('variable_publisher');
                $doVariable_publisher->variable_id = $v['variableid'];
                $doVariable_publisher->delete();
            }

            $doVariables = OA_Dal::factoryDO('variables');
            if (!empty($v['variableid']) && isset($v['delete'])) {
                // delete variables from db
                $doVariables->deleteById($v['variableid']);
            } elseif (isset($v['variableid']) && !isset($v['delete'])) {
                // update variable info
                $doVariables->get($v['variableid']);
                $doVariables->setFrom($v);
                $doVariables->update();
            } else {
                $doVariables->setFrom($v);
                $doVariables->trackerid = $trackerid;
                $v['variableid'] = $doVariables->insert();
            }

            // Update variable_publisher entries
            $variable_publisher = [];
            if (is_array($v['publisher_visible'])) {
                foreach ($v['publisher_visible'] as $p) {
                    $variable_publisher[$p] = 1;
                }
            }
            if (is_array($v['publisher_hidden'])) {
                foreach ($v['publisher_hidden'] as $p) {
                    $variable_publisher[$p] = 0;
                }
            }

            foreach ($variable_publisher as $publisher_id => $visible) {
                $doVariable_publisher = OA_Dal::factoryDO('variable_publisher');
                $doVariable_publisher->variable_id = $v['variableid'];
                $doVariable_publisher->publisher_id = $publisher_id;
                $doVariable_publisher->visible = $visible;
                $doVariable_publisher->insert();
            }
        }

        // Queue confirmation message
        $translation = new OX_Translation();
        $translated_message = $translation->translate($GLOBALS['strTrackerVarsHaveBeenUpdated'], [
            MAX::constructURL(MAX_URL_ADMIN, "tracker-edit.php?clientid=" . $clientid . "&trackerid=" . $trackerid),
            htmlspecialchars($doTrackers->trackername),
        ]);
        OA_Admin_UI::queueMessage($translated_message, 'local', 'confirm', 0);

        // unset variables!
        unset($session['prefs']['tracker-variables.php']);
        phpAds_SessionDataStore();

        // Rebuild cache
        // require_once MAX_PATH . '/lib/max/deliverycache/cache-'.$conf['delivery']['cache'].'.inc.php';
        // phpAds_CacheDelete('what=tracker:' . $trackerid);

        // redirect to the next page
        header("Location: tracker-variables.php?clientid=" . $clientid . "&trackerid=" . $trackerid);
        exit;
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

// A deleted variable stays in the session, marked, until saved
if (isset($action['del'])) {
    $key = array_keys($action['del']);
    $variables[$key[0]]['delete'] = true;
}

$aVariables = [];
foreach ($variables ?? [] as $k => $v) {
    if (isset($v['delete'])) {
        continue;
    }

    // "Some websites" is posted as the websites it is hidden from: a
    // variable hidden by default lists those it is visible to
    $hidden = ($v['hidden'] ?? 'f') == 't';
    $publisherVisible = $v['publisher_visible'] ?? [];
    $publisherHidden = $v['publisher_hidden'] ?? [];
    if (count($publisherVisible) || count($publisherHidden)) {
        $visibility = 'some';
    } else {
        $visibility = $hidden ? 'all' : 'none';
    }

    $aVariables[] = [
        'k' => $k,
        'name' => $v['name'] ?? '',
        'description' => $v['description'] ?? '',
        'datatype' => $v['datatype'] ?? 'string',
        'purpose' => $v['purpose'] ?? '',
        'reject_if_empty' => !empty($v['reject_if_empty']),
        'is_unique' => !empty($v['is_unique']),
        'window' => _secondsToWindowArray((int) ($v['unique_window'] ?? 0)),
        'visibility' => $visibility,
        'hiddenFrom' => array_map(strval(...), $hidden ? array_diff(array_keys($publishers), $publisherVisible) : $publisherHidden),
        'code' => stripslashes((string) ($v['variablecode'] ?? '')),
        'error' => $aErrors[$k] ?? null,
    ];
}

$oTpl = new \RV\Admin\Template('tracker-variables.html.twig');
$oTpl->assign([
    'clientid' => $clientid,
    'trackerid' => $trackerid,
    'token' => phpAds_SessionGetToken(),
    'variablemethod' => $variablemethod,
    'variables' => $aVariables,
    'publishers' => $publishers,
    'canAdd' => count($aVariables) < 10,
]);
$oTpl->display();

/*-------------------------------------------------------*/
/* Store preferences                                     */
/*-------------------------------------------------------*/

$session['prefs']['tracker-variables.php']['variables'] = $variables;
$session['prefs']['tracker-variables.php']['trackerid'] = $trackerid;

phpAds_SessionDataStore();

\RV\Admin\UI\Layout::showFooter();
