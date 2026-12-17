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

use RV\Admin\Twig\EnvironmentFactory;
use Twig\Environment;

/**
 * The sidebar icons of layout/_icons.html.twig: the one a menu section sets
 * (an icon name or an image path), or one picked from the page it links to.
 */
class Test_RV_Admin_Twig_Icons extends UnitTestCase
{
    private Environment $twig;

    public function setUp()
    {
        $this->twig = EnvironmentFactory::create();
    }

    private function forItem(?string $icon, string $filename = 'plugins/test/index.php'): string
    {
        return $this->twig->createTemplate(
            "{% import 'layout/_icons.html.twig' as icons %}{{ icons.for_item(item) }}",
        )->render(['item' => ['icon' => $icon, 'filename' => $filename]]);
    }

    private function svg(string $name): string
    {
        return $this->twig->createTemplate(
            "{% import 'layout/_icons.html.twig' as icons %}{{ icons.svg(name) }}",
        )->render(['name' => $name]);
    }

    public function testFromTheLink()
    {
        $this->assertEqual($this->forItem(null, 'advertiser-index.php'), $this->svg('advertiser'));
        $this->assertEqual($this->forItem(null, 'campaign-banners.php?clientid=1'), $this->svg('banner'));
        // Plugin pages match nothing
        $this->assertEqual($this->forItem(null), $this->svg('dot'));
    }

    public function testIconName()
    {
        $this->assertEqual($this->forItem('calendar'), $this->svg('calendar'));
        $this->assertNotEqual($this->svg('calendar'), $this->svg('dot'));

        // The section's icon wins over the one of the link
        $this->assertEqual($this->forItem('calendar', 'advertiser-index.php'), $this->svg('calendar'));

        // Unknown names: the one of the link
        $this->assertEqual($this->forItem('no-such-icon', 'advertiser-index.php'), $this->svg('advertiser'));
    }

    public function testMainTabs()
    {
        $forMain = fn(array $item): string => $this->twig->createTemplate(
            "{% import 'layout/_icons.html.twig' as icons %}{{ icons.for_main(item) }}",
        )->render(['item' => $item + ['icon' => null, 'filename' => 'index.php']]);

        // The ids of the standard sections, numeric ones included
        $this->assertEqual($forMain(['id' => 'dashboard']), $this->svg('home'));
        $this->assertEqual($forMain(['id' => '2']), $this->svg('stats'));
        $this->assertEqual($forMain(['id' => 2]), $this->svg('stats'));
        $this->assertEqual($forMain(['id' => 'inventory']), $this->svg('inventory'));

        // The tabs of plugins, unless they set an icon
        $this->assertEqual($forMain(['id' => 'my-plugin']), $this->svg('plugin'));
        $this->assertEqual($forMain(['id' => 'my-plugin', 'icon' => 'calendar']), $this->svg('calendar'));

        foreach (['home', 'stats', 'inventory', 'plugin'] as $icon) {
            $this->assertNotEqual($this->svg($icon), $this->svg('dot'));
        }
    }

    public function testImagePath()
    {
        $html = $this->forItem('plugins/test/images/icon.svg');

        $this->assertPattern('#^<span class="size-4 shrink-0 inline-block" style="[^"]*mask: url\(&\#039;[^"]*/plugins/test/images/icon\.svg&\#039;\) center / contain no-repeat[^"]*" aria-hidden="true"></span>$#', $html);
        $this->assertPattern('#background-color: currentColor#', $html);

        foreach (['png', 'webp', 'gif'] as $ext) {
            $this->assertPattern('#<span #', $this->forItem("plugins/test/icon.{$ext}"));
        }
    }

    public function testInvalidImagePaths()
    {
        $aPaths = [
            '../../etc/icon.svg',
            'plugins/test/../../icon.svg',
            '/plugins/test/icon.svg',
            'https://example.com/icon.svg',
            'javascript:alert(1)',
            'plugins/test/icon.svg?x=1',
            "plugins/test/icon.svg') ; background: url('x.svg",
            'plugins/test/icon.html',
            'plugins/test/icon',
        ];

        // Ignored: the icon of the link
        foreach ($aPaths as $path) {
            $this->assertEqual($this->forItem($path, 'advertiser-index.php'), $this->svg('advertiser'), $path . ': %s');
        }
    }
}
