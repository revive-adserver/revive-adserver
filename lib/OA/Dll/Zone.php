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

use RV\Api\ExtFields;
use RV\Extension\ZoneTypes\ZoneTypeInterface;
use RV\ZoneType\ZoneTypes;

/**
 * @package    OpenXDll
 */

// Require the following classes:
require_once MAX_PATH . '/lib/OA/Dll.php';
require_once MAX_PATH . '/lib/OA/Dll/ZoneInfo.php';
require_once MAX_PATH . '/lib/OA/Dal/Statistics/Zone.php';

// Legacy Admin_DA
require_once MAX_PATH . '/lib/max/Admin_DA.php';

/**
 * The OA_Dll_Zone class extends the base OA_Dll class.
 *
 */

class OA_Dll_Zone extends OA_Dll
{
    /**
     * This method sets ZoneInfo from a data array.
     *
     * @access private
     *
     * @param OA_Dll_ZoneInfo &$oZone
     * @param array $zoneData
     *
     * @return boolean
     */
    public function _setZoneDataFromArray(&$oZone, $zoneData)
    {
        $zoneData['publisherId'] = $zoneData['affiliateid'];
        $zoneData['zoneId'] = $zoneData['zoneid'];
        $zoneData['type'] = $zoneData['delivery'];
        $zoneData['zoneName'] = $zoneData['zonename'];
        $zoneData['sessionCapping'] = $zoneData['session_capping'];
        $zoneData['block'] = $zoneData['block'];
        $zoneData['extZoneType'] = ZoneTypes::getExtZoneType((int) $zoneData['delivery'], $zoneData['ext_zonetype']);
        $zoneData['extFields'] = ExtFields::read(ZoneTypes::getForZone($zoneData), $zoneData);

        if (preg_match('/^zone:(\d+)$/D', $zoneData['chain'], $m)) {
            $zoneData['chainedZoneId'] = (int) $m[1];
        }

        $oZone->readDataFromArray($zoneData);
        return true;
    }

    /**
     * This method validates the zone type.
     * Types: banner=0, interstitial=1, popup=2, text=3, email=4
     *
     * @access private
     *
     * @param string $type
     *
     * @return boolean
     *
     */
    public function _validateZoneType($type)
    {
        $arType = [0, 1, 2, 3, 4];

        if (!isset($type) || in_array($type, $arType)) {
            return true;
        }
        $this->raiseError("Zone type is wrong!");
        return false;
    }

    /**
     * The types that can't be set by number, e.g. those added by plugins, are accepted when the
     * zone has them already, so that a zone can be read and sent back
     */
    private function isCurrentZoneType(OA_Dll_ZoneInfo $oZone): bool
    {
        $aZone = $this->getCurrentZone($oZone);

        return isset($oZone->type, $aZone) && (int) $aZone['delivery'] === (int) $oZone->type;
    }

    /**
     * @return array<string, mixed>|null The zone being modified, as a row of the zones table
     */
    private function getCurrentZone(OA_Dll_ZoneInfo $oZone): ?array
    {
        $doZones = isset($oZone->zoneId) ? OA_Dal::staticGetDO('zones', (int) $oZone->zoneId) : false;

        return $doZones ? $doZones->toArray() : null;
    }

    /**
     * Validates the type of a plugin, which can be sent without its number, but has to match it
     * when both are there
     */
    private function validateExtZoneType(OA_Dll_ZoneInfo $oZone): bool
    {
        if (!$this->checkStructureNotRequiredStringField($oZone, 'extZoneType', 255) ||
            !$this->checkStructureNotRequiredIntegerField($oZone, 'type')) {
            return false;
        }

        // The core types are listed too, by number
        $aZone = $this->getCurrentZone($oZone);
        $oZoneType = ZoneTypes::getSelectable($aZone)[$oZone->extZoneType] ?? null;
        if ($oZoneType?->getExtZoneType() !== $oZone->extZoneType) {
            $this->raiseError('Field \'extZoneType\' is not an available zone type: ' . $oZone->extZoneType);
            return false;
        }

        $isCurrentType = null !== $aZone && ZoneTypes::getForZone($aZone)->getExtZoneType() === $oZone->extZoneType;
        if (!$isCurrentType && !ExtFields::isSupported($oZoneType)) {
            $this->raiseError('Field \'extZoneType\' is a type that can\'t be set through the API: ' . $oZone->extZoneType);
            return false;
        }

        $delivery = ZoneTypes::getPluginDelivery($oZone->extZoneType);
        if (isset($oZone->type) && $oZone->type !== $delivery) {
            $this->raiseError('Field \'type\' must be ' . $delivery . ' or omitted when \'extZoneType\' is ' . $oZone->extZoneType);
            return false;
        }

        return true;
    }

