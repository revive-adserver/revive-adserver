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

declare(strict_types=1);

namespace RV\Tests\Unit\RV\Admin\UI;

use Language_Loader;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use RV\Admin\Twig\EnvironmentFactory;
use RV\Admin\UI\Pager;
use RV\Tests\TestCase;

require_once MAX_PATH . '/lib/max/language/Loader.php';
// Constants used by the userlog translations
require_once MAX_PATH . '/lib/max/other/lib-userlog.inc.php';

#[Group('admin')]
class PagerTest extends TestCase
{
    private array $get;
    private array $request;
    private string $scriptName;

    protected function setUp(): void
    {
        $this->get = $_GET;
        $this->request = $_REQUEST;
        $this->scriptName = $_SERVER['SCRIPT_NAME'];

        $_GET = $_REQUEST = [];
        $_SERVER['SCRIPT_NAME'] = '/www/admin/website-index.php';

        Language_Loader::load();
        Language_Loader::load('userlog');
    }

    protected function tearDown(): void
    {
        $_GET = $this->get;
        $_REQUEST = $this->request;
        $_SERVER['SCRIPT_NAME'] = $this->scriptName;
    }

    /** @return iterable<string, array{int, mixed, list<int>}> */
    public static function pages(): iterable
    {
        // Items, "p" parameter => page, pages, from, to, first, last
        yield 'no items' => [0, null, [1, 0, 0, 0, 1, 0]];
        yield 'one page' => [10, null, [1, 1, 1, 10, 1, 1]];
        yield 'first page' => [11, null, [1, 2, 1, 10, 1, 2]];
        yield 'last page' => [11, '2', [2, 2, 11, 11, 1, 2]];
        yield 'after the last page' => [11, '9', [2, 2, 11, 11, 1, 2]];
        yield 'before the first page' => [11, '-1', [1, 2, 1, 10, 1, 2]];
        yield 'not a number' => [11, 'foo', [1, 2, 1, 10, 1, 2]];
        yield 'an array' => [11, ['2'], [1, 2, 1, 10, 1, 2]];
        yield 'near the first page' => [200, '2', [2, 20, 11, 20, 1, 5]];
        yield 'in the middle' => [200, '10', [10, 20, 91, 100, 8, 12]];
        yield 'near the last page' => [200, '19', [19, 20, 181, 190, 16, 20]];
    }

    #[DataProvider('pages')]
    public function testPages(int $total, mixed $p, array $expected): void
    {
        $_REQUEST['p'] = $p;
        $pager = new Pager($total, 10, delta: 2);

        $this->assertSame($expected, [$pager->page, $pager->pages, $pager->from, $pager->to, $pager->first, $pager->last]);
    }

    public function testTheGivenPageComesBeforeTheOneInTheRequest(): void
    {
        $_REQUEST['p'] = '2';

        $this->assertSame(3, (new Pager(50, 10, 3))->page);
        $this->assertSame(2, (new Pager(50, 10, 0))->page);
    }

    public function testSlice(): void
    {
        $items = ['a' => 1, 'b' => 2, 7 => 3, 'd' => 4, 9 => 5];

        $this->assertSame(['a' => 1, 'b' => 2], (new Pager(5, 2))->slice($items));
        $this->assertSame([7 => 3, 'd' => 4], (new Pager(5, 2, 2))->slice($items));
        $this->assertSame([9 => 5], (new Pager(5, 2, 3))->slice($items));
        $this->assertSame([], (new Pager(0, 2))->slice([]));
    }

    public function testUrl(): void
    {
        $_GET = ['p' => '2', 'listorder' => 'name', 'text' => 'old'];

        $this->assertSame('website-index.php?listorder=name&text=old&p=', (new Pager(5, 2))->url);
        $this->assertSame(
            'campaign-zone-zones.php?text=a+%26+%22b%22&listorder=name&p=',
            (new Pager(5, 2, fileName: 'campaign-zone-zones.php', params: ['text' => 'a & "b"']))->url,
        );
    }

    public function testMacros(): void
    {
        $_GET = ['a' => '"><script>'];

        $this->assertSame('', trim($this->render('pager_top(pager)', new Pager(10, 10))));
        $this->assertSame('', trim($this->render('pager_foot(pager)', new Pager(10, 10))));

        $pager = new Pager(200, 10, 10, 1);

        $top = $this->render('pager_top(pager)', $pager);
        $this->assertSame(['9', '11'], $this->linkedPages($top));
        $this->assertStringContainsString('91–100 of 200', $top);

        $foot = $this->render("pager_foot(pager, 'websites')", $pager);
        $this->assertSame(['1', '9', '9', '11', '11', '20'], $this->linkedPages($foot));
        $this->assertStringContainsString('<span class="current" aria-current="page">10</span>', $foot);
        $this->assertStringContainsString('91–100 of 200 websites', $foot);
        $this->assertStringNotContainsString('<script>', $foot);
    }

    private function render(string $macro, Pager $pager): string
    {
        return EnvironmentFactory::create()
            ->createTemplate("{% import 'macros/list.html.twig' as list %}{{ list.{$macro} }}")
            ->render(['pager' => $pager]);
    }

    /** @return list<string> */
    private function linkedPages(string $html): array
    {
        preg_match_all('/<a class="page" href="website-index\.php\?a=[^"]*&amp;p=(\d+)">/', $html, $matches);

        return $matches[1];
    }
}
