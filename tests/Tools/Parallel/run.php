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
 * Runs the PHPUnit tests in parallel shards: see Runner, or --help.
 */

require dirname(__DIR__, 3) . '/lib/vendor/autoload.php';

exit((new RV\Tests\Tools\Parallel\Runner())->run($argv));
