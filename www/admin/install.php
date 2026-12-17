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

global $installing;
$installing = true;
define('phpAds_installing', true);


require_once '../../init.php';

(new \RV\Admin\Install\WebInstaller())->run();
