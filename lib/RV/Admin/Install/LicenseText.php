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

namespace RV\Admin\Install;

/**
 * Reflows a hard-wrapped plain-text license (LICENSE.txt) into blocks the
 * installer can show as wrapping text.
 */
final class LicenseText
{
    /**
     * @return list<array{kind: 'heading'|'centered'|'indented'|'paragraph', text: string}>
     */
    public static function blocks(string $text): array
    {
        $aBlocks = [];
        $aLines = [];
        $kind = 'paragraph';

        $flush = function () use (&$aBlocks, &$aLines, &$kind): void {
            if ($aLines !== []) {
                $aBlocks[] = ['kind' => $kind, 'text' => implode(' ', $aLines)];
            }
            $aLines = [];
            $kind = 'paragraph';
        };

        foreach (preg_split('/\R/', str_replace("\f", "\n", $text)) as $line) {
            $trimmed = trim($line);
            if ('' === $trimmed) {
                $flush();
                continue;
            }

            $lead = strlen($line) - strlen(ltrim($line));
            // Headings: indented, in capitals or centred on their own. Centred
            // lines inside a paragraph (an address) stay part of it
            $isHeading = $lead >= 3 && preg_match('/\p{Lu}/u', $trimmed) && !preg_match('/\p{Ll}/u', $trimmed);
            if ($isHeading || ($lead >= 8 && !$aLines)) {
                $flush();
                $aBlocks[] = [
                    'kind' => $isHeading || !str_contains($trimmed, ' ') ? 'heading' : 'centered',
                    'text' => $trimmed,
                ];
                continue;
            }

            if (!$aLines && $lead >= 4) {
                $kind = 'indented';
            }
            $aLines[] = $trimmed;
        }
        $flush();

        // Consecutive headings make one: "GNU GENERAL PUBLIC LICENSE" + "TERMS AND CONDITIONS…"
        $aResult = [];
        foreach ($aBlocks as $aBlock) {
            $last = array_key_last($aResult);
            if ('heading' === $aBlock['kind'] && null !== $last && 'heading' === $aResult[$last]['kind']) {
                $aResult[$last]['text'] .= "\n" . $aBlock['text'];
                continue;
            }
            $aResult[] = $aBlock;
        }

        return $aResult;
    }
}
