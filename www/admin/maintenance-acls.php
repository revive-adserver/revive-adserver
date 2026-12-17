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

require_once '../../init.php';

require_once MAX_PATH . '/www/admin/config.php';
require_once MAX_PATH . '/www/admin/lib-maintenance.inc.php';

OA_Permission::enforceAccount(OA_ACCOUNT_ADMIN);

phpAds_MaintenanceHeader('acls');

(new \RV\Admin\Template('maintenance/page.html.twig'))
    ->assign([
        'intro' => [$GLOBALS['strDeliveryEngineDisagreeNotice']],
        'actions' => [['url' => 'maintenance-acl-check.php', 'label' => $GLOBALS['strCheckACLs']]],
    ])
    ->display();

\RV\Admin\UI\Layout::showFooter();
