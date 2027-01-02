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
 * A file sent through the API: the type of the properties of the fields that are files
 */
final readonly class ApiFile
{
    /**
     * @param string|null $content Null when it's the current file of the entity
     */
    public function __construct(
        public string $filename,
        public ?string $content = null,
    ) {
    }
}
