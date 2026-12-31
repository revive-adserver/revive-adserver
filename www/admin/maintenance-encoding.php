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
require_once MAX_PATH . '/lib/OA/DB/Charset.php';

// Security check
OA_Permission::enforceAccount(OA_ACCOUNT_ADMIN);

/*-------------------------------------------------------*/
/* Main code                                             */
/*-------------------------------------------------------*/

$oDbh = OA_DB::singleton();
$oCharset = OA_DB_Charset::factory($oDbh);

$aTables = $oCharset->getTablesCharset();
$connection = (string) $oCharset->getClientCharset();

$aCheck = $oCharset->checkData();

$aNotice = match ($aCheck['status']) {
    OA_DB_Charset::DATA_OK => ['type' => 'success', 'html' => $GLOBALS['strEncodingDataOK']],
    OA_DB_Charset::DATA_WRONG => ['type' => 'error', 'html' => sprintf($GLOBALS['strEncodingDataWrong'], htmlspecialchars((string) $aCheck['suggestion']))],
    OA_DB_Charset::DATA_MIXED => ['type' => 'warning', 'html' => $GLOBALS['strEncodingDataMixed']],
    // Nothing to look at, just compare the charsets
    default => null !== $aTables && OA_DB_Charset::isMatching($connection, $aTables['charset'])
        ? ['type' => 'success', 'html' => $GLOBALS['strEncodingMatch']]
        : ['type' => 'warning', 'html' => $GLOBALS['strEncodingMismatch']],
};

/*-------------------------------------------------------*/
/* HTML framework                                        */
/*-------------------------------------------------------*/

phpAds_MaintenanceHeader('encoding');

(new \RV\Admin\Template('maintenance/encoding.html.twig'))
    ->assign([
        'notice' => $aNotice,
        'intro' => [$GLOBALS['strEncodingCheckExplanation']],
        'tables' => $aTables,
        'configuration' => $GLOBALS['_MAX']['CONF']['databaseCharset']['clientCharset'] ?? '',
        'connection' => $connection,
        // PostgreSQL returns an error, rather than names that are not displayed properly
        'samples' => $aCheck['samples'] || OA_DB_Charset::DATA_NONE === $aCheck['status'] ? $aCheck['samples'] : null,
    ])
    ->display();

\RV\Admin\UI\Layout::showFooter();