    /**
     * The plugin type that a valid zone will have once saved, null if it's a core one
     */
    private function getPluginZoneType(OA_Dll_ZoneInfo $oZone): ?ZoneTypeInterface
    {
        $aZone = $this->getCurrentZone($oZone);

        if ($this->hasExtZoneType($oZone)) {
            return ZoneTypes::getSelectable($aZone)[$oZone->extZoneType];
        }

        if (null === $aZone || (isset($oZone->type) && !$this->isCurrentZoneType($oZone))) {
            return null;
        }

        $oZoneType = ZoneTypes::getForZone($aZone);

        return null === $oZoneType->getExtZoneType() ? null : $oZoneType;
    }

    /**
     * The types of zones that can be set, with the fields of their plugins and their sizes, for
     * those that have a list of them
     *
     * @param array|null &$aTypes
     *
     * @return boolean
     */
    public function getZoneTypes(&$aTypes)
    {
        $aTypes = [];
        foreach (ZoneTypes::getSelectable() as $oZoneType) {
            $extZoneType = $oZoneType->getExtZoneType();
            if (null === $extZoneType) {
                $aTypes[] = ['type' => $oZoneType->getDelivery(), 'name' => $oZoneType->getName()];
            } elseif (ExtFields::isSupported($oZoneType)) {
                $aType = [
                    'type' => $oZoneType->getDelivery(),
                    'extZoneType' => $extZoneType,
                    'name' => $oZoneType->getName(),
                    'extFields' => ExtFields::describe($oZoneType),
                ];
                foreach (ZoneTypes::getSizes($oZoneType) ?? [] as $size => $name) {
                    [$width, $height] = array_map(intval(...), explode('x', $size));
                    $aType['sizes'][] = ['width' => $width, 'height' => $height, 'name' => $name];
                }
                $aTypes[] = $aType;
            }
        }

        return true;
    }

    /**
     * An empty string is the same as not sending the field
     */
    private function hasExtZoneType(OA_Dll_ZoneInfo $oZone): bool
    {
        return '' !== ($oZone->extZoneType ?? '');
    }

    /**
     * This method performs data validation for a zone, for example to check
     * that an email address is an email address. Where necessary, the method connects
     * to the OA_Dal to obtain information for other business validations.
     *
     * @access private
     *
     * @param OA_Dll_ZoneInfo $oZone
     *
     * @return boolean
     *
     */
    public function _validate(&$oZone)
    {
        $validType = $this->hasExtZoneType($oZone)
            ? $this->validateExtZoneType($oZone)
            : $this->isCurrentZoneType($oZone) || $this->_validateZoneType($oZone->type);

        if (!$validType ||
            !$this->checkStructureNotRequiredStringField($oZone, 'zoneName', 245) ||
            !$this->checkStructureNotRequiredIntegerField($oZone, 'width') ||
            !$this->checkStructureNotRequiredIntegerField($oZone, 'capping') ||
            !$this->checkStructureNotRequiredIntegerField($oZone, 'sessionCapping') ||
            !$this->checkStructureNotRequiredIntegerField($oZone, 'block') ||
            !$this->checkStructureNotRequiredIntegerField($oZone, 'height') ||
            !$this->checkStructureNotRequiredIntegerField($oZone, 'chainedZoneId') ||
            !$this->checkStructureNotRequiredStringField($oZone, 'comments')
        ) {
            return false;
        }

        if (isset($oZone->zoneId)) {
            // When modifying a zone, check correct field types are used and the zoneID exists.
            if (!$this->checkStructureRequiredIntegerField($oZone, 'zoneId') ||
                !$this->checkStructureNotRequiredIntegerField($oZone, 'publisherId') ||
                !$this->checkIdExistence('zones', $oZone->zoneId)) {
                return false;
            }
        } elseif (!$this->checkStructureRequiredIntegerField($oZone, 'publisherId')) {
            // When adding a zone, check that the required field 'publisherId' is correct.
            return false;
        }

        if (isset($oZone->publisherId) &&
            !$this->checkIdExistence('affiliates', $oZone->publisherId)) {
            return false;
        }

        if (isset($oZone->chainedZoneId)) {
            if ($oZone->chainedZoneId == $oZone->zoneId) {
                $this->raiseError('Cannot chain a zone to itself');
                return false;
            }
            if (!$this->checkIdExistence('zones', $oZone->chainedZoneId)) {
                return false;
            }
        }

        return $this->validateSize($oZone);
    }

