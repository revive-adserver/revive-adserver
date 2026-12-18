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

require_once MAX_PATH . '/www/admin/config.php';
require_once MAX_PATH . '/www/admin/lib-maintenance.inc.php';
require_once LIB_PATH . '/Extension/invocationTags/InvocationTagsOptions.php';

// Security check
OA_Permission::enforceAccount(OA_ACCOUNT_ADMIN);

/*-------------------------------------------------------*/
/* Main code                                             */
/*-------------------------------------------------------*/

// Note: Taken from the former etc/changes/EncodingMigration.php (with the idfields and joinon arrays removed and updated for use with DataObjects)
/**
 * An array to hold all the tables and fields that should be converted
 *
 * @var array of arrays(
 *  'fields' => array: field names that should be converted,
 *  'idfields' => array: fields identifying the primary (multi?) key used for the WHERE clause on update
 *  'joinon' string: Identifies which field in the table should be used to build the join up (to get the agency ID where applicable)
 */
$aTableFields = [
    'acls' => [
        'fields' => ['data'],
        'idfields' => ['bannerid', 'executionorder'],
    ],
    'acls_channel' => [
        'fields' => ['data'],
        'idfields' => ['channelid', 'executionorder'],
    ],
    'affiliates' => [
        'fields' => ['name', 'mnemonic', 'comments', 'contact', 'email', 'website'],
        'idfields' => ['affiliateid'],
    ],
    'agency' => [
        'fields' => ['name', 'contact', 'email'],
        'idfields' => ['agencyid'],
    ],
    'application_variable' => [
        'fields' => ['name', 'value'],
        'idfields' => ['name'],
    ],
    'banners' => [
        'fields' => ['htmltemplate', 'htmlcache', 'target', 'url', 'alt', 'bannertext', 'description', 'append', 'comments', 'keyword', 'statustext'],
        'idfields' => ['bannerid'],
    ],
    'campaigns' => [
        'fields' => ['campaignname', 'comments'],
        'idfields' => ['campaignid'],
    ],
    'channel' => [
        'fields' => ['name', 'description', 'comments'],
        'idfields' => ['channelid'],
    ],
    'clients' => [
        'fields' => ['clientname', 'contact', 'email', 'comments'],
        'idfields' => ['clientid'],
    ],
    'tracker_append' => [
        'fields' => ['tagcode'],
        'idfields' => ['tracker_append_id'],
    ],
    'trackers' => [
        'fields' => ['trackername', 'description', 'appendcode'],
        'idfields' => ['trackerid'],
    ],
    'userlog' => [
        'fields' => ['details'],
        'idfields' => ['userlogid'],
    ],
    'users' => [
        'fields' => ['contact_name', 'email_address', 'comments'],
        'idfields' => ['user_id'],
    ],

    'variables' => [
        'fields' => ['name', 'description', 'variablecode'],
        'idfields' => ['variableid'],
    ],
    'zones' => [
        'fields' => ['zonename', 'description', 'prepend', 'append', 'comments', 'what'],
        'idfields' => ['zoneid'],
    ],
];

if (!empty($_POST['encConfirm'])) {
    OA_Permission::checkSessionToken();

    _iterateTableFields($aTableFields, true);
    OX_Admin_Redirect::redirect('maintenance-maintenance.php');
}

/**
 * This function iterates over the table fields, and either gathers data which would be changed, or changes the data
 *
 * @param array $aTableFields
 * @return array
 */
function _iterateTableFields($aTableFields, $execute = false)
{
    $aChanged = [];
    $encTo = (empty($_POST['encTo'])) ? 'UTF-8' : $_POST['encTo'];
    $encFrom = (empty($_POST['encFrom'])) ? 'UTF-8' : $_POST['encFrom'];

    foreach ($aTableFields as $table => $tableData) {
        $doTable = OA_Dal::factoryDO($table);
        $doTable->find();
        while ($doTable->fetch()) {
            $changed = false;
            foreach ($tableData['fields'] as $field) {
                $converted = MAX_commonConvertEncoding($doTable->$field, $encTo, $encFrom);
                // NULLs come back as empty strings: nothing to convert
                if ($converted === (string) $doTable->$field) {
                    continue;
                }
                $id = [];
                foreach ($tableData['idfields'] as $idField) {
                    $id[$idField] = $doTable->$idField;
                }
                if ($execute && !in_array(implode('.', $id), $_POST['aExecute'][$table][$field])) {
                    continue;
                }

                $aChanged[$table][$field][] = ['from' => $doTable->$field, 'to' => $converted, 'id' => $id];
                $doTable->$field = $converted;
                $changed = true;
            }
            if ($changed && $execute) {
                $doTable->update();
            }
        }
    }
    return $aChanged;
}
/*-------------------------------------------------------*/
/* HTML framework                                        */
/*-------------------------------------------------------*/

$oOptions = new Plugins_InvocationTagsOptions();

// The changes a conversion would make, to choose from
$aChanges = null;
if (!empty($_POST['encTest'])) {
    $aChanges = [];
    foreach (_iterateTableFields($aTableFields, false) as $table => $aFields) {
        foreach ($aFields as $field => $aItems) {
            foreach ($aItems as $aItem) {
                $aChanges[] = [
                    'name' => "aExecute[{$table}][{$field}][]",
                    'value' => implode('.', $aItem['id']),
                    'from' => $aItem['from'],
                    'to' => $aItem['to'],
                ];
            }
        }
    }
}

phpAds_MaintenanceHeader('encoding');

(new \RV\Admin\Template('maintenance/encoding.html.twig'))
    ->assign([
        'intro' => [$strEncodingExplaination],
        'encodings' => $oOptions->_getAvailableCharsets(),
        'selected' => empty($_POST['encFrom']) ? 'UTF-8' : $_POST['encFrom'],
        'changes' => $aChanges,
        'token' => phpAds_SessionGetToken(),
    ])
    ->display();

\RV\Admin\UI\Layout::showFooter();
