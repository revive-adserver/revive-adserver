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

$limit = 10;
$count = (int) OA_Dal::factoryDO('userlog')->count();
$pages = max(1, (int) ceil($count / $limit));
$start = min(max(0, (int) ($start ?? 0)), $pages - 1);

$doUserLog = OA_Dal::factoryDO('userlog');
$doUserLog->orderBy('timestamp DESC');
$doUserLog->limit($start * $limit, $limit);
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
        'pager' => [
            'page' => $start + 1,
            'pages' => $pages,
            'total' => $count,
            'from' => $count > 0 ? $start * $limit + 1 : 0,
            'to' => min($count, ($start + 1) * $limit),
            // The legacy "start" parameter counts pages from 0
            'url' => 'userlog-maintenance.php?start=',
        ],
    ])
    ->display();

\RV\Admin\UI\Layout::showFooter();