    /**
     * The types of plugins can have a list of sizes
     */
    private function validateSize(OA_Dll_ZoneInfo $oZone): bool
    {
        $aZone = $this->getCurrentZone($oZone);
        $oZoneType = $this->getPluginZoneType($oZone);
        $aSizes = $oZoneType instanceof ZoneTypeInterface ? ZoneTypes::getSizes($oZoneType, $aZone) : null;
        $size = ZoneTypes::getSizeKey($oZone->width ?? $aZone['width'] ?? 0, $oZone->height ?? $aZone['height'] ?? 0);

        if (null === $aSizes || isset($aSizes[$size])) {
            return true;
        }

        $this->raiseError('Fields \'width\' and \'height\' must be one of the sizes of the zone type: ' . implode(', ', array_keys($aSizes)));
        return false;
    }

    /**
     * This method performs data validation for statistics methods(zoneId, date).
     *
     * @access private
     *
     * @param integer  $zoneId
     * @param date     $oStartDate
     * @param date     $oEndDate
     *
     * @return boolean
     *
     */
    public function _validateForStatistics($zoneId, $oStartDate, $oEndDate)
    {
        return $this->checkIdExistence('zones', $zoneId) && $this->checkDateOrder($oStartDate, $oEndDate);
    }

    /**
     * This function calls a method in the OA_Dll class which checks permissions.
     *
     * @access public
     *
     * @param integer $advertiserId  Zone ID
     *
     * @return boolean  False if access denied and true if allowed.
     */
    public function checkStatisticsPermissions($zoneId)
    {
        return $this->checkPermissions($this->aAllowTraffickerAndAbovePerm, 'zones', $zoneId);
    }

