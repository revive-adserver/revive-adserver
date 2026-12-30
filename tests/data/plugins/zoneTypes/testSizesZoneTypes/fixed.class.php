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

use RV\Extension\Api\ApiFieldsInterface;
use RV\Extension\Api\ApiFieldsTrait;
use RV\Extension\ZoneTypes\AbstractZoneType;

/**
 * A type of zone with a real fixed size, for the tests
 */
class Plugins_ZoneTypes_TestSizesZoneTypes_Fixed extends AbstractZoneType implements ApiFieldsInterface
{
    use ApiFieldsTrait;

    public function getFixedSize(): array
    {
        return [300, 250];
    }
}
