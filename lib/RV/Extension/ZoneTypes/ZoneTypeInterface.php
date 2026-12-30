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

namespace RV\Extension\ZoneTypes;

/**
 * What the admin interface needs to know about a type of zone
 */
interface ZoneTypeInterface
{
    /**
     * The value of the type in the zone form: the component identifier for the types added by
     * plugins, the "delivery" number for the core ones
     */
    public function getTypeId(): string;

    /**
     * The value of the "ext_zonetype" column, null for the core types
     */
    public function getExtZoneType(): ?string;

    /**
     * The value of the "delivery" column
     */
    public function getDelivery(): int;

    public function getName(): string;

    /**
     * Whether new zones can have this type
     */
    public function isAvailable(): bool;

    /**
     * Whether the type belongs to a plugin which is not installed or enabled
     */
    public function isMissing(): bool;

    /**
     * The width and height of all the zones of the type, null when the size is chosen by the user.
     * The types without a size of their own use values that are not positive
     *
     * @return array{int, int}|null
     */
    public function getFixedSize(): ?array;

    /**
     * The names of the sizes the user can choose from, by "{width}x{height}", e.g.
     * ['300x250' => 'Medium rectangle'], where -1 is any width or height. Null for the standard
     * and custom ones. Not used by the types with a fixed size
     *
     * @return array<string, string>|null
     */
    public function getSizes(): ?array;

    /**
     * Whether a banner that matches the size of the zone can be linked to it
     *
     * @param array<string, mixed> $aAd The banner, as returned by Admin_DA::getAd()
     */
    public function acceptsBanner(array $aAd): bool;

    /**
     * Whether an invocation tag can be used for the zone
     *
     * @param string $componentIdentifier e.g. "invocationTags:oxInvocationTags:async"
     */
    public function acceptsInvocationTag(string $componentIdentifier): bool;

    /**
     * Whether the zone is part of the invocation code of the whole website
     */
    public function isInWebsiteCode(): bool;

    /**
     * Whether another zone can be delivered when there are no banners
     */
    public function supportsChaining(): bool;

    /**
     * Whether HTML code can be prepended and appended to the banners
     */
    public function supportsAppend(): bool;
}
