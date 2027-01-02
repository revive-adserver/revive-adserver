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

namespace RV\Tests\Unit\RV\Admin\Twig;

use PHPUnit\Framework\Attributes\Group;
use RV\Admin\Twig\EnvironmentFactory;
use RV\Tests\TestCase;
use Twig\Environment;

/**
 * The sidebar icons of layout/_icons.html.twig: the one a menu section sets
 * (an icon name or an image path), or one picked from the page it links to.
 */
#[Group('admin')]
class IconsTest extends TestCase
{
    private Environment $twig;

    protected function setUp(): void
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

    public function testFromTheLink(): void
    {
        $this->assertEquals($this->forItem(null, 'advertiser-index.php'), $this->svg('advertiser'));
        $this->assertEquals($this->forItem(null, 'campaign-banners.php?clientid=1'), $this->svg('banner'));
        // Plugin pages match nothing
        $this->assertEquals($this->forItem(null), $this->svg('dot'));
    }

    public function testIconName(): void
    {
        $this->assertEquals($this->forItem('calendar'), $this->svg('calendar'));
        $this->assertNotEquals($this->svg('calendar'), $this->svg('dot'));

        // The section's icon wins over the one of the link
        $this->assertEquals($this->forItem('calendar', 'advertiser-index.php'), $this->svg('calendar'));

        // Unknown names: the one of the link
        $this->assertEquals($this->forItem('no-such-icon', 'advertiser-index.php'), $this->svg('advertiser'));
    }

    public function testMainTabs(): void
    {
        $forMain = fn (array $item): string => $this->twig->createTemplate(
            "{% import 'layout/_icons.html.twig' as icons %}{{ icons.for_main(item) }}",
        )->render(['item' => $item + ['icon' => null, 'filename' => 'index.php']]);

        // The ids of the standard sections, numeric ones included
        $this->assertEquals($forMain(['id' => 'dashboard']), $this->svg('home'));
        $this->assertEquals($forMain(['id' => '2']), $this->svg('stats'));
        $this->assertEquals($forMain(['id' => 2]), $this->svg('stats'));
        $this->assertEquals($forMain(['id' => 'inventory']), $this->svg('inventory'));

        // The tabs of plugins, unless they set an icon
        $this->assertEquals($forMain(['id' => 'my-plugin']), $this->svg('plugin'));
        $this->assertEquals($forMain(['id' => 'my-plugin', 'icon' => 'calendar']), $this->svg('calendar'));

        foreach (['home', 'stats', 'inventory', 'plugin'] as $icon) {
            $this->assertNotEquals($this->svg($icon), $this->svg('dot'));
        }
    }

    public function testImagePath(): void
    {
        $html = $this->forItem('plugins/test/images/icon.svg');

        $this->assertMatchesRegularExpression('#^<span class="size-4 shrink-0 inline-block" style="[^"]*mask: url\(&\#039;[^"]*/plugins/test/images/icon\.svg&\#039;\) center / contain no-repeat[^"]*" aria-hidden="true"></span>$#', $html);
        $this->assertMatchesRegularExpression('#background-color: currentColor#', $html);

        foreach (['png', 'webp', 'gif'] as $ext) {
            $this->assertMatchesRegularExpression('#<span #', $this->forItem("plugins/test/icon.{$ext}"));
        }
    }

    public function testInvalidImagePaths(): void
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
            $this->assertEquals($this->forItem($path, 'advertiser-index.php'), $this->svg('advertiser'), $path . ': %s');
        }
    }
}
