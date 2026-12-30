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
 * A type of zone with its own list of sizes, for the tests
 */
class Plugins_ZoneTypes_TestSizesZoneTypes_Sizes extends AbstractZoneType implements ApiFieldsInterface
{
    use ApiFieldsTrait;

    public function getSizes(): array
    {
        return ['300x250' => 'Medium <rectangle>', '300x600' => 'Half page', '-1x90' => 'Any width'];
    }
}
