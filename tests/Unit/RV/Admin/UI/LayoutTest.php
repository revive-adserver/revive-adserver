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

namespace RV\Tests\Unit\RV\Admin\UI;

use Language_Loader;
use MAX;
use OA_Admin_UI;
use OX;
use PHPUnit\Framework\Attributes\Group;
use ReflectionClass;
use ReflectionClassConstant;
use ReflectionMethod;
use ReflectionProperty;
use RV\Admin\Template;
use RV\Admin\UI\Layout;
use RV\Tests\TestCase;

require_once MAX_PATH . '/lib/OA/Admin/UI.php';
require_once MAX_PATH . '/lib/max/language/Loader.php';
/**
 * Tests what the layout loads for the content of the pages that are not
 * ported, third party plugins' ones included: the legacy scripts, and the
 * stylesheets of the legacy widgets, never the legacy layout's own. Also the
 * custom header and footer files of the User Interface settings, the menu of
 * small screens, the collapsed sidebar, and the queued messages.
 *
 * @package    RV_Admin
 * @subpackage TestSuite
 */
#[Group('admin')]
class LayoutTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        Language_Loader::load('default');
    }
    private array $saved = [];

    protected function setUp(): void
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

    protected function tearDown(): void
    {
        $GLOBALS['MINIFY_CSS_GROUPS'] = $this->saved['css'];
        $GLOBALS['MINIFY_JS_GROUPS'] = $this->saved['js'];
        $GLOBALS['_MAX']['CONF'] = $this->saved['conf'];
        $GLOBALS['phpAds_TextDirection'] = $this->saved['dir'];
    }

    public function testLegacyStylesheets(): void
    {
        // Without its constructor, which starts the session
        $oUI = (new ReflectionClass(OA_Admin_UI::class))->newInstanceWithoutConstructor();
        $oUI->otherCSSFiles = ['plugins/myPlugin/my.css'];
        $GLOBALS['phpAds_TextDirection'] = 'ltr';

        // One by one: the widgets' stylesheets, then the page's own
        $GLOBALS['_MAX']['CONF']['ui']['combineAssets'] = false;
        $stylesheets = $this->legacyScripts($oUI)['stylesheets'];
        $this->assertEquals(['calendar-openads.css', 'icons.css', 'my.css'], array_map(basename(...), $stylesheets));
        $this->assertEquals($stylesheets[2], MAX::constructURL(MAX_URL_ADMIN, 'plugins/myPlugin/my.css'));

        // Combined, the installer's group while installing
        $group = defined('phpAds_installing') ? 'oxp-css-install-' : 'oxp-css-';
        $GLOBALS['_MAX']['CONF']['ui']['combineAssets'] = true;
        $stylesheets = $this->legacyScripts($oUI)['stylesheets'];
        $this->assertEquals($stylesheets[0], OX::assetPath() . '/min.php?g=' . $group . 'ltr');
        $GLOBALS['phpAds_TextDirection'] = 'rtl';
        $this->assertEquals($this->legacyScripts($oUI)['stylesheets'][0], OX::assetPath() . '/min.php?g=' . $group . 'rtl');
    }

    public function testNoLegacyLayoutStylesheets(): void
    {
        // They styled the whole page: the new layout's would be overridden
        foreach ($GLOBALS['MINIFY_CSS_GROUPS'] as $group => $files) {
            $this->assertEquals(['js/jscalendar/calendar-openads.css', 'css/icons.css'], $files, $group);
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

    public function testCustomHeader(): void
    {
        // Before the layout's own header, and not escaped
        foreach ([Layout::LAYOUT_APP => '<header', Layout::LAYOUT_MINIMAL => '<main'] as $layout => $start) {
            $html = $this->render($layout, '<p id="custom">Custom & header</p>');
            $this->assertTrue(strpos($html, '<p id="custom">Custom & header</p>') < strpos($html, $start), $layout);
            $this->assertMatchesRegularExpression('#<p id="custom">Custom & header</p>#', $html);
            $this->assertDoesNotMatchRegularExpression('#id="custom"#', $this->render($layout, ''));
        }
    }

    public function testCustomFooter(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'rv');
        file_put_contents($file, '<?php echo "Custom ", 6 * 7, " & footer"; ?>');
        $marker = (new ReflectionClassConstant(Layout::class, 'FOOTER_MARKER'))->getValue();

        foreach ([Layout::LAYOUT_APP, Layout::LAYOUT_MINIMAL] as $layout) {
            $footer = explode('CONTENT', $this->render($layout, ''), 2)[1];
            $this->assertEquals(substr_count($footer, $marker), 1, $layout);

            $GLOBALS['_MAX']['CONF']['ui']['footerFilePath'] = $file;
            $this->assertEquals($this->showFooter($footer), str_replace($marker, 'Custom 42 & footer', $footer));

            $GLOBALS['_MAX']['CONF']['ui']['footerFilePath'] = '';
            $this->assertEquals($this->showFooter($footer), str_replace($marker, '', $footer));
        }

        // The installer has no place for it: the file must not run
        file_put_contents($file, '<?php $GLOBALS["rvFooterRan"] = true; ?>');
        $GLOBALS['_MAX']['CONF']['ui']['footerFilePath'] = $file;
        $this->assertEquals($this->showFooter('</main>'), '</main>');
        $this->assertFalse(isset($GLOBALS['rvFooterRan']));

        unlink($file);
    }

    public function testSmallScreenMenu(): void
    {
        $tab = fn (string $id, bool $selected): array => ['id' => $id, 'icon' => null, 'title' => "tab-{$id}", 'filename' => "{$id}.php", 'selected' => $selected];
        $page = ['icon' => null, 'title' => 'page-1', 'filename' => 'page-1.php', 'first' => true, 'selected' => true];
        $nav = ['user' => [], 'left_sub' => [], 'section' => []];

        // Home has no sidebar, but small screens need the main tabs
        $html = $this->render(Layout::LAYOUT_APP, '', [
            'show_sidebar' => false,
            'show_main_navigation' => true,
            'nav' => $nav + ['main' => [$tab('dashboard', true), $tab('inventory', false)], 'left' => []],
        ]);
        $this->assertMatchesRegularExpression('#<label for="rv-nav" class="rv-nav-button #', $html);
        $this->assertMatchesRegularExpression('#<input id="rv-nav"#', $html);
        $this->assertMatchesRegularExpression('#class="drawer-side z-20 lg:hidden"#', $html);
        $this->assertEquals(substr_count($html, 'tab-inventory'), 2);

        // The pages of a section: under its tab, and in the sidebar of wide screens
        $html = $this->render(Layout::LAYOUT_APP, '', [
            'show_sidebar' => true,
            'show_main_navigation' => true,
            'nav' => $nav + ['main' => [$tab('dashboard', false), $tab('inventory', true)], 'left' => [$page]],
        ]);
        $this->assertMatchesRegularExpression('#class="drawer-side z-20"#', $html);
        $this->assertMatchesRegularExpression('#tab-inventory</a>\s*<ul>\s*<li>\s*<a href="[^"]*page-1\.php"#', $html);
        $this->assertEquals(substr_count($html, 'page-1.php'), 2);

        // The sections of the user menu have no tab: their pages are there once
        $html = $this->render(Layout::LAYOUT_APP, '', [
            'show_sidebar' => true,
            'show_main_navigation' => true,
            'nav' => $nav + ['main' => [$tab('inventory', false)], 'left' => [$page]],
        ]);
        $this->assertEquals(substr_count($html, 'page-1.php'), 1);

        // Nothing to open
        $html = $this->render(Layout::LAYOUT_APP, '', ['show_sidebar' => false, 'show_main_navigation' => false]);
        $this->assertDoesNotMatchRegularExpression('#rv-nav"#', $html);
    }

    public function testCustomLogo(): void
    {
        // Turned white on the dark theme, unless it has a background for sure
        foreach ([
            'logo.svg' => true,
            'https://example.com/logo.png?v=1' => true,
            'https://example.com/jpg/logo.svg' => true,
            'logo.jpg' => false,
            'https://example.com/logo.JPEG?v=1' => false,
        ] as $logo => $white) {
            $branding = Layout::getBranding(['logoFilePath' => $logo]);
            foreach ([Layout::LAYOUT_APP, Layout::LAYOUT_MINIMAL, Layout::LAYOUT_INSTALL] as $layout) {
                $html = $this->render($layout, '', ['branding' => $branding]);
                $this->assertEquals(preg_match('#<img class="(rv-logo )?max-h-[^>]* src="[^"]*logo\.#i', $html, $match), 1, $logo);
                $this->assertEquals(isset($match[1]), $white, $logo);
            }
        }
    }

    public function testThemeSwitch(): void
    {
        // The theme kept in the cookie is the one checked in every switch, the user menu's included
        foreach (['light' => 'light', 'dark' => 'dark', 'other' => 'system', '' => 'system'] as $cookie => $checked) {
            $_COOKIE['rv_theme'] = $cookie;
            foreach ([Layout::LAYOUT_APP, Layout::LAYOUT_MINIMAL, Layout::LAYOUT_INSTALL] as $layout) {
                // The app layout has it in the user menu
                $html = $this->render($layout, '', ['user' => ['username' => 'admin']]);
                preg_match_all('#aria-checked="true"[^>]* data-rv-theme="(\w+)"#', $html, $match);
                $this->assertEquals($match[1], [$checked], "{$layout}: {$cookie}");
            }
        }
        unset($_COOKIE['rv_theme']);
    }

    public function testCollapsedSidebar(): void
    {
        $sub = ['title' => 'sub-1', 'filename' => 'sub-1.php', 'selected' => true];
        $page = ['icon' => null, 'title' => 'page-1', 'filename' => 'page-1.php', 'first' => true, 'selected' => true];
        $variables = [
            'show_sidebar' => true,
            'show_main_navigation' => true,
            'nav' => ['main' => [], 'user' => [], 'left' => [$page], 'left_sub' => [$sub], 'section' => []],
            'messages' => ['queue' => [], 'notifications' => [['type' => 'warning', 'text' => 'Do <a href="x.php">this</a>']]],
        ];

        $html = $this->render(Layout::LAYOUT_APP, '', $variables + ['sidebar_collapsed' => false]);
        $this->assertDoesNotMatchRegularExpression('#class="[^"]*rv-rail"#', $html);
        $this->assertMatchesRegularExpression('#data-rv-sidebar [^>]*aria-expanded="true"#', $html);
        $this->assertDoesNotMatchRegularExpression('#class="rv-notice [^>]*tabindex#', $html);

        $html = $this->render(Layout::LAYOUT_APP, '', $variables + ['sidebar_collapsed' => true]);
        $this->assertMatchesRegularExpression('#class="drawer lg:drawer-open rv-drawer rv-rail"#', $html);
        $this->assertMatchesRegularExpression('#data-rv-sidebar [^>]*aria-expanded="false"#', $html);

        // What pops out: the name of the page, its sub-pages, and the markup of plugins as it is
        $this->assertMatchesRegularExpression('#<span class="rv-nav-label">page-1</span>#', $html);
        $this->assertMatchesRegularExpression('#<li class="rv-rail-only menu-title">page-1</li>\s*<li><a href="[^"]*sub-1\.php"#', $html);
        $this->assertMatchesRegularExpression('#class="rv-notice [^>]*tabindex="0"#', $html);
        $this->assertMatchesRegularExpression('#class="rv-notice-text [^>]*>Do <a href="x\.php">this</a></div>#', $html);
    }

    public function testQueuedMessages(): void
    {
        $method = new ReflectionMethod(Layout::class, 'limitConfirmations');
        $timeout = (new ReflectionClassConstant(Layout::class, 'CONFIRMATION_TIMEOUT'))->getValue();
        $queue = $method->invoke(null, [
            ['type' => 'confirm', 'timeout' => 0, 'text' => 'Saved <a href="x.php">it</a>'],
            ['type' => 'confirm', 'timeout' => 2000, 'text' => 'b'],
            ['type' => 'warning', 'timeout' => 0, 'text' => 'c'],
            ['type' => 'error', 'timeout' => 0, 'text' => 'd'],
            ['type' => 'info', 'timeout' => null, 'text' => 'e'],
        ]);
        $this->assertSame(array_column($queue, 'timeout'), [$timeout, 2000, 0, 0, null]);

        [$lasting, $toasts] = (new ReflectionMethod(Layout::class, 'splitByTimeout'))->invoke(null, $queue);
        $this->assertSame(array_column($lasting, 'type'), ['warning', 'error', 'info']);

        $html = $this->render(Layout::LAYOUT_APP, '', ['messages' => ['queue' => $toasts, 'notifications' => []]]);
        $this->assertEquals(substr_count($html, 'data-rv-toast '), 2);
        $this->assertMatchesRegularExpression('#data-rv-timeout="' . $timeout . '">.*?<span>Saved <a href="x\.php">it</a></span>#s', $html);
    }

    private function render(string $layout, string $customHeader, array $variables = []): string
    {
        $tpl = new Template($layout);
        $tpl->assign($variables + [
            'content_marker' => 'CONTENT',
            'custom_header' => $customHeader,
            'footer_marker' => (new ReflectionClassConstant(Layout::class, 'FOOTER_MARKER'))->getValue(),
            'branding' => Layout::getBranding([]),
            'sidebar_collapsed' => false,
            'nav' => ['main' => [], 'user' => [], 'left' => [], 'left_sub' => [], 'section' => []],
            'messages' => ['queue' => [], 'notifications' => []],
        ]);

        return $tpl->render();
    }

    private function showFooter(string $footer): string
    {
        $GLOBALS['_MAX']['CONF']['ui']['gzipCompression'] = false;
        (new ReflectionProperty(Layout::class, 'footer'))->setValue(null, $footer);

        ob_start();
        Layout::showFooter();

        return ob_get_clean();
    }

    private function legacyScripts(OA_Admin_UI $oUI): array
    {
        $method = new ReflectionMethod(Layout::class, 'getLegacyScripts');

        return $method->invoke(null, $oUI);
    }
}
