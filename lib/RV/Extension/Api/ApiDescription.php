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
 * Describes a field to the clients of the API
 */
#[\Attribute(\Attribute::TARGET_PROPERTY)]
final readonly class ApiDescription
{
    public function __construct(
        public string $description,
    ) {
    }
}
