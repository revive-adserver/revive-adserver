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

namespace RV\Tests\Unit\Plugins\OpenXDeliveryLimitations\DeliveryLimitations;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use RV\Tests\TestCase;
use Language_Loader;

require_once MAX_PATH . '/lib/max/Plugin.php';
/**
 * A class for testing the Plugins_DeliveryLimitations_Client_Ip class.
 *
 * @package    OpenXPlugin
 * @subpackage TestSuite
 */
#[Group('plg')]
// The integration tests install the plugin, so its code must not be loaded
// in the main process: it is required in setUp(), which only runs in the
// separate process
#[RunTestsInSeparateProcesses]
class DeliveryLimitationsClientIpTest extends TestCase
{
    protected function setUp(): void
    {
        require_once MAX_PATH . '/plugins_repo/openXDeliveryLimitations/plugins/deliveryLimitations/Client/Ip.delivery.php';
    }

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        Language_Loader::load();
    }
    public function testMAX_checkClient_Ip(): void
    {
        $_SERVER['REMOTE_ADDR'] = '150.254.149.189';

        // Test sta
        $this->assertTrue((bool) MAX_checkClient_Ip('150.254.149.189', '=='));
        $this->assertFalse((bool) MAX_checkClient_Ip('150.254.149.190', '=='));
        $this->assertTrue((bool) MAX_checkClient_Ip('150.254.149.189', '=='));
        $this->assertTrue((bool) MAX_checkClient_Ip('150.254.149.190', '!='));
        $this->assertTrue((bool) MAX_checkClient_Ip('150.254.149.*', '=='));
        $this->assertFalse((bool) MAX_checkClient_Ip('150.254.148.*', '=='));
        $this->assertFalse((bool) MAX_checkClient_Ip('150.254.149.*', '!='));
        $this->assertTrue((bool) MAX_checkClient_Ip('150.254.148.*', '!='));

        // Test netmasks
        $this->assertTrue((bool) MAX_checkClient_Ip('150.254.149.189/255.255.255.255', '=='));
        $this->assertFalse((bool) MAX_checkClient_Ip('150.254.149.190/255.255.255.255', '=='));
        $this->assertTrue((bool) MAX_checkClient_Ip('150.254.149.0/255.255.255.0', '=='));
        $this->assertFalse((bool) MAX_checkClient_Ip('150.254.149.0/255.255.255.0', '!='));
        $this->assertTrue((bool) MAX_checkClient_Ip('150.254.0.0/255.255.0.0', '=='));
        $this->assertFalse((bool) MAX_checkClient_Ip('150.253.0.0/255.255.0.0', '=='));
        $this->assertFalse((bool) MAX_checkClient_Ip('150.254.0.0/255.255.0.0', '!='));
        $this->assertTrue((bool) MAX_checkClient_Ip('150.253.0.0/255.255.0.0', '!='));
    }
}
