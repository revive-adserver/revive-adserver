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
$GLOBALS['strMaintenance'] = "Поддръжка";

// Audit
$GLOBALS['strDeleted'] = "Изтрий";
$GLOBALS['strDelete'] = "Изтриване";
$GLOBALS['strAdvertiser'] = "Рекламодател";
$GLOBALS['strPublisher'] = "Уебсайт";
$GLOBALS['strCampaign'] = "Кампания";
$GLOBALS['strZone'] = "Зона";
$GLOBALS['strAction'] = "Действие";

if (!isset($GLOBALS['strUserlog'])) {
    $GLOBALS['strUserlog'] = [];
}

// Audit trail and maintenance log pages
