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
use Symfony\Component\Validator\Constraints as Assert;

/**
 * A type of zone with a field, for the tests
 */
class Plugins_ZoneTypes_TestFieldsZoneTypes_Fields extends AbstractZoneType implements ApiFieldsInterface
{
    use ApiFieldsTrait;

    public function getApiFieldsClass(): string
    {
        return Plugins_ZoneTypes_TestFieldsZoneTypes_PositionFields::class;
    }

    public function readApiFields(array $aEntity): array
    {
        return ['position' => $aEntity['what']];
    }

    public function prepareApiFields(object $fields, array &$aEntity): void
    {
        $aEntity['what'] = $fields->position;
    }

    public function saveApiFields(int $id, object $fields): void
    {
        if ('top' === $fields->position && 'no save' === OA_Dal::staticGetDO('zones', $id)->zonename) {
            throw new RuntimeException('Not saved');
        }
    }
}

/**
 * The fields of the type above
 */
class Plugins_ZoneTypes_TestFieldsZoneTypes_PositionFields
{
    #[Assert\NotBlank]
    #[Assert\Choice(choices: ['top', 'bottom'])]
    public ?string $position = null;
}
