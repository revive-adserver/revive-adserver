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
require_once MAX_PATH . '/lib/OA/Dll/Audit.php';
require_once MAX_PATH . '/lib/max/other/lib-userlog.inc.php';
require_once MAX_PATH . '/www/admin/config.php';

// Register input variables
$auditId = MAX_getStoredValue('auditId', 0);

// Security check
OA_Permission::enforceAccount(OA_ACCOUNT_ADMIN, OA_ACCOUNT_MANAGER, OA_ACCOUNT_ADVERTISER, OA_ACCOUNT_TRAFFICKER);
OA_Permission::enforceAccountPermission(OA_ACCOUNT_ADVERTISER, OA_PERM_USER_LOG_ACCESS);
OA_Permission::enforceAccountPermission(OA_ACCOUNT_TRAFFICKER, OA_PERM_USER_LOG_ACCESS);
OA_Permission::enforceAccessToObject('audit', $auditId);

$oAudit = new OA_Dll_Audit();
$aAudit = $oAudit->getAuditDetail($auditId);

// The changed values: either a value, or what it was and what it is now
$aDetails = [];
foreach ((array) $aAudit['details'] as $key => $value) {
    $aDetails[] = is_array($value)
        ? ['name' => (string) $key, 'was' => (string) ($value['was'] ?? ''), 'is' => (string) ($value['is'] ?? ''), 'changed' => true]
        : ['name' => (string) $key, 'value' => (string) $value, 'changed' => false];
}

// The events recorded with it (e.g. the zones linked to a banner), and theirs
$aRelated = [];
$addRelated = static function ($aChildren, int $depth) use (&$addRelated, &$aRelated): void {
    foreach ((array) $aChildren as $aChild) {
        $aRelated[] = [
            'auditid' => $aChild['auditid'],
            'updated' => RV_Admin_DateTimeFormat::formatUTCDateTime($aChild['updated']),
            'username' => $aChild['username'],
            'action' => $aChild['action'],
            'context' => $aChild['contextDescription'],
            'contextid' => $aChild['contextid'],
            'depth' => $depth,
        ];
        if (!empty($aChild['children'])) {
            $addRelated($aChild['children'], $depth + 1);
        }
    }
};
$addRelated($aAudit['children'] ?? [], 0);

phpAds_UserlogHeader('index', $GLOBALS['strUserLogDetails']);

(new \RV\Admin\Template('userlog/event.html.twig'))
    ->assign([
        'event' => [
            'updated' => RV_Admin_DateTimeFormat::formatUTCDateTime($aAudit['updated']),
            'name' => (string) $aAudit['name'],
            'context' => $aAudit['contextDescription'],
            'contextid' => $aAudit['contextid'],
            'action' => $aAudit['action'],
            'username' => $aAudit['username'],
        ],
        'details' => $aDetails,
        'related' => $aRelated,
    ])
    ->display();

\RV\Admin\UI\Layout::showFooter();
