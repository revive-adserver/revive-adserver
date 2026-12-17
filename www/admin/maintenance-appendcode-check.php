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
require_once MAX_PATH . '/lib/max/Plugin.php';
require_once MAX_PATH . '/lib/max/Dal/Inventory/Trackers.php';
require_once MAX_PATH . '/www/admin/lib-maintenance.inc.php';


// Security check
OA_Permission::enforceAccount(OA_ACCOUNT_ADMIN);

phpAds_registerGlobal('action');

$tr = new MAX_Dal_Inventory_Trackers();

$aNotice = null;
if (!empty($action) && ($action == 'Recompile')) {
    OA_Permission::checkSessionToken();

    $tr->recompileAppendCodes();
    $aNotice = ['type' => 'success', 'html' => $strAppendCodesRecompiled];
}

$aTrackers = [];
foreach ($tr->checkCompiledAppendCodes() as $v) {
    $aTrackers[] = [
        'url' => 'tracker-append.php?' . http_build_query(['clientid' => $v['clientid'], 'trackerid' => $v['trackerid']]),
        'label' => $v['trackername'],
    ];
}

phpAds_MaintenanceHeader('appendcodes');

(new \RV\Admin\Template('maintenance/check.html.twig'))
    ->assign([
        'notice' => $aNotice,
        'intro' => [$strAppendCodesResult],
        'groups' => [
            ['title' => $strTrackers, 'items' => $aTrackers, 'valid' => $strAppendCodesValid],
        ],
        'repair' => [] === $aTrackers ? null : [
            'title' => $strErrorsFound,
            'html' => $strRepairAppenedCodes,
            'label' => $strRecompile,
            'action' => 'Recompile',
            'token' => phpAds_SessionGetToken(),
        ],
    ])
    ->display();

\RV\Admin\UI\Layout::showFooter();
