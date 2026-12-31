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

namespace RV\Dal\Charset;

/**
 * The repaired values: all of them are counted, but only the first ones are kept.
 */
final class RepairList
{
    private const LIMIT = 20;

    private int $count = 0;

    /** @var string[] */
    private array $aRepairs = [];

    public function add(string $name, string $before, string $after): void
    {
        if ($before === $after) {
            return;
        }

        ++$this->count;
        if (count($this->aRepairs) < self::LIMIT) {
            $this->aRepairs[] = "{$name}: " . self::shorten($before) . ' => ' . self::shorten($after);
        }
    }

    /**
     * Count some more values, without knowing what they are
     */
    public function addCount(int $count): void
    {
        $this->count += $count;
    }

    public function getCount(): int
    {
        return $this->count;
    }

    /**
     * @return array{int, string[]} How many, and some of them
     */
    public function get(): array
    {
        return [$this->count, $this->aRepairs];
    }

    private static function shorten(string $text): string
    {
        // Control characters are common in text that was encoded twice using ISO-8859-1
        $text = preg_replace(['/\s+/', '/\p{Cc}/u'], [' ', '?'], mb_scrub($text, 'UTF-8'));

        return mb_substr($text, 0, 60, 'UTF-8');
    }
}