    /**
     * This method modifies an existing banner. Undefined fields do not change
     * and defined fields with a NULL value also remain unchanged.
     *
     * @access public
     *
     * @param OA_Dll_ZoneInfo &$oZone <br />
     *          <b>For adding</b><br />
     *          <b>Required properties:</b> publisherId<br />
     *          <b>Optional properties:</b> zoneName, type, extZoneType, extFields, width, height<br />
     *
     *          <b>For modify</b><br />
     *          <b>Required properties:</b> zoneId<br />
     *          <b>Optional properties:</b> publisherId, zoneName, type, extZoneType, extFields, width, height<br />
     *
     * @return boolean True if the operation was successful
     *
     */
    public function modify(&$oZone)
    {
        if (!isset($oZone->zoneId)) {
            // Add
            $oZone->setDefaultForAdd();
        } elseif (!$this->checkPermissions(
            $this->aAllowTraffickerAndAbovePerm,
            'zones',
            $oZone->zoneId,
            OA_PERM_ZONE_EDIT,
        )) {
            // Edit
            return false;
        }

        if ((!isset($oZone->zoneId) || isset($oZone->publisherId)) && !$this->checkPermissions(
            $this->aAllowTraffickerAndAbovePerm,
            'affiliates',
            $oZone->publisherId,
            OA_PERM_ZONE_ADD,
        )) {
            return false;
        }

        if (!empty($oZone->chainedZoneId)) {
            if (!$this->checkPermissions(
                $this->aAllowTraffickerAndAbovePerm,
                'zones',
                $oZone->chainedZoneId,
                OA_PERM_ZONE_EDIT,
            )) {
                return false;
            }
        }

        $zoneData = (array) $oZone;

        // Name
        $zoneData['zonename'] = $oZone->zoneName;
        $zoneData['affiliateid'] = $oZone->publisherId;
        $zoneData['delivery'] = $oZone->type;
        $zoneData['width'] = $oZone->width;
        $zoneData['height'] = $oZone->height;
        $zoneData['capping'] = max($oZone->capping, 0);
        $zoneData['session_capping'] = max($oZone->sessionCapping, 0);
        $zoneData['block'] = max($oZone->block, 0);
        $zoneData['chain'] = empty($oZone->chainedZoneId) ? null : 'zone:' . $oZone->chainedZoneId;

        if ($this->_validate($oZone)) {
            $oZoneType = $this->getPluginZoneType($oZone);
            if ($oZoneType instanceof ZoneTypeInterface) {
                $zoneData['delivery'] = $oZoneType->getDelivery();
                // Zones can be there without an identifier, which is then unknown
                $zoneData['ext_zonetype'] = $oZoneType->getExtZoneType() ?: null;
                if (null !== $oZoneType->getFixedSize()) {
                    [$zoneData['width'], $zoneData['height']] = $oZoneType->getFixedSize();
                }
            }

            $isNew = !isset($zoneData['zoneId']);
            $doZone = OA_Dal::factoryDO('zones');
            try {
                $aCurrentZone = $this->getCurrentZone($oZone) ?? [];
                $aZone = array_merge($aCurrentZone, array_filter($zoneData, static fn($value): bool => null !== $value));
                $oExtFields = ExtFields::create(
                    $oZoneType,
                    $oZone->extFields,
                    $aZone,
                    !$isNew && ZoneTypes::getForZone($aCurrentZone)->getExtZoneType() === $oZoneType?->getExtZoneType(),
                );
                $zoneData = array_merge($zoneData, $oExtFields?->prepare($aZone) ?? []);

                if ($isNew) {
                    $doZone->setFrom($zoneData);
                    $oZone->zoneId = $doZone->insert();
                } else {
                    $doZone->get($zoneData['zoneId']);
                    $doZone->setFrom($zoneData);
                    $doZone->update();
                }

                $oExtFields?->save((int) $oZone->zoneId);
            } catch (\RuntimeException $e) {
                if ($isNew && isset($oZone->zoneId)) {
                    // Don't leave an incomplete zone
                    $doZone->delete();
                    $oZone->zoneId = null;
                }
                $this->raiseError($e->getMessage());
                return false;
            }
            return true;
        }
        return false;
    }

    /**
     * This method deletes an existing zone.
     *
     * @access public
     *
     * @param integer $zoneId The ID of the zone to delete
     *
     * @return boolean True if the operation was successful
     *
     */
    public function delete($zoneId)
    {
        if (!$this->checkPermissions(
            $this->aAllowTraffickerAndAbovePerm,
            'zones',
            $zoneId,
            OA_PERM_ZONE_DELETE,
            OA_Permission::OPERATION_DELETE,
        )) {
            return false;
        }

        if (!$this->checkIdExistence('zones', $zoneId)) {
            return false;
        }
        $doZone = OA_Dal::factoryDO('zones');
        $doZone->zoneid = $zoneId;
        $result = $doZone->delete();

        if ($result) {
            return true;
        }
        $this->raiseError('Unknown zoneId Error');
        return false;
    }

    /**
     * This method returns ZoneInfo for a specified zone.
     *
     * @access public
     *
     * @param int $zoneId
     * @param OA_Dll_ZoneInfo &$oZone
     *
     * @return boolean
     */
    public function getZone($zoneId, &$oZone)
    {
        if ($this->checkIdExistence('zones', $zoneId)) {
            if (!$this->checkPermissions(null, 'zones', $zoneId)) {
                return false;
            }
            $doZone = OA_Dal::factoryDO('zones');
            $doZone->get($zoneId);
            $zoneData = $doZone->toArray();

            $oZone = new OA_Dll_ZoneInfo();

            $this->_setZoneDataFromArray($oZone, $zoneData);
            return true;
        }
        $this->raiseError('Unknown zoneId Error');
        return false;
    }

