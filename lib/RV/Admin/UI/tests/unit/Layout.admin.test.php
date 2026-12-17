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

use RV\Admin\UI\Layout;

require_once MAX_PATH . '/lib/OA/Admin/UI.php';
require_once MAX_PATH . '/lib/max/language/Loader.php';

Language_Loader::load('default');

/**
 * Tests what the layout loads for the content of the pages that are not
 * ported, third party plugins' ones included: the legacy scripts, and the
 * stylesheets of the legacy widgets, never the legacy layout's own.
 *
 * @package    RV_Admin
 * @subpackage TestSuite
 */
class Test_RV_Admin_UI_Layout extends UnitTestCase
{
    private array $saved = [];

    public function setUp()
    {
        // The asset groups, global where the admin pages include UI.php
        require MAX_PATH . '/www/admin/assets/minify-init.php';
        $this->saved = [
            'css' => $GLOBALS['MINIFY_CSS_GROUPS'] ?? null,
            'js' => $GLOBALS['MINIFY_JS_GROUPS'] ?? null,
            'conf' => $GLOBALS['_MAX']['CONF'] ?? null,
            'dir' => $GLOBALS['phpAds_TextDirection'] ?? null,
        ];
        // The URLs are built from the admin's web path, which other tests of
        // the layer may have left out of the configuration
        $GLOBALS['_MAX']['CONF'] = array_replace_recursive($GLOBALS['_MAX']['CONF'] ?? [], [
            'webpath' => ['admin' => 'ads.example.com/www/admin'],
            'openads' => ['sslPort' => 443],
        ]);
        $GLOBALS['MINIFY_CSS_GROUPS'] = $MINIFY_CSS_GROUPS;
        $GLOBALS['MINIFY_JS_GROUPS'] = $MINIFY_JS_GROUPS;
    }

    public function tearDown()
    {
        $GLOBALS['MINIFY_CSS_GROUPS'] = $this->saved['css'];
        $GLOBALS['MINIFY_JS_GROUPS'] = $this->saved['js'];
        $GLOBALS['_MAX']['CONF'] = $this->saved['conf'];
        $GLOBALS['phpAds_TextDirection'] = $this->saved['dir'];
    }

    public function testLegacyStylesheets()
    {
        // Without its constructor, which starts the session
        $oUI = (new ReflectionClass(OA_Admin_UI::class))->newInstanceWithoutConstructor();
        $oUI->otherCSSFiles = ['plugins/myPlugin/my.css'];
        $GLOBALS['phpAds_TextDirection'] = 'ltr';

        // One by one: the widgets' stylesheets, then the page's own
        $GLOBALS['_MAX']['CONF']['ui']['combineAssets'] = false;
        $stylesheets = $this->legacyScripts($oUI)['stylesheets'];
        $this->assertEqual(array_map('basename', $stylesheets), ['calendar-openads.css', 'icons.css', 'my.css']);
        $this->assertEqual($stylesheets[2], MAX::constructURL(MAX_URL_ADMIN, 'plugins/myPlugin/my.css'));

        // Combined, the installer's group while installing
        $group = defined('phpAds_installing') ? 'oxp-css-install-' : 'oxp-css-';
        $GLOBALS['_MAX']['CONF']['ui']['combineAssets'] = true;
        $stylesheets = $this->legacyScripts($oUI)['stylesheets'];
        $this->assertEqual($stylesheets[0], OX::assetPath() . '/min.php?g=' . $group . 'ltr');
        $GLOBALS['phpAds_TextDirection'] = 'rtl';
        $this->assertEqual($this->legacyScripts($oUI)['stylesheets'][0], OX::assetPath() . '/min.php?g=' . $group . 'rtl');
    }

    public function testNoLegacyLayoutStylesheets()
    {
        // They styled the whole page: the new layout's would be overridden
        foreach ($GLOBALS['MINIFY_CSS_GROUPS'] as $group => $files) {
            $this->assertEqual($files, ['js/jscalendar/calendar-openads.css', 'css/icons.css'], $group);
            foreach ($files as $file) {
                $this->assertTrue(file_exists(MAX_PATH . '/www/admin/assets/' . $file), $file);
            }
        }
        foreach ($GLOBALS['MINIFY_JS_GROUPS'] as $files) {
            foreach ($files as $file) {
                $this->assertTrue(file_exists(MAX_PATH . '/www/admin/assets/' . $file), $file);
            }
        }
    }

    private function legacyScripts(OA_Admin_UI $oUI): array
    {
        $method = new ReflectionMethod(Layout::class, 'getLegacyScripts');

        return $method->invoke(null, $oUI);
    }
}
