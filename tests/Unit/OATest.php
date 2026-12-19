<?php

/*
+---------------------------------------------------------------------------+
| Revive Adserver                                                           |
| https://www.revive-adserver.com                                           |
|                                                                           |
| Copyright: See the COPYRIGHT.txt file.                                    |
| License: GPLv2 or later, see the LICENSE.txt file.                        |
+---------------------------------------------------------------------------+
*/

namespace RV\Tests\Unit;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use OA;

require_once MAX_PATH . '/lib/OA.php';
/**
 * A class for testing the OA class.
 *
 * @package    OpenX
 * @subpackage TestSuite
 */
#[Group('lib')]
class OATest extends TestCase
{
    public function testDebugFileLogIsNotHtmlEncoded(): void
    {
        $aConf = &$GLOBALS['_MAX']['CONF'];
        $aLogConf = $aConf['log'];
        $logFile = MAX_PATH . '/var/test-oa-debug.log';
        @unlink($logFile);

        $aConf['log']['enabled'] = true;
        $aConf['log']['type'] = 'file';
        $aConf['log']['name'] = basename($logFile);
        $aConf['log']['priority'] = PEAR_LOG_DEBUG;
        $aConf['log']['methodNames'] = false;
        $aConf['log']['lineNumbers'] = true;

        try {
            OA::debug('Message with "quotes" & <brackets>');
        } finally {
            $aConf['log'] = $aLogConf;
        }

        $log = (string) @file_get_contents($logFile);
        @unlink($logFile);

        $this->assertTrue(str_contains($log, 'Message with "quotes" & <brackets>'));
        $this->assertTrue(str_contains($log, ' of "' . __FILE__ . '"'));
        $this->assertFalse(str_contains($log, '&quot;'));
    }
}
