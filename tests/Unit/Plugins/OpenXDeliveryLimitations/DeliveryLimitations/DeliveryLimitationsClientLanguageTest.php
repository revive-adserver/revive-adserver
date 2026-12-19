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
 * A class for testing the Plugins_DeliveryLimitations_Client_Language class.
 *
 * @package    OpenXPlugin
 * @subpackage TestSuite
 */
#[Group('plg')]
// The integration tests install the plugin, so its code must not be loaded
// in the main process: it is required in setUp(), which only runs in the
// separate process
#[RunTestsInSeparateProcesses]
class DeliveryLimitationsClientLanguageTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        Language_Loader::load();
    }
    private $langSave;

    protected function setUp(): void
    {
        require_once MAX_PATH . '/plugins_repo/openXDeliveryLimitations/plugins/deliveryLimitations/Client/Language.delivery.php';

        $this->langSave = $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? null;
    }

    protected function tearDown(): void
    {
        if (null !== $this->langSave) {
            $_SERVER['HTTP_ACCEPT_LANGUAGE'] = $this->langSave;
        }
    }

    public function testMAX_checkClient_Language(): void
    {
        $this->assertTrue((bool) MAX_checkClient_Language('en', '=~', ['language' => 'en']));
        $this->assertFalse((bool) MAX_checkClient_Language('en', '!~', ['language' => 'en']));
        $this->assertTrue((bool) MAX_checkClient_Language('en,pl,fr,de', '=~', ['language' => 'en']));
        $this->assertTrue((bool) MAX_checkClient_Language('en,pl,fr,de', '=~', ['language' => 'jp,en']));
        $this->assertTrue((bool) MAX_checkClient_Language('en,pl,fr,de', '=~', ['language' => 'jp,en-us']));
        $this->assertFalse((bool) MAX_checkClient_Language('en,pl,fr,de', '=~', ['language' => 'jp,it-it']));
        $this->assertFalse((bool) MAX_checkClient_Language('en-us,pl,fr,de', '=~', ['language' => 'jp,en']));
        $this->assertTrue((bool) MAX_checkClient_Language('en', '=~', ['language' => 'jp,en']));

        $_SERVER['HTTP_ACCEPT_LANGUAGE'] = 'en-us,en,pl';
        $this->assertFalse((bool) MAX_checkClient_Language('af', '=~'));
        $this->assertTrue((bool) MAX_checkClient_Language('af,pl', '=~'));
    }
}