    /**
     * This method returns a list of zones for a publisher.
     *
     * @access public
     *
     * @param int $publisherId
     * @param array &$aZoneList
     *
     * @return boolean
     */
    public function getZoneListByPublisherId($publisherId, &$aZoneList)
    {
        $aZoneList = [];

        if (!$this->checkIdExistence('affiliates', $publisherId)) {
            return false;
        }

        if (!$this->checkPermissions(null, 'affiliates', $publisherId)) {
            return false;
        }

        $doZone = OA_Dal::factoryDO('zones');
        $doZone->affiliateid = $publisherId;
        $doZone->find();

        while ($doZone->fetch()) {
            $zoneData = $doZone->toArray();

            $oZone = new OA_Dll_ZoneInfo();
            $this->_setZoneDataFromArray($oZone, $zoneData);

            $aZoneList[] = $oZone;
        }
        return true;
    }

    /**
     * Returns the zones linked to a banner.
     *
     * @param int $bannerId
     * @param array &$aZoneList
     * @return boolean
     */
    public function getLinkedZonesByBannerId($bannerId, &$aZoneList)
    {
        $aZoneList = [];

        if (empty($bannerId)) {
            $this->checkIdExistence('banners', $bannerId);
            return false;
        }

        if (!$this->checkPermissions(null, 'banners', $bannerId)) {
            return false;
        }

        $doZone = OA_Dal::factoryDO('zones');
        $doAdZone = OA_Dal::factoryDO('ad_zone_assoc');
        $doAdZone->ad_id = $bannerId;
        $doZone->joinAdd($doAdZone);
        $doZone->find();

        while ($doZone->fetch()) {
            $oZone = new OA_Dll_ZoneInfo();
            $this->_setZoneDataFromArray($oZone, $doZone->toArray());
            $aZoneList[] = $oZone;
        }

        return true;
    }

    /**
     * This method returns daily statistics for a zone for a specified period.
     *
     * @access public
     *
     * @param integer $zoneId The ID of the zone to view statistics
     * @param date $oStartDate The date from which to get statistics (inclusive)
     * @param date $oEndDate The date to which to get statistics (inclusive)
     * @param bool $localTZ Should stats be using the manager TZ or UTC?
     * @param array $rsStatisticsData The data returned by the function
     *   <ul>
     *   <li><b>day date</b> The day
     *   <li><b>requests integer</b> The number of requests for the day
     *   <li><b>impressions integer</b> The number of impressions for the day
     *   <li><b>clicks integer</b> The number of clicks for the day
     *   <li><b>revenue decimal</b> The revenue earned for the day
     *   </ul>
     *
     * @return boolean True if the operation was successful and false if not.
     *
     */
    public function getZoneDailyStatistics($zoneId, $oStartDate, $oEndDate, $localTZ, &$rsStatisticsData)
    {
        if (!$this->checkStatisticsPermissions($zoneId)) {
            return false;
        }

        if ($this->_validateForStatistics($zoneId, $oStartDate, $oEndDate)) {
            $dalZone = new OA_Dal_Statistics_Zone();
            $rsStatisticsData = $dalZone->getZoneDailyStatistics(
                $zoneId,
                $oStartDate,
                $oEndDate,
                $localTZ,
            );

            return true;
        }
        return false;
    }

    /**
     * This method returns hourly statistics for a zone for a specified period.
     *
     * @access public
     *
     * @param integer $zoneId The ID of the zone to view statistics
     * @param date $oStartDate The date from which to get statistics (inclusive)
     * @param date $oEndDate The date to which to get statistics (inclusive)
     * @param bool $localTZ Should stats be using the manager TZ or UTC?
     * @param array $rsStatisticsData The data returned by the function
     *   <ul>
     *   <li><b>day date</b> The day
     *   <li><b>requests integer</b> The number of requests for the day
     *   <li><b>impressions integer</b> The number of impressions for the day
     *   <li><b>clicks integer</b> The number of clicks for the day
     *   <li><b>revenue decimal</b> The revenue earned for the day
     *   </ul>
     *
     * @return boolean True if the operation was successful and false if not.
     *
     */
    public function getZoneHourlyStatistics($zoneId, $oStartDate, $oEndDate, $localTZ, &$rsStatisticsData)
    {
        if (!$this->checkStatisticsPermissions($zoneId)) {
            return false;
        }

        if ($this->_validateForStatistics($zoneId, $oStartDate, $oEndDate)) {
            $dalZone = new OA_Dal_Statistics_Zone();
            $rsStatisticsData = $dalZone->getZoneHourlyStatistics(
                $zoneId,
                $oStartDate,
                $oEndDate,
                $localTZ,
            );

            return true;
        }
        return false;
    }

