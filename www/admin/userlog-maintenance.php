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
require_once MAX_PATH . '/lib/max/language/Loader.php';
require_once MAX_PATH . '/www/admin/config.php';
require_once MAX_PATH . '/lib/max/other/lib-userlog.inc.php';

// Register input variables
phpAds_registerGlobal('start');

// Security check
OA_Permission::enforceAccount(OA_ACCOUNT_ADMIN);

// Load the required language files
Language_Loader::load('userlog');

// The legacy "start" parameter counts the pages from 0
$oPager = new \RV\Admin\UI\Pager(
    (int) OA_Dal::factoryDO('userlog')->count(),
    10,
    (int) ($start ?? 0) + 1,
    'userlog-maintenance.php?start=',
    firstNumber: 0,
);

$doUserLog = OA_Dal::factoryDO('userlog');
$doUserLog->orderBy('timestamp DESC');
$doUserLog->limit($oPager->offset, $oPager->perPage);
$doUserLog->find();

$aEntries = [];
while ($doUserLog->fetch() && $row = $doUserLog->toArray()) {
    $aEntries[] = phpAds_UserlogEntry($row);
}

phpAds_UserlogHeader('maintenance');

(new \RV\Admin\Template('userlog/maintenance.html.twig'))
    ->assign([
        'entries' => $aEntries,
        'token' => phpAds_SessionGetToken(),
        'pager' => $oPager,
    ])
    ->display();

\RV\Admin\UI\Layout::showFooter();
