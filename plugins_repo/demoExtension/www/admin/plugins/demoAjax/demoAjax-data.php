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

/**
 * Ajax demo: the data asked for by demoAjax-index.php, as JSON.
 * Only reads, so a GET without token; logged in administrators only.
 */

require_once '../../../../init.php';
require_once '../../config.php';

OA_Permission::enforceAccount(OA_ACCOUNT_ADMIN);

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

echo json_encode([
    'message' => 'Hello World! ' . random_int(1, 100),
    'detail' => 'A JSON reply can update several parts of the page: ' . random_int(1, 100),
], JSON_THROW_ON_ERROR);
