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
 * The pages of a list, for the pager macros of macros/list.html.twig.
 */
final readonly class Pager
{
    /** How many pages to link on each side of the current one */
    private const DELTA = 2;

    /** The current page, from 1 */
    public int $page;

    /** The number of pages, 0 when there are no items */
    public int $pages;

    /** The number of items before the ones of the page */
    public int $offset;

    /** The first and the last item of the page, from 1, or 0 when there are no items */
    public int $from;
    public int $to;

    /**
     * @param int $page The current page: when out of range, the nearest one
     * @param string $url The URL of the pages, without the page number at the end
     * @param int $firstNumber The number of the first page in the URL
     * @param list<int> $perPageOptions The choices for the items per page, if any
     * @param string $perPageAction The page that sets the items per page, with "setPerPage"
     * @param array<string, scalar> $perPageParams The other parameters to send to it
     */
    public function __construct(
        public int $total,
        public int $perPage,
        int $page,
        private string $url = '',
        private int $firstNumber = 1,
        public array $perPageOptions = [],
        public string $perPageAction = '',
        public array $perPageParams = [],
    ) {
        $this->pages = (int) ceil($total / $perPage);
        $this->page = max(1, min($page, $this->pages));
        $this->offset = ($this->page - 1) * $perPage;
        $this->from = $total > 0 ? $this->offset + 1 : 0;
        $this->to = min($total, $this->offset + $perPage);
    }

    /**
     * A pager with the page number in the "p" parameter, which keeps the other
     * parameters of the request.
     *
     * @param int|null $page The current page: when null or 0, the one in the request
     * @param string|null $fileName The page to link to: when null, the current one
     * @param array<string, mixed> $params Parameters to add to the ones of the request
     */
    public static function fromRequest(
        int $total,
        int $perPage,
        ?int $page = null,
        ?string $fileName = null,
        array $params = [],
    ): self {
        $requestPage = $_REQUEST['p'] ?? null;
        $page = $page ?: (is_scalar($requestPage) ? (int) $requestPage : 1);

        $params += $_GET;
        unset($params['p']);
        $fileName ??= basename((string) $_SERVER['SCRIPT_NAME']);

        return new self($total, $perPage, $page, $fileName . '?' . http_build_query($params + ['p' => '']));
    }

    public function url(int $page): string
    {
        return $this->url . ($page - 1 + $this->firstNumber);
    }

    /**
     * The pages to link: the first, the last and those around the current one,
     * with null in place of the pages skipped.
     *
     * @return list<int|null>
     */
    public function links(): array
    {
        if (0 === $this->pages) {
            return [];
        }

        // Always the same number of pages, also near the first and the last one
        $first = max(1, min($this->page - self::DELTA, $this->pages - 2 * self::DELTA));
        $last = min($this->pages, $first + 2 * self::DELTA);

        $links = [];
        $previous = 0;
        foreach (array_unique([1, ...range($first, $last), $this->pages]) as $page) {
            if ($page - $previous === 2) {
                // The page itself takes no more room than the ellipsis
                $links[] = $page - 1;
            } elseif ($page - $previous > 2) {
                $links[] = null;
            }
            $links[] = $previous = $page;
        }

        return $links;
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
        return array_slice($items, $this->offset, $this->perPage, true);
    }
}
