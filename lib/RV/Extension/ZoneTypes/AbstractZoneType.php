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

use RV\ZoneType\ZoneTypes;

require_once LIB_PATH . '/Plugin/Component.php';

/**
 * The base class of the "zoneTypes" components: a plugin adds a type of zone with a
 * Plugins_ZoneTypes_{Group}_{Component} class in plugins/zoneTypes/{Group}/{Component}.class.php
 *
 * To add their own fields to the zone pages, components can also have any of these methods:
 * - extendZoneForm(OA_Admin_UI_Component_Form $form, array $aZone, bool $isNew)
 * - processZoneForm(array $aFields)
 * - extendZoneAdvancedForm(OA_Admin_UI_Component_Form $form, array $aZone)
 */
abstract class AbstractZoneType extends \OX_Component implements ZoneTypeInterface
{
    /**
     * Shown in the zone form and in the list of zones
     */
    public function getName(): string
    {
        return $this->getComponentIdentifier();
    }

    public function getTypeId(): string
    {
        return $this->getComponentIdentifier();
    }

    public function getExtZoneType(): string
    {
        return $this->getComponentIdentifier();
    }

    /**
     * Plugins can't choose it, as the core has rules for some of the values
     */
    final public function getDelivery(): int
    {
        return ZoneTypes::getPluginDelivery($this->getComponentIdentifier());
    }

    public function isAvailable(): bool
    {
        return true;
    }

    final public function isMissing(): bool
    {
        return false;
    }

    public function getFixedSize(): ?array
    {
        return null;
    }

    public function getSizes(): ?array
    {
        return null;
    }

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
        return true;
    }

    public function supportsChaining(): bool
    {
        return true;
    }

    public function supportsAppend(): bool
    {
        return false;
    }
}
