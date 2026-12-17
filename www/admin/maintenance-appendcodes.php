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
require_once MAX_PATH . '/www/admin/lib-maintenance.inc.php';

// Security check
OA_Permission::enforceAccount(OA_ACCOUNT_ADMIN);

phpAds_MaintenanceHeader('appendcodes');

(new \RV\Admin\Template('maintenance/page.html.twig'))
    ->assign([
        'intro' => [$strAppendCodesDesc],
        'actions' => [['url' => 'maintenance-appendcode-check.php', 'label' => $strCheckAppendCodes]],
    ])
    ->display();

\RV\Admin\UI\Layout::showFooter();