    /**
     * This method returns advertiser statistics for a zone for a specified period.
     *
     * @access public
     *
     * @param integer $zoneId The ID of the zone to view statistics
     * @param date $oStartDate The date from which to get statistics (inclusive)
     * @param date $oEndDate The date to which to get statistics (inclusive)
     * @param bool $localTZ Should stats be using the manager TZ or UTC?
     * @param array $rsStatisticsData The data returned by the function
     *   <ul>
     *   <li><b>advertiser ID integer</b> The ID of the advertiser
     *   <li><b>advertiserName string (255)</b> The name of the advertiser
     *   <li><b>requests integer</b> The number of requests for the advertiser
     *   <li><b>impressions integer</b> The number of impressions for the advertiser
     *   <li><b>clicks integer</b> The number of clicks for the advertiser
     *   <li>a<b>revenue decimal</b> The revenue earned for the advertiser
     *   </ul>
     *
     * @return boolean True if the operation was successful and false if not.
     *
     */

    public function getZoneAdvertiserStatistics($zoneId, $oStartDate, $oEndDate, $localTZ, &$rsStatisticsData)
    {
        if (!$this->checkStatisticsPermissions($zoneId)) {
            return false;
        }

        if ($this->_validateForStatistics($zoneId, $oStartDate, $oEndDate)) {
            $dalZone = new OA_Dal_Statistics_Zone();
            $rsStatisticsData = $dalZone->getZoneAdvertiserStatistics(
                $zoneId,
                $oStartDate,
                $oEndDate,
                $localTZ,
            );

            return true;
        }
        return false;
    }

    /**
     * This method returns campaign statistics for a zone for a specified period.
     *
     * @access public
     *
     * @param integer $zoneId The ID of the zone to view statistics
     * @param date $oStartDate The date from which to get statistics (inclusive)
     * @param date $oEndDate The date to which to get statistics (inclusive)
     * @param bool $localTZ Should stats be using the manager TZ or UTC?
     * @param array $rsStatisticsData The data returned by the function
     *   <ul>
     *   <li><b>campaignID integer</b> The ID of the campaign
     *   <li><b>campaignName string</b> The name of the campaign
     *   <li><b>advertiserID integer</b> The ID advertiser
     *   <li><b>advertiserName string</b> The name advertiser
     *   <li><b>requests integer</b> The number of requests for the campaign
     *   <li><b>impressions integer</b> The number of impressions for the campaign
     *   <li><b>clicks integer</b> The number of clicks for the campaign
     *   <li><b>revenue decimal</b> The revenue earned for the campaign
     *   </ul>
     *
     * @return boolean True if the operation was successful and false if not.
     *
     */
    public function getZoneCampaignStatistics($zoneId, $oStartDate, $oEndDate, $localTZ, &$rsStatisticsData)
    {
        if (!$this->checkStatisticsPermissions($zoneId)) {
            return false;
        }

        if ($this->_validateForStatistics($zoneId, $oStartDate, $oEndDate)) {
            $dalZone = new OA_Dal_Statistics_Zone();
            $rsStatisticsData = $dalZone->getZoneCampaignStatistics(
                $zoneId,
                $oStartDate,
                $oEndDate,
                $localTZ,
            );

            return true;
        }
        return false;
    }

