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

require_once LIB_PATH . '/Plugin/Component.php';
require_once MAX_PATH . '/www/admin/lib-zones.inc.php';

/**
 * The types of zones: the core ones and those added by the "zoneTypes" components of plugins
 */
final class ZoneTypes
{
    public const EXTENSION = 'zoneTypes';

    /**
     * The types that were part of the core before plugins could add their own, by "delivery"
     * value: component identifier and language string
     */
    private const FORMER_CORE_TYPES = [
        OX_ZoneVideoInstream => ['zoneTypes:vastInlineBannerTypeHtml:inline', 'strZoneVideoInstream'],
        OX_ZoneVideoOverlay => ['zoneTypes:vastOverlayBannerTypeHtml:overlay', 'strZoneVideoOverlay'],
    ];

    /**
     * The types a zone can have, by type id
     *
     * @param array<string, mixed>|null $aZone The zone being edited: its own type is always there
     *
     * @return array<int|string, ZoneTypeInterface>
     */
    public static function getSelectable(?array $aZone = null): array
    {
        $aTypes = self::getCoreTypes();

        $aComponents = \OX_Component::getComponents(self::EXTENSION);
        ksort($aComponents);
        foreach ($aComponents as $oComponent) {
            if ($oComponent instanceof ZoneTypeInterface) {
                $aTypes[$oComponent->getTypeId()] = $oComponent;
            }
        }

        $aTypes = array_filter($aTypes, static fn(ZoneTypeInterface $oType): bool => $oType->isAvailable());

        if (null !== $aZone) {
            $oType = self::getForZone($aZone);
            $aTypes[$oType->getTypeId()] ??= $oType;
        }

        return $aTypes;
    }

    /**
     * @param array<string, mixed> $aZone A zone, either as a row of the zones table or as returned
     *                                    by Admin_DA, where "delivery" is called "type"
     */
    public static function getForZone(array $aZone): ZoneTypeInterface
    {
        $delivery = (int) ($aZone['delivery'] ?? $aZone['type'] ?? phpAds_ZoneBanner);
        $identifier = (string) ($aZone['ext_zonetype'] ?? '');

        if ('' === $identifier) {
            $identifier = self::FORMER_CORE_TYPES[$delivery][0] ?? '';
        }

        if ('' === $identifier && RV_ZonePlugin !== $delivery) {
            $aCoreTypes = self::getCoreTypes();

            return $aCoreTypes[$delivery] ?? $aCoreTypes[phpAds_ZoneBanner];
        }

        return self::getComponent($identifier) ?? new MissingZoneType(
            $identifier,
            $delivery,
            array_column(self::FORMER_CORE_TYPES, 1, 0)[$identifier] ?? null,
            self::getSize($aZone['width'] ?? 0),
            self::getSize($aZone['height'] ?? 0),
        );
    }

    /**
     * The names of the sizes a zone can have with a type, by "{width}x{height}", null when it isn't
     * up to the type. The current size of the zone is always there, unless its type changes, as
     * plugins can remove the sizes of existing zones
     *
     * @param array<string, mixed>|null $aZone The zone being edited, null for new ones
     *
     * @return non-empty-array<string, string>|null
     */
    public static function getSizes(ZoneTypeInterface $oType, ?array $aZone = null): ?array
    {
        $aSizes = null === $oType->getFixedSize() ? $oType->getSizes() : null;
        if (!$aSizes) {
            return null;
        }

        if (null !== $aZone && self::getForZone($aZone)->getTypeId() === $oType->getTypeId()) {
            $size = self::getSizeKey($aZone['width'], $aZone['height']);
            $aSizes[$size] ??= sprintf('%s (%s)', $GLOBALS['strCustom'] ?? 'Custom', str_replace(['-1', 'x'], ['*', ' x '], $size));
        }

        return $aSizes;
    }

    /**
     * The key of a size in the lists of the types
     */
    public static function getSizeKey(int|string $width, int|string $height): string
    {
        return self::getSize($width) . 'x' . self::getSize($height);
    }

    /**
     * The "delivery" value of a type added by a plugin: the former core types keep the one they had
     */
    public static function getPluginDelivery(string $identifier): int
    {
        foreach (self::FORMER_CORE_TYPES as $delivery => [$formerIdentifier]) {
            if ($identifier === $formerIdentifier) {
                return $delivery;
            }
        }

        return RV_ZonePlugin;
    }

    /**
     * The value "ext_zonetype" must have for a "delivery" value: only the zones of the types added
     * by plugins can choose it
     */
    public static function getExtZoneType(int $delivery, ?string $identifier): ?string
    {
        return RV_ZonePlugin === $delivery ? $identifier : self::FORMER_CORE_TYPES[$delivery][0] ?? null;
    }

    /**
     * The zone pages use an asterisk for any size
     */
    private static function getSize(int|string $size): int
    {
        return '*' === $size ? -1 : (int) $size;
    }

    private static function getComponent(string $identifier): ?ZoneTypeInterface
    {
        $aParts = \OX_Component::parseComponentIdentifier($identifier);
        if (!$aParts || self::EXTENSION !== $aParts[0]) {
            return null;
        }

        $oComponent = \OX_Component::factory(...$aParts);

        return $oComponent instanceof ZoneTypeInterface && $oComponent->enabled ? $oComponent : null;
    }

    /**
     * @return array<int|string, ZoneTypeInterface>
     */
    private static function getCoreTypes(): array
    {
        return [
            phpAds_ZoneBanner => new CoreZoneType(phpAds_ZoneBanner, 'strBannerButtonRectangle'),
            phpAds_ZoneInterstitial => new CoreZoneType(phpAds_ZoneInterstitial, 'strInterstitial', false),
            phpAds_ZonePopup => new CoreZoneType(phpAds_ZonePopup, 'strPopup', false),
            phpAds_ZoneText => new CoreZoneType(phpAds_ZoneText, 'strTextAdZone'),
            MAX_ZoneEmail => new CoreZoneType(MAX_ZoneEmail, 'strEmailAdZone'),
        ];
    }
}
