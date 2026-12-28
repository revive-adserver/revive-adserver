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
    }

    protected function tearDown(): void
    {
        $_GET = $this->get;
        $_REQUEST = $this->request;
        $_SERVER['SCRIPT_NAME'] = $this->scriptName;
    }

    /** @return iterable<string, array{int, int, array{int, int, int, int, int}, list<int|null>}> */
    public static function pages(): iterable
    {
        // Items, page => [page, pages, offset, from, to], links
        yield 'no items' => [0, 1, [1, 0, 0, 0, 0], []];
        yield 'one page' => [10, 1, [1, 1, 0, 1, 10], [1]];
        yield 'first page' => [11, 1, [1, 2, 0, 1, 10], [1, 2]];
        yield 'last page' => [11, 2, [2, 2, 10, 11, 11], [1, 2]];
        yield 'after the last page' => [11, 9, [2, 2, 10, 11, 11], [1, 2]];
        yield 'before the first page' => [11, -1, [1, 2, 0, 1, 10], [1, 2]];
        yield 'near the first page' => [200, 2, [2, 20, 10, 11, 20], [1, 2, 3, 4, 5, null, 20]];
        yield 'next to the first page' => [200, 4, [4, 20, 30, 31, 40], [1, 2, 3, 4, 5, 6, null, 20]];
        yield 'one page skipped' => [200, 5, [5, 20, 40, 41, 50], [1, 2, 3, 4, 5, 6, 7, null, 20]];
        yield 'in the middle' => [200, 10, [10, 20, 90, 91, 100], [1, null, 8, 9, 10, 11, 12, null, 20]];
        yield 'near the last page' => [200, 19, [19, 20, 180, 181, 190], [1, null, 16, 17, 18, 19, 20]];
    }

    #[DataProvider('pages')]
    public function testPages(int $total, int $page, array $expected, array $links): void
    {
        $pager = new Pager($total, 10, $page);

        $this->assertSame($expected, [$pager->page, $pager->pages, $pager->offset, $pager->from, $pager->to]);
        $this->assertSame($links, $pager->links());
    }

    public function testThePageComesFromTheRequest(): void
    {
        $this->assertSame(1, Pager::fromRequest(50, 10)->page);

        foreach (['2' => 2, '9' => 5, '-1' => 1, 'foo' => 1] as $p => $page) {
            $_REQUEST['p'] = (string) $p;
            $this->assertSame($page, Pager::fromRequest(50, 10)->page);
        }

        $_REQUEST['p'] = ['2'];
        $this->assertSame(1, Pager::fromRequest(50, 10)->page);
    }

    public function testTheGivenPageComesBeforeTheOneInTheRequest(): void
    {
        $_REQUEST['p'] = '2';

        $this->assertSame(3, Pager::fromRequest(50, 10, 3)->page);
        $this->assertSame(2, Pager::fromRequest(50, 10, 0)->page);
    }

    public function testSlice(): void
    {
        $items = ['a' => 1, 'b' => 2, 7 => 3, 'd' => 4, 9 => 5];

        $this->assertSame(['a' => 1, 'b' => 2], (new Pager(5, 2, 1))->slice($items));
        $this->assertSame([7 => 3, 'd' => 4], (new Pager(5, 2, 2))->slice($items));
        $this->assertSame([9 => 5], (new Pager(5, 2, 3))->slice($items));
        $this->assertSame([], (new Pager(0, 2, 1))->slice([]));
    }

    public function testUrl(): void
    {
        $_GET = ['p' => '2', 'listorder' => 'name', 'text' => 'old'];

        $this->assertSame('website-index.php?listorder=name&text=old&p=3', Pager::fromRequest(5, 2)->url(3));
        $this->assertSame(
            'campaign-zone-zones.php?text=a+%26+%22b%22&listorder=name&p=1',
            Pager::fromRequest(5, 2, null, 'campaign-zone-zones.php', ['text' => 'a & "b"'])->url(1),
        );
        $this->assertSame('list.php?start=0', (new Pager(5, 2, 1, 'list.php?start=', 0))->url(1));
    }

    public function testMacros(): void
    {
        $_GET = ['a' => '"><script>'];

        $this->assertSame('', trim($this->render('pager_top(pager)', Pager::fromRequest(10, 10))));
        $this->assertSame('', trim($this->render("pager_foot(pager, 'Websites')", Pager::fromRequest(10, 10))));

        $pager = Pager::fromRequest(200, 10, 10);

        $top = $this->render('pager_top(pager)', $pager);
        $this->assertSame(['9', '11'], $this->linkedPages($top));
        $this->assertMatchesRegularExpression('/<span dir="auto"[^>]*>91–100 of 200</', $top);

        $foot = $this->render("pager_foot(pager, 'Websites', 'websites')", $pager);
        $this->assertSame(['9', '1', '8', '9', '10', '11', '12', '20', '11'], $this->linkedPages($foot));
        $this->assertMatchesRegularExpression('/aria-current="page">10</', $foot);
        $this->assertSame(1, substr_count($foot, 'aria-current'));
        $this->assertSame(2, substr_count($foot, '…'));
        $this->assertMatchesRegularExpression('/<span dir="auto"[^>]*>91–100 of 200 websites</', $foot);
        $this->assertStringNotContainsString('<script>', $foot);
        $this->assertStringNotContainsString('<form', $foot);
    }

    public function testItemsPerPage(): void
    {
        $foot = $this->render("pager_foot(pager, 'Log')", new Pager(
            5,
            20,
            1,
            perPageOptions: [10, 20],
            perPageAction: 'log.php',
            perPageParams: ['name' => '"><script>'],
        ));

        // Shown with a single page too, to go back to more of them
        $this->assertStringContainsString('action="log.php"', $foot);
        $this->assertStringContainsString('name="name" value="&quot;&gt;&lt;script&gt;"', $foot);
        $this->assertStringContainsString('<option value="20" selected>', $foot);
        $this->assertStringNotContainsString('<nav', $foot);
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
        preg_match_all('/<a class="btn [^"]*" href="website-index\.php\?a=[^"]*&amp;p=(\d+)"/', $html, $matches);

        return $matches[1];
    }
}
