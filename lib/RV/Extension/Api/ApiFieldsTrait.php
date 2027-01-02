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

namespace RV\Extension\Api;

/**
 * An ApiFieldsInterface without fields: components can override what they need
 */
trait ApiFieldsTrait
{
    public function getApiFieldsClass(): string
    {
        return NoApiFields::class;
    }

    public function readApiFields(array $aEntity): array
    {
        return [];
    }

    public function validateApiFields(object $fields, array $aEntity): array
    {
        return [];
    }

    public function prepareApiFields(object $fields, array &$aEntity): void
    {
    }

    public function saveApiFields(int $id, object $fields): void
    {
    }
}
