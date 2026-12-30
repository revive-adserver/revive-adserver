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

namespace RV\ZoneType;

use RV\Extension\ZoneTypes\ZoneTypeInterface;

/**
 * The type of the zones whose plugin is not installed or enabled: they keep their settings,
 * statistics and linked banners, and can be deleted or changed to another type, but new banners
 * can't be linked and there are no tags for them
 */
final readonly class MissingZoneType implements ZoneTypeInterface
{
    public function __construct(
        private string $identifier,
        private int $delivery,
        private ?string $nameKey,
        private int $width,
        private int $height,
    ) {}

    public function getTypeId(): string
    {
        return $this->identifier;
    }

    public function getExtZoneType(): string
    {
        return $this->identifier;
    }

    public function getDelivery(): int
    {
        return $this->delivery;
    }

    public function getName(): string
    {
        // A plugin that isn't there can't tell the name of its types: only those that used to be
        // part of the core have one
        return sprintf($GLOBALS['strZoneTypeMissing'] ?? '%s', $GLOBALS[$this->nameKey ?? ''] ?? ($this->identifier ?: $GLOBALS['strUnknown'] ?? ''));
    }

    public function isAvailable(): bool
    {
        return false;
    }

    public function isMissing(): bool
    {
        return true;
    }

    /**
     * -1 is any size, the other values that are not positive come from types without a size
     */
    public function getFixedSize(): ?array
    {
        return 0 === $this->width || $this->width < -1 ? [$this->width, $this->height] : null;
    }

    public function getSizes(): ?array
    {
        return null;
    }

    /**
     * True, as the banners which are already linked have to stay
     */
    public function acceptsBanner(array $aAd): bool
    {
        return true;
    }

    public function acceptsInvocationTag(string $componentIdentifier): bool
    {
        return false;
    }

    public function isInWebsiteCode(): bool
    {
        return false;
    }

    public function supportsChaining(): bool
    {
        return true;
    }

    public function supportsAppend(): bool
    {
        return true;
    }
}
