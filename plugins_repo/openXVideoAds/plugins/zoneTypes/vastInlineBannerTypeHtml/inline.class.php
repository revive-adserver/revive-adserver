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
 * The zones for inline video ads
 */
class Plugins_ZoneTypes_VastInlineBannerTypeHtml_Inline extends AbstractZoneType implements ApiFieldsInterface
{
    use ApiFieldsTrait;

    public function getName(): string
    {
        return $GLOBALS['strZoneVideoInstream'];
    }

    public function isAvailable(): bool
    {
        return !empty($GLOBALS['_MAX']['CONF']['allowedBanners']['video']);
    }

    /**
     * The same size as the banners, so that only inline video ads match
     */
    public function getFixedSize(): array
    {
        return [-3, -3];
    }

    public function isInWebsiteCode(): bool
    {
        return false;
    }
}
