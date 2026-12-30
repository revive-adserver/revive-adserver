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

// Interstitials were removed in Revive Adserver 7.0: the tags still on websites
// get an empty script instead of an error
header('Content-Type: application/x-javascript');
header('Cache-Control: public, max-age=86400');
