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
 * Turns text that isn't valid UTF-8 into something that is, assuming that the wrong bytes are Windows-1252.
 */
final class InvalidTextFixer
{
    /** Matches either a run of valid UTF-8 or a single wrong byte, captured */
    private const REGEX = '/(?:[\x00-\x7F]|[\xC2-\xDF][\x80-\xBF]|\xE0[\xA0-\xBF][\x80-\xBF]|[\xE1-\xEC\xEE\xEF][\x80-\xBF]{2}|\xED[\x80-\x9F][\x80-\xBF]|\xF0[\x90-\xBF][\x80-\xBF]{2}|[\xF1-\xF3][\x80-\xBF]{3}|\xF4[\x80-\x8F][\x80-\xBF]{2})++|(.)/s';

    /** A character missing its last bytes, at the end of the text */
    private const CUT_REGEX = '/(?:[\xC2-\xDF]|[\xE0-\xEF][\x80-\xBF]?|[\xF0-\xF4][\x80-\xBF]{0,2})$/D';

    /**
     * @param int|null $maxLength The maximum length of the column in bytes. Text that is that long has
     *                            probably been cut in the middle of a character
     *
     * @return string|null Null if the text can't be fixed
     */
    public static function fix(string $text, ?int $maxLength = null): ?string
    {
        if (preg_match('//u', $text)) {
            return $text;
        }

        // The length of the strings is part of serialized data
        $data = preg_match('/^[abidOsCN][:;]/', $text) ? @unserialize($text, ['allowed_classes' => false]) : false;
        if (false !== $data) {
            $data = self::fixData($data);

            return null === $data ? null : serialize($data);
        }

        if (null !== $maxLength && strlen($text) >= $maxLength) {
            $text = preg_replace(self::CUT_REGEX, '', $text);
        }

        return preg_replace_callback(
            self::REGEX,
            static fn (array $aMatch): string => isset($aMatch[1]) ? self::fromWindows1252($aMatch[1]) : $aMatch[0],
            $text,
        );
    }

    private static function fixData(mixed $data): mixed
    {
        if (is_string($data)) {
            return self::fix($data);
        }

        if (is_object($data)) {
            return null;
        }

        if (!is_array($data)) {
            return $data;
        }

        $aFixed = [];
        foreach ($data as $key => $value) {
            $fixed = self::fixData($value);
            if (null === $fixed && null !== $value) {
                return null;
            }
            $key = is_string($key) ? self::fix($key) : $key;
            if (null === $key || array_key_exists($key, $aFixed)) {
                // Nothing can be lost
                return null;
            }
            $aFixed[$key] = $fixed;
        }

        return $aFixed;
    }

    private static function fromWindows1252(string $byte): string
    {
        return \IntlChar::chr(\OA_DB_Charset::WINDOWS_1252[ord($byte)] ?? ord($byte));
    }
}
