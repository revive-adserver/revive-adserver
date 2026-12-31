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
 * Undoes the second encoding of UTF-8 text that was encoded twice, leaving everything else alone.
 */
final class TextRepairer
{
    /**
     * @param string $text Valid UTF-8, as stored in the database
     */
    public static function repair(string $text): string
    {
        if (!preg_match('/[^\x00-\x7F]/', $text)) {
            return $text;
        }

        $bytes = self::getBytes($text);
        $isValid = null !== $bytes && preg_match('//u', $bytes);

        // The length of the strings is part of serialized data: it tells what was the text when it was saved
        if (self::isSerialized($text) && !($isValid && self::isSerialized($bytes))) {
            $original = unserialize($text, ['allowed_classes' => false]);
            $data = self::repairData($original);

            return null === $data || $data === $original ? $text : serialize($data);
        }

        if ($isValid) {
            return $bytes;
        }

        return null === $bytes ? $text : (InvalidTextFixer::fix($bytes) ?? $text);
    }

    /**
     * The bytes that became characters with the second encoding
     *
     * @return string|null Null if there are other characters
     */
    private static function getBytes(string $text): ?string
    {
        static $aBytes;
        $aBytes ??= array_flip(\OA_DB_Charset::WINDOWS_1252);

        $bytes = '';
        foreach (mb_str_split($text, 1, 'UTF-8') as $char) {
            $codePoint = mb_ord($char, 'UTF-8');
            $byte = $aBytes[$codePoint] ?? $codePoint;
            if ($byte > 0xFF) {
                return null;
            }
            $bytes .= chr($byte);
        }

        return $bytes;
    }

    private static function isSerialized(string $text): bool
    {
        return preg_match('/^[as]:\d+:/', $text) && false !== @unserialize($text, ['allowed_classes' => false]);
    }

    /**
     * @return mixed Null if there are objects, or keys that would become the same
     */
    private static function repairData(mixed $data): mixed
    {
        if (is_string($data)) {
            return preg_match('//u', $data) ? self::repair($data) : $data;
        }

        if (is_object($data)) {
            return null;
        }

        if (!is_array($data)) {
            return $data;
        }

        $aRepaired = [];
        foreach ($data as $key => $value) {
            $repaired = self::repairData($value);
            if (null === $repaired && null !== $value) {
                return null;
            }
            $key = is_string($key) ? self::repair($key) : $key;
            if (array_key_exists($key, $aRepaired)) {
                // Nothing can be lost
                return null;
            }
            $aRepaired[$key] = $repaired;
        }

        return $aRepaired;
    }
}
