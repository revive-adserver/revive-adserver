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

// Set translation strings
$GLOBALS['strDeliveryEngine'] = "מנוע הפצה";
$GLOBALS['strMaintenance'] = "תחזוקה";
$GLOBALS['strAdministrator'] = "אחראי";

// Audit
$GLOBALS['strDelete'] = "מחק";
$GLOBALS['strAdvertiser'] = "מפרסם";
$GLOBALS['strPublisher'] = "אתר אינטרנט";
$GLOBALS['strCampaign'] = "קמפיין";
$GLOBALS['strZone'] = "איזור";
$GLOBALS['strType'] = "סוג";
$GLOBALS['strAction'] = "פעולה";
$GLOBALS['strValue'] = "ערך";

if (!isset($GLOBALS['strUserlog'])) {
    $GLOBALS['strUserlog'] = [];
}

// Audit trail and maintenance log pages
