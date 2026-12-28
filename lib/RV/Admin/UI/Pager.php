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

namespace RV\Admin\UI;

/**
 * The pages of a list, for the pager macros of macros/list.html.twig. The
 * page number is in the "p" parameter.
 */
final readonly class Pager
{
    private const PARAMETER = 'p';

    /** The current page, from 1 */
    public int $page;

    /** The number of pages, 0 when there are no items */
    public int $pages;

    /** The first and the last item of the page, from 1, or 0 when there are no items */
    public int $from;
    public int $to;

    /** The first and the last page to link around the current one */
    public int $first;
    public int $last;

    /** The URL of a page, without the page number at the end */
    public string $url;

    /**
     * @param int|null $page The current page: when null or 0, the one in the request
     * @param int $delta How many pages to link on each side of the current one
     * @param string|null $fileName The page to link to: when null, the current one
     * @param array<string, mixed> $params Parameters to add to the ones of the request
     */
    public function __construct(
        public int $total,
        public int $perPage,
        ?int $page = null,
        int $delta = 4,
        ?string $fileName = null,
        array $params = [],
    ) {
        $this->pages = (int) ceil($total / $perPage);
        $this->page = max(1, min($page ?: self::getRequestPage(), $this->pages));

        $this->from = $total > 0 ? ($this->page - 1) * $perPage + 1 : 0;
        $this->to = min($total, $this->page * $perPage);

        // Always the same number of links, also near the first and last page
        $this->first = max(1, min($this->page - $delta, $this->pages - 2 * $delta));
        $this->last = min($this->pages, $this->first + 2 * $delta);

        $params += $_GET;
        unset($params[self::PARAMETER]);
        $this->url = ($fileName ?? basename((string) $_SERVER['SCRIPT_NAME'])) . '?' .
            http_build_query($params + [self::PARAMETER => '']);
    }

    /**
     * The items of the current page, with their keys.
     *
     * @template TKey of array-key
     * @template TValue
     *
     * @param array<TKey, TValue> $items
     *
     * @return array<TKey, TValue>
     */
    public function slice(array $items): array
    {
        return array_slice($items, ($this->page - 1) * $this->perPage, $this->perPage, true);
    }

    private static function getRequestPage(): int
    {
        $page = $_REQUEST[self::PARAMETER] ?? null;

        return is_scalar($page) ? (int) $page : 1;
    }
}
