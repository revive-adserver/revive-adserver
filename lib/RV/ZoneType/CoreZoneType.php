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
 * A type of zone that doesn't need any plugin
 */
final readonly class CoreZoneType implements ZoneTypeInterface
{
    /**
     * @param string $nameKey The language string with the name, only looked up when needed as the
     *                        API and the maintenance don't load the language files
     */
    public function __construct(
        private int $delivery,
        private string $nameKey,
        private bool $available = true,
    ) {}

    public function getTypeId(): string
    {
        return (string) $this->delivery;
    }

    public function getExtZoneType(): ?string
    {
        return null;
    }

    public function getDelivery(): int
    {
        return $this->delivery;
    }

    public function getName(): string
    {
        return $GLOBALS[$this->nameKey] ?? $this->nameKey;
    }

    public function isAvailable(): bool
    {
        return $this->available;
    }

    public function isMissing(): bool
    {
        return false;
    }

    public function getFixedSize(): ?array
    {
        return phpAds_ZoneText === $this->delivery ? [0, 0] : null;
    }

    public function getSizes(): ?array
    {
        return null;
    }

    /**
     * The restrictions of text and email zones are part of the queries that look for banners
     */
    public function acceptsBanner(array $aAd): bool
    {
        return true;
    }

    public function acceptsInvocationTag(string $componentIdentifier): bool
    {
        return true;
    }

    public function isInWebsiteCode(): bool
    {
        return !in_array($this->delivery, [phpAds_ZoneInterstitial, MAX_ZoneEmail], true);
    }

    public function supportsChaining(): bool
    {
        return MAX_ZoneEmail !== $this->delivery;
    }

    public function supportsAppend(): bool
    {
        return in_array($this->delivery, [phpAds_ZoneBanner, phpAds_ZoneText], true);
    }
}
