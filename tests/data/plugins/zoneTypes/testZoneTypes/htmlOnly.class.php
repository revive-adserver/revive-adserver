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
 * A type of zone that only takes HTML banners, for the tests
 */
class Plugins_ZoneTypes_TestZoneTypes_HtmlOnly extends AbstractZoneType implements ApiFieldsInterface
{
    use ApiFieldsTrait;

    public function getName(): string
    {
        return 'HTML <only>';
    }

    public function acceptsBanner(array $aAd): bool
    {
        return 'html' === $aAd['type'];
    }

    public function acceptsInvocationTag(string $componentIdentifier): bool
    {
        return 'invocationTags:oxInvocationTags:async' === $componentIdentifier;
    }
}