    /**
     * This method returns banner statistics for a zone for a specified period.
     *
     * @access public
     *
     * @param integer $zoneId The ID of the zone to view statistics
     * @param date $oStartDate The date from which to get statistics (inclusive)
     * @param date $oEndDate The date to which to get statistics (inclusive)
     * @param bool $localTZ Should stats be using the manager TZ or UTC?
     * @param array $rsStatisticsData The data returned by the function
     *   <ul>
     *   <li><b>bannerID integer</b> The ID of the banner
     *   <li><b>bannerName string (255)</b> The name of the banner
     *   <li><b>campaignID integer</b> The ID of the banner
     *   <li><b>campaignName string (255)</b> The name of the banner
     *   <li><b>advertiserID integer</b> The ID of the advertiser
     *   <li><b>advertiserName string</b> The name of the advertiser
     *   <li><b>requests integer</b> The number of requests for the banner
     *   <li><b>impressions integer</b> The number of impressions for the banner
     *   <li><b>clicks integer</b> The number of clicks for the banner
     *   <li><b>revenue decimal</b> The revenue earned for the banner
     *   </ul>
     *
     * @return boolean True if the operation was successful and false if not.
     *
     */
    public function getZoneBannerStatistics($zoneId, $oStartDate, $oEndDate, $localTZ, &$rsStatisticsData)
    {
        if (!$this->checkStatisticsPermissions($zoneId)) {
            return false;
        }

        if ($this->_validateForStatistics($zoneId, $oStartDate, $oEndDate)) {
            $dalZone = new OA_Dal_Statistics_Zone();
            $rsStatisticsData = $dalZone->getZoneBannerStatistics(
                $zoneId,
                $oStartDate,
                $oEndDate,
                $localTZ,
            );

            return true;
        }
        return false;
    }

    /**
     * A method to link a banner to a zone
     *
     * @param int $zoneId
     * @param int $bannerId
     * @return bool
     */
    public function linkBanner($zoneId, $bannerId)
    {
        if ($this->checkIdExistence('zones', $zoneId)) {
            $doZones = OA_Dal::staticGetDO('zones', $zoneId);
            if (!$this->checkPermissions(null, 'affiliates', $doZones->affiliateid, OA_PERM_ZONE_LINK)) {
                return false;
            }

            if ($this->checkIdExistence('banners', $bannerId)) {
                $aLinkedAds = Admin_DA::getAdZones(['zone_id' => $zoneId], false, 'ad_id');
                if (!isset($aLinkedAds[$bannerId])) {
                    $result = Admin_DA::addAdZone(['zone_id' => $zoneId, 'ad_id' => $bannerId]);

                    if (PEAR::isError($result)) {
                        $this->raiseError($result->getMessage());
                        return false;
                    }

                    return true;
                }
                // Already linked
                return true;
            }
        }

        return false;
    }

    /**
     * A method to link a campaign to a zone
     *
     * @param int $zoneId
     * @param int $campaignId
     * @return bool
     */
    public function linkCampaign($zoneId, $campaignId)
    {
        if ($this->checkIdExistence('zones', $zoneId)) {
            $doZones = OA_Dal::staticGetDO('zones', $zoneId);
            if (!$this->checkPermissions(null, 'affiliates', $doZones->affiliateid, OA_PERM_ZONE_LINK)) {
                return false;
            }

            if ($this->checkIdExistence('campaigns', $campaignId)) {
                if (!Admin_DA::canLinkPlacementToZone($zoneId, $campaignId)) {
                    $this->raiseError('Access forbidden');
                    return false;
                }

                $aLinkedPlacements = Admin_DA::getPlacementZones(['zone_id' => $zoneId], false, 'placement_id');
                if (!isset($aLinkedPlacements[$campaignId])) {
                    $result = Admin_DA::addPlacementZone(['zone_id' => $zoneId, 'placement_id' => $campaignId]);

                    if (PEAR::isError($result)) {
                        $this->raiseError($result->getMessage());
                        return false;
                    }

                    MAX_addLinkedAdsToZone($zoneId, $campaignId);
                    return true;
                }
                // Already linked
                return true;
            }
        }

        return false;
    }

    /**
     * A method to unlink a banner from a zone
     *
     * @param int $zoneId
     * @param int $bannerId
     * @return bool
     */
    public function unlinkBanner($zoneId, $bannerId)
    {
        if ($this->checkIdExistence('zones', $zoneId) &&
            $this->checkIdExistence('banners', $bannerId)) {
            $doZones = OA_Dal::staticGetDO('zones', $zoneId);
            if (!$this->checkPermissions(null, 'affiliates', $doZones->affiliateid, OA_PERM_ZONE_LINK)) {
                return false;
            }

            // $result will be true on success, false on failure and 0 on no rows affected.
            $result = Admin_DA::deleteAdZones(['zone_id' => $zoneId, 'ad_id' => $bannerId]);
            if ($result === 0) {
                $this->raiseError('Unknown link for zoneId and bannerId Error');
                return false;
            }
            return $result;
        }
    }

