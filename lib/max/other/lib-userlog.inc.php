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

// Define usertypes
define("phpAds_userDeliveryEngine", 1);
define("phpAds_userMaintenance", 2);
define("phpAds_userAdministrator", 3);
define("phpAds_userAdvertiser", 4);
define("phpAds_userPublisher", 5);

// Define actions
define("phpAds_actionAdvertiserReportMailed", 0);
define("phpAds_actionPublisherReportMailed", 1);
define("phpAds_actionWarningMailed", 2);
define("phpAds_actionDeactivationMailed", 3);
define("phpAds_actionActivationMailed", 4);
define("phpAds_actionPriorityCalculation", 10);
define("phpAds_actionPriorityAutoTargeting", 11);
define("phpAds_actionDeactiveCampaign", 20);
define("phpAds_actionActiveCampaign", 21);
define("phpAds_actionAutoClean", 30);
define("phpAds_actionBatchStatistics", 40);

$GLOBALS['phpAds_Usertype'] = 0;

/*-------------------------------------------------------*/
/* Add an entry to the userlog                           */
/*-------------------------------------------------------*/

function phpAds_userlogAdd($action, $object, $details = '')
{
    $oDbh = OA_DB::singleton();
    $conf = $GLOBALS['_MAX']['CONF'];
    global $phpAds_Usertype;
    if ($phpAds_Usertype != 0) {
        $usertype = $phpAds_Usertype;
        $userid = 0;
    } else {
        $usertype = phpAds_userAdministrator;
        $userid = 0;
    }
    $now = strtotime(OA::getNow());
    $query = "
        INSERT INTO
            " . $oDbh->quoteIdentifier($conf['table']['prefix'] . $conf['table']['userlog'], true) . "
            (
                timestamp,
                usertype,
                userid,
                action,
                object,
                details
            )
        VALUES
            (
                " . $oDbh->quote($now, 'integer') . ",
                " . $oDbh->quote($usertype, 'integer') . ",
                " . $oDbh->quote($userid, 'integer') . ",
                " . $oDbh->quote($action, 'integer') . ",
                " . $oDbh->quote($object, 'integer') . ",
                " . $oDbh->quote($details, 'text') . "
            )";
    $res = $oDbh->exec($query);
    if (PEAR::isError($res)) {
        return $res;
    }
    return true;
}

function phpAds_userlogSetUser($usertype)
{
    global $phpAds_Usertype;
    $phpAds_Usertype = $usertype;
}

/**
 * An entry of the maintenance log, for userlog/maintenance*.html.twig.
 *
 * @param array $row A row of the userlog table
 *
 * @return array{userlogid: int, date: string, user: string, user_icon: string, action: string, details: string}
 */
function phpAds_UserlogEntry($row)
{
    [$user, $icon] = match ((int) $row['usertype']) {
        phpAds_userDeliveryEngine => [$GLOBALS['strDeliveryEngine'], 'code'],
        phpAds_userMaintenance => [$GLOBALS['strMaintenance'], 'wrench'],
        phpAds_userAdministrator => [$GLOBALS['strAdministrator'], 'user'],
        default => ['', ''],
    };

    return [
        'userlogid' => (int) $row['userlogid'],
        // The admin pages run in the user's time zone
        'date' => RV_Admin_DateTimeFormat::formatLocalDateTime(date('Y-m-d H:i:s', (int) $row['timestamp'])),
        'user' => $user,
        'user_icon' => $icon,
        'action' => str_replace('{id}', (string) $row['object'], (string) ($GLOBALS['strUserlog'][$row['action']] ?? '')),
        'details' => (string) $row['details'],
    ];
}

/**
 * The header of the user log pages: for the administrator, the audit trail
 * and the maintenance log are items of the "User log" section.
 *
 * @param string  $subSection "index" (audit trail) or "maintenance"
 * @param ?string $title      The page title, the section's by default
 */
function phpAds_UserlogHeader($subSection, $title = null)
{
    require_once MAX_PATH . '/lib/max/language/Loader.php';
    Language_Loader::load('userlog');

    $ID = OA_Permission::isAccount(OA_ACCOUNT_ADMIN) ? "userlog-{$subSection}" : 'userlog-index';
    $title ??= 'maintenance' === $subSection ? $GLOBALS['strMaintenanceLog'] : $GLOBALS['strAuditTrail'];

    \RV\Admin\UI\Layout::showHeader($ID, new OA_Admin_UI_Model_PageHeaderModel($title));
}