    /**
     * A method to unlink a campaign from a zone
     *
     * @param int $zoneId
     * @param int $campaignId
     * @return bool
     */
    public function unlinkCampaign($zoneId, $campaignId)
    {
        if ($this->checkIdExistence('zones', $zoneId) &&
            $this->checkIdExistence('campaigns', $campaignId)) {
            $doZones = OA_Dal::staticGetDO('zones', $zoneId);
            if (!$this->checkPermissions(null, 'affiliates', $doZones->affiliateid, OA_PERM_ZONE_LINK)) {
                return false;
            }

            $result = Admin_DA::deletePlacementZones(['zone_id' => $zoneId, 'placement_id' => $campaignId]);
            if ($result === 0) {
                $this->raiseError('Unknown link for zoneId and campaignId Error');
                return false;
            }
            return $result;
        }

        return false;
    }

    public function generateTags($zoneId, $codeType, $aParams = [])
    {
        // Backwards Compatibity Array for code types
        $aBackwardsCompatibityTypes = [
            'adframe' => 'invocationTags:oxInvocationTags:adframe',
            'adjs' => 'invocationTags:oxInvocationTags:adjs',
            'adlayer' => 'invocationTags:oxInvocationTags:adlayer',
            'adview' => 'invocationTags:oxInvocationTags:adview',
            'adviewnocookies' => 'invocationTags:oxInvocationTags:adviewnocookies',
            'local' => 'invocationTags:oxInvocationTags:local',
            'popup' => 'invocationTags:oxInvocationTags:popup',
            'xmlrpc' => 'invocationTags:oxInvocationTags:xmlrpc',
        ];
        // Translate old code type to new Component Identifier
        if (array_key_exists($codeType, $aBackwardsCompatibityTypes)) {
            $codeType = $aBackwardsCompatibityTypes[$codeType];
        }
        if ($this->checkIdExistence('zones', $zoneId)) {
            $doZones = OA_Dal::staticGetDO('zones', $zoneId);
            if (!$this->checkPermissions(null, 'affiliates', $doZones->affiliateid, OA_PERM_ZONE_INVOCATION)) {
                return false;
            }
            $aAllowedTags = $this->getAllowedTags();
            if (!in_array($codeType, $aAllowedTags)) {
                $this->raiseError('Field \'codeType\' must be one of the enum: ' . implode(', ', $aAllowedTags));
                return false;
            }
            if (!ZoneTypes::getForZone($doZones->toArray())->acceptsInvocationTag($codeType)) {
                $this->raiseError('This code type can\'t be used for the type of the zone');
                return false;
            }
            if (!empty($codeType)) {
                require_once MAX_PATH . '/lib/max/Admin/Invocation.php';

                $maxInvocation = new MAX_Admin_Invocation();

                // factory plugin for this $codetype
                RV::disableErrorHandling();
                $invocationTag = OX_Component::factoryByComponentIdentifier($codeType);
                RV::enableErrorHandling();
                if ($invocationTag === false) {
                    $this->raiseError('Error while factory invocationTag plugin');
                    return false;
                }
                $invocationTag->setInvocation($maxInvocation);

                $aParams['zoneid'] = $zoneId;
                $aParams['codetype'] = $codeType;

                $buffer = $maxInvocation->generateInvocationCode($invocationTag, $aParams);

                return $buffer;
            }
            $this->raiseError('Parameter codeType wrong');
        }

        return false;
    }

    /**
     * Returns array of allowed invocation tags
     *
     * @return array of allowed invocation tags (strings)
     */
    public function getAllowedTags()
    {
        $aAllowedTags = [];
        $invocationTags = OX_Component::getComponents('invocationTags');
        foreach ($invocationTags as $pluginKey => $invocationTag) {
            if ($invocationTag->isAllowed(null, null)) {
                $aAllowedTags[] = $pluginKey;
            }
        }
        return $aAllowedTags;
    }
}
