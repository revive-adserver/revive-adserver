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

/**
 * @package    OpenXDll
 *
 */

// Require the following classes:
require_once MAX_PATH . '/lib/OA/Dll.php';
require_once MAX_PATH . '/lib/OA/Dll/BannerInfo.php';
require_once MAX_PATH . '/lib/OA/Dll/TargetingInfo.php';
require_once MAX_PATH . '/lib/OA/Dal/Statistics/Banner.php';
require_once MAX_PATH . '/lib/OA/Creative/File.php';
require_once MAX_PATH . '/lib/max/other/lib-acl.inc.php';


/**
 * The OA_Dll_Banner class extends the OA_Dll class.
 *
 */

class OA_Dll_Banner extends OA_Dll
{
    /**
     * @var OA_Creative_File
     */
    public $oImage;
    /**
     * @var OA_Creative_File
     */
    public $oBackupImage;

    public static function getAllowedStorageTypes(): array
    {
        $allowedBanners = $GLOBALS['_MAX']['CONF']['allowedBanners'];
        $allowedBanners['txt'] = $allowedBanners['text'];
        unset($allowedBanners['text']);

        return array_keys(array_filter($allowedBanners));
    }

    /**
     * Check banner storage configuration, allowing existing banners to retain their type.
     */
    public static function isStorageTypeAllowed($storageType, $currentStorageType = null): bool
    {
        if (!is_string($storageType) || $storageType === '') {
            return false;
        }

        return $storageType === $currentStorageType
            || in_array($storageType, self::getAllowedStorageTypes(), true);
    }

    /**
     * The type of the banners that don't choose one, null for the storage types without plugins
     */
    private static function getDefaultExtBannerType(string $storageType): ?string
    {
        return match ($storageType) {
            'html' => 'bannerTypeHtml:oxHtml:genericHtml',
            'txt' => 'bannerTypeText:oxText:genericText',
            default => null,
        };
    }

    private static function getExtBannerTypeComponent(?string $extBannerType): ?OX_Component
    {
        return OX_Component::factoryByComponentIdentifier($extBannerType) ?: null;
    }

    /**
     * Validates the type added by a plugin: the current one is always accepted, even if its
     * plugin is missing, so that a banner can be read and sent back
     */
    private function validateExtBannerType(OA_Dll_BannerInfo $oBanner, ?string $currentType): bool
    {
        if (!$this->checkStructureNotRequiredStringField($oBanner, 'extBannerType', 255)) {
            return false;
        }

        $extBannerType = $oBanner->extBannerType ?? '';
        if ('' === $extBannerType || $extBannerType === $currentType) {
            return true;
        }

        $extension = match ($oBanner->storageType) {
            'html' => 'bannerTypeHtml',
            'txt' => 'bannerTypeText',
            default => null,
        };
        if (null === $extension) {
            $this->raiseError('Field \'extBannerType\' can\'t be used when \'storageType\' is ' . $oBanner->storageType);
            return false;
        }

        $oComponent = OX_Component::getComponents($extension)[$extBannerType] ?? null;
        if ($oComponent?->getStorageType() !== $oBanner->storageType) {
            $this->raiseError('Field \'extBannerType\' is not an available type of ' . $oBanner->storageType . ' banners: ' . $extBannerType);
            return false;
        }

        if ($extBannerType !== self::getDefaultExtBannerType($oBanner->storageType) && !ExtFields::isSupported($oComponent)) {
            $this->raiseError('Field \'extBannerType\' is a type that can\'t be set through the API: ' . $extBannerType);
            return false;
        }

        return true;
    }

    /**
     * The types of banners that can be set, with the fields of their plugins
     *
     * @param array|null &$aTypes
     *
     * @return boolean
     */
    public function getBannerTypes(&$aTypes)
    {
        $aTypes = [];
        $aStorageTypes = [
            'sql' => 'strMySQLBanner',
            'web' => 'strWebBanner',
            'url' => 'strURLBanner',
            'html' => 'bannerTypeHtml',
            'txt' => 'bannerTypeText',
        ];

        foreach (array_intersect_key($aStorageTypes, array_flip(self::getAllowedStorageTypes())) as $storageType => $value) {
            $default = self::getDefaultExtBannerType($storageType);
            if (null === $default) {
                $aTypes[] = ['storageType' => $storageType, 'name' => $GLOBALS[$value] ?? $storageType];
                continue;
            }

            foreach (OX_Component::getComponents($value) as $extBannerType => $oComponent) {
                $isSupported = ExtFields::isSupported($oComponent);
                if ($isSupported || $extBannerType === $default) {
                    $aTypes[] = [
                        'storageType' => $storageType,
                        'extBannerType' => $extBannerType,
                        'name' => $oComponent->getOptionDescription(),
                        'extFields' => $isSupported ? ExtFields::describe($oComponent) : [],
                    ];
                }
            }
        }

        return true;
    }

    /**
     * This method sets BannerInfo from a data array.
     *
     * @access private
     *
     * @param OA_Dll_BannerInfo &$oBanner
     * @param array $bannerData
     *
     * @return boolean
     */
    public function _setBannerDataFromArray(&$oBanner, $bannerData)
    {
        $bannerData['htmlTemplate'] = $bannerData['htmltemplate'];
        $bannerData['imageURL'] = $bannerData['imageurl'];
        $bannerData['storageType'] = $bannerData['storagetype'];
        $bannerData['bannerName'] = $bannerData['description'];
        $bannerData['campaignId'] = $bannerData['campaignid'];
        $bannerData['bannerId'] = $bannerData['bannerid'];
        $bannerData['bannerText'] = $bannerData['bannertext'];
        $bannerData['sessionCapping'] = $bannerData['session_capping'];
        $bannerData['extBannerType'] = $bannerData['ext_bannertype'] ?: null;
        if ($oBanner instanceof OA_Dll_BannerInfo && isset($bannerData['extBannerType'])) {
            $bannerData['extFields'] = ExtFields::read(self::getExtBannerTypeComponent($bannerData['extBannerType']), $bannerData);
        }

        $oBanner->readDataFromArray($bannerData);
        return true;
    }

    public function _validateImage($aImage, &$oImage)
    {
        $maxFilesize = (int) ($GLOBALS['_MAX']['CONF']['store']['maxFilesize'] ?? 0);

        if (empty($aImage['filename'])) {
            $this->raiseError("Image filename empty");
            return false;
        }
        if (empty($aImage['content'])) {
            $this->raiseError("Image content empty");
            return false;
        }
        $oImage = OA_Creative_File::factoryString($aImage['filename'], $aImage['content']);
        if (PEAR::isError($oImage)) {
            $this->raiseError($oImage->getMessage());
            return false;
        }
        return true;
    }

    /**
     * This method performs data validation for a banner, for example to check
     * that an email address is an email address. Where necessary, the method connects
     * to the OA_Dal to obtain information for other business validations.
     *
     * @access private
     *
     * @param OA_Dll_BannerInfo &$oBanner  Banner object.
     *
     * @return boolean  Returns false if fields are not valid and true if valid.
     *
     */
    public function _validate(&$oBanner)
    {
        // Clean up
        $this->oImage = null;
        $this->oBackupImage = null;

        if (isset($oBanner->bannerId)) {
            // When modifying a banner, check correct field types are used and the bannerID exists.
            if (!$this->checkStructureNotRequiredIntegerField($oBanner, 'campaignId') ||
                !$this->checkStructureRequiredIntegerField($oBanner, 'bannerId') ||
                !$this->checkIdExistence('banners', $oBanner->bannerId)) {
                return false;
            }
        } elseif (!$this->checkStructureRequiredIntegerField($oBanner, 'campaignId')) {
            // When adding a banner, check that the required field 'campaignId' is correct.
            return false;
        }

        if (isset($oBanner->campaignId) &&
            !$this->checkIdExistence('campaigns', $oBanner->campaignId)) {
            return false;
        }

        // Check that storage type is allowed
        if (!isset($oBanner->bannerId)) {
            if (!self::isStorageTypeAllowed($oBanner->storageType ?? null)) {
                $storageTypes = self::getAllowedStorageTypes();
                $this->raiseError('Field \'storageType\' must be one of the enum: ' . implode(', ', $storageTypes));
                return false;
            }
            $contentType = '';
            $currentType = null;
        } else {
            $doBanners = OA_Dal::staticGetDO('banners', $oBanner->bannerId);
            $oBanner->storageType = $doBanners->storagetype;
            $contentType = $doBanners->contenttype;
            $currentType = $doBanners->ext_bannertype;
        }

        if (!$this->validateExtBannerType($oBanner, $currentType)) {
            return false;
        }

        // Check that image is provided when storagetype is sql or web
        if ($oBanner->storageType == 'sql' || $oBanner->storageType == 'web') {
            if (isset($oBanner->aImage)) {
                if (!$this->_validateImage($oBanner->aImage, $this->oImage)) {
                    return false;
                }
                $contentType = $this->oImage->contentType;
            } elseif (!isset($oBanner->bannerId)) {
                $this->raiseError('Field \'aImage\' must not be empty');
                return false;
            }
        }
        return !(!$this->checkStructureNotRequiredStringField($oBanner, 'bannerName', 255) ||
            !$this->checkStructureNotRequiredStringField($oBanner, 'imageURL', 255) ||
            !$this->checkStructureNotRequiredStringField($oBanner, 'htmlTemplate') ||
            !$this->checkStructureNotRequiredIntegerField($oBanner, 'width') ||
            !$this->checkStructureNotRequiredIntegerField($oBanner, 'height') ||
            !$this->checkStructureNotRequiredIntegerField($oBanner, 'weight') ||
            !$this->checkStructureNotRequiredStringField($oBanner, 'target') ||
            !$this->checkStructureNotRequiredStringField($oBanner, 'url') ||
            !$this->checkStructureNotRequiredStringField($oBanner, 'bannerText') ||
            !$this->checkStructureNotRequiredBooleanField($oBanner, 'active') ||
            !$this->checkStructureNotRequiredStringField($oBanner, 'adserver') ||
            !$this->checkStructureNotRequiredIntegerField($oBanner, 'capping') ||
            !$this->checkStructureNotRequiredIntegerField($oBanner, 'sessionCapping') ||
            !$this->checkStructureNotRequiredIntegerField($oBanner, 'block') ||
            !$this->checkStructureNotRequiredStringField($oBanner, 'comments') ||
            !$this->checkStructureNotRequiredStringField($oBanner, 'alt'));
    }

    /**
     * This method performs data validation for statistics methods(bannerId, date).
     *
     * @access private
     *
     * @param integer  $bannerId
     * @param date     $oStartDate
     * @param date     $oEndDate
     *
     * @return boolean
     *
     */
    public function _validateForStatistics($bannerId, $oStartDate, $oEndDate)
    {
        return $this->checkIdExistence('banners', $bannerId) && $this->checkDateOrder($oStartDate, $oEndDate);
    }

    /**
     * This function calls a method in the OA_Dll class which checks permissions.
     *
     * @access public
     *
     * @param integer $advertiserId  Banner ID
     *
     * @return boolean  False if access is denied and true if allowed.
     */
    public function checkStatisticsPermissions($bannerId)
    {
        return $this->checkPermissions(
            [OA_ACCOUNT_ADMIN, OA_ACCOUNT_MANAGER, OA_ACCOUNT_ADVERTISER],
            'banners',
            $bannerId,
        );
    }

    /**
     * This method modifies an existing banner. Undefined fields do not change
     * and defined fields with a NULL value also remain unchanged.
     *
     * @access public
     *
     * @param OA_Dll_BannerInfo &$oBanner <br />
     *          <b>For adding</b><br />
     *          <b>Required properties:</b> campaignId<br />
     *          <b>Optional properties:</b> bannerName, storageType, extBannerType, extFields, imageURL, htmlTemplate, width, height, weight, url, alt<br />
     *
     *          <b>For modify</b><br />
     *          <b>Required properties:</b> bannerId<br />
     *          <b>Optional properties:</b> campaignId, bannerName, storageType, extBannerType, extFields, imageURL, htmlTemplate, width, height, weight, url, altText<br />
     *
     * @return boolean  True if the operation was successful
     *
     */
    public function modify(&$oBanner)
    {
        if (!isset($oBanner->bannerId)) {
            // Add
            $oBanner->setDefaultForAdd();
        } elseif (!$this->checkPermissions(
            $this->aAllowAdvertiserAndAbovePerm,
            'banners',
            $oBanner->bannerId,
            OA_PERM_BANNER_EDIT,
        )) {
            // Edit
            return false;
        }

        if (isset($oBanner->bannerId, $oBanner->status)) {
            $doBanner = OA_Dal::staticGetDO('banners', $oBanner->bannerId);

            if ($doBanner && (int) $oBanner->status !== (int) $doBanner->status && !$this->checkPermissions(
                null,
                'banners',
                $oBanner->bannerId,
                OA_ENTITY_STATUS_RUNNING == $oBanner->status ? OA_PERM_BANNER_ACTIVATE : OA_PERM_BANNER_DEACTIVATE,
            )) {
                return false;
            }
        }

        if ((!isset($oBanner->bannerId) || isset($oBanner->campaignId)) && !$this->checkPermissions(
            $this->aAllowAdvertiserAndAbovePerm,
            'campaigns',
            $oBanner->campaignId,
            OA_PERM_BANNER_ADD,
        )) {
            return false;
        }

        $bannerData = (array) $oBanner;

        // Name
        $bannerData['bannerid'] = $oBanner->bannerId;
        $bannerData['campaignid'] = $oBanner->campaignId;
        $bannerData['description'] = $oBanner->bannerName;
        $bannerData['storagetype'] = $oBanner->storageType;
        $bannerData['imageurl'] = $oBanner->imageURL;
        $bannerData['htmltemplate'] = $oBanner->htmlTemplate;
        $bannerData['alt'] = $oBanner->alt;

        $bannerData['capping'] = max($oBanner->capping, 0);
        $bannerData['session_capping'] = max($oBanner->sessionCapping, 0);
        $bannerData['block'] = max($oBanner->block, 0);

        if ($this->_validate($oBanner)) {
            $bannerData['storagetype'] = $oBanner->storageType;
            $bannerData['bannertext'] = $oBanner->bannerText;

            // Set iframe friendliness only for new html banners
            if (!isset($oBanner->bannerId)) {
                $bannerData['iframe_friendly'] = $bannerData['storagetype'] === 'html';
            }

            // Keep the current type, unless another one is sent
            $aBanner = isset($oBanner->bannerId)
                ? OA_Dal::staticGetDO('banners', $oBanner->bannerId)->toArray()
                : [];
            $currentType = $aBanner['ext_bannertype'] ?? null;
            $bannerData['ext_bannertype'] = ($oBanner->extBannerType ?? '')
                ?: $currentType
                ?: self::getDefaultExtBannerType($bannerData['storagetype']);
            if (!empty($currentType) && $bannerData['ext_bannertype'] !== $currentType) {
                // The parameters of the previous type can't be used by the new one
                $bannerData['parameters'] = serialize(null);
            } elseif (min($aBanner['width'] ?? 0, $aBanner['height'] ?? 0) < -1) {
                // The types without a size of their own have a special one, which can't change
                $bannerData['width'] = $bannerData['height'] = null;
            }

            switch ($bannerData['storagetype']) {
                case 'html':
                case 'txt':
                    $bannerData['contenttype'] = $bannerData['storagetype'];
                    break;
                case 'sql':
                case 'web':
                    if (!empty($oBanner->aImage)) {
                        $this->oImage->store($bannerData['storagetype']);
                        $bannerData['contenttype'] = $this->oImage->contentType;
                        $bannerData['filename'] = $this->oImage->fileName;
                        $bannerData['width'] = $this->oImage->width;
                        $bannerData['height'] = $this->oImage->height;
                    }
                    break;
                case 'url':
                    $bannerData['contenttype'] = OA_Creative_File::staticGetContentTypeByExtension($oBanner->imageURL);
                    break;
            }

            $isNew = !isset($bannerData['bannerId']);
            $doBanner = OA_Dal::factoryDO('banners');
            try {
                $aBanner = array_merge($aBanner, array_filter($bannerData, static fn ($value): bool => null !== $value));
                $oExtFields = ExtFields::create(
                    self::getExtBannerTypeComponent($bannerData['ext_bannertype']),
                    $oBanner->extFields,
                    $aBanner,
                    !$isNew && $bannerData['ext_bannertype'] === $currentType,
                );
                $bannerData = array_merge($bannerData, $oExtFields?->prepare($aBanner) ?? []);

                if ($isNew) {
                    $doBanner->setFrom($bannerData);
                    $oBanner->bannerId = $doBanner->insert();
                } else {
                    $aOldAd = Admin_DA::getAd($bannerData['bannerId']);
                    $doBanner->get($bannerData['bannerId']);
                    $doBanner->setFrom($bannerData);
                    $doBanner->update();

                    $aAd = Admin_DA::getAd($bannerData['bannerId']);
                    if ($aAd['width'] != $aOldAd['width']
                        || $aAd['height'] != $aOldAd['height']
                        || $aAd['ext_bannertype'] !== $aOldAd['ext_bannertype']
                    ) {
                        MAX_adjustAdZones($bannerData['bannerId']);
                        MAX_addDefaultPlacementZones($bannerData['bannerId'], $aAd['placement_id']);
                    }
                }

                $oExtFields?->save((int) $oBanner->bannerId);
            } catch (\RuntimeException $e) {
                if ($isNew && isset($oBanner->bannerId)) {
                    // Don't leave an incomplete banner
                    $doBanner->delete();
                    $oBanner->bannerId = null;
                }
                $this->raiseError($e->getMessage());
                return false;
            }
            return true;
        }
        return false;
    }

    /**
     * This method deletes an existing banner.
     *
     * @access public
     *
     * @param integer $bannerId  The ID of the banner to delete.
     *
     * @return boolean  True if the operation was successful
     *
     */
    public function delete($bannerId)
    {
        if (!$this->checkPermissions(
            [OA_ACCOUNT_ADMIN, OA_ACCOUNT_MANAGER],
            'banners',
            $bannerId,
            null,
            OA_Permission::OPERATION_DELETE,
        )) {
            return false;
        }

        if (isset($bannerId)) {
            $doBanner = OA_Dal::factoryDO('banners');
            $doBanner->bannerid = $bannerId;
            $result = $doBanner->delete();
        } else {
            $result = false;
        }

        if ($result) {
            return true;
        }
        $this->raiseError('Unknown bannerId Error');
        return false;
    }

    /**
     * This method returns BannerInfo for a specified banner.
     *
     * @access public
     *
     * @param int $bannerId
     * @param OA_Dll_BannerInfo &$oBanner
     *
     * @return boolean
     */
    public function getBanner($bannerId, &$oBanner)
    {
        if ($this->checkIdExistence('banners', $bannerId)) {
            if (!$this->checkPermissions(null, 'banners', $bannerId, null, $operationAccessType = OA_Permission::OPERATION_VIEW)) {
                return false;
            }
            $doBanner = OA_Dal::factoryDO('banners');
            $doBanner->get($bannerId);
            $bannerData = $doBanner->toArray();

            $oBanner = new OA_Dll_BannerInfo();

            $this->_setBannerDataFromArray($oBanner, $bannerData);
            return true;
        }
        $this->raiseError('Unknown bannerId Error');
        return false;
    }


    public function getBannerTargeting($bannerId, &$aBannerList)
    {
        if ($this->checkIdExistence('banners', $bannerId)) {
            if (!$this->checkPermissions(null, 'banners', $bannerId)) {
                return false;
            }
            $aBannerList = [];

            $doBannerTargeting = OA_Dal::factoryDO('acls');
            $doBannerTargeting->bannerid = $bannerId;
            $doBannerTargeting->find();

            while ($doBannerTargeting->fetch()) {
                $bannerTargetingData = $doBannerTargeting->toArray();

                $oBannerTargeting = new OA_Dll_TargetingInfo();
                $this->_setBannerDataFromArray($oBannerTargeting, $bannerTargetingData);

                $aBannerList[$bannerTargetingData['executionorder']] = $oBannerTargeting;
            }

            return true;
        }
        $this->raiseError('Unknown bannerId Error');
        return false;
    }

    public function _validateTargeting($oTargeting)
    {
        if (!isset($oTargeting->data)) {
            $this->raiseError('Field \'data\' in structure does not exists');
            return false;
        }

        if (!$this->checkStructureRequiredStringField($oTargeting, 'logical', 255) ||
            !$this->checkStructureRequiredStringField($oTargeting, 'type', 255) ||
            !$this->checkStructureRequiredStringField($oTargeting, 'comparison', 255) ||
            !$this->checkStructureNotRequiredStringField($oTargeting, 'data')) {
            return false;
        }

        // Check that each of the specified targeting plugins are available
        $oPlugin = OX_Component::factoryByComponentIdentifier($oTargeting->type);
        if ($oPlugin === false) {
            $this->raiseError('Unknown targeting plugin: ' . $oTargeting->type);
            return false;
        }

        return true;
    }

    public function setBannerTargeting($bannerId, &$aTargeting)
    {
        if ($this->checkIdExistence('banners', $bannerId)) {
            if (!$this->checkPermissions(null, 'banners', $bannerId)) {
                return false;
            }

            $aTargetingArray = [];
            foreach ($aTargeting as $executionOrder => $oTargeting) {
                // Prepend "deliveryLimitations:" to any component-identifiers
                // (for 2.6 backwards compatibility)
                if (!str_starts_with($oTargeting->type, 'deliveryLimitations:')) {
                    $aTargeting[$executionOrder]->type = 'deliveryLimitations:' .
                        $aTargeting[$executionOrder]->type;
                }

                if (!$this->_validateTargeting($oTargeting)) {
                    return false;
                }

                $aTargetingArray[] = $oTargeting->toArray();
            }

            $res = OX_AclCheckInputsFields($aTargetingArray, 'banner-acl.php', ['bannerid' => $bannerId]);
            if ($res !== true) {
                $this->raiseError($res[0]);
                return false;
            }

            $doBannerTargeting = OA_Dal::factoryDO('acls');
            $doBannerTargeting->bannerid = $bannerId;
            $doBannerTargeting->find();
            $doBannerTargeting->delete();

            // Create the new targeting options
            $executionOrder = 0;
            $aAcls = [];
            foreach ($aTargetingArray as $bannerTargetingData) {
                $doAcl = OA_Dal::factoryDO('acls');
                $doAcl->setFrom($bannerTargetingData);
                $doAcl->bannerid = $bannerId;
                $doAcl->executionorder = $executionOrder;
                $doAcl->insert();
                $aAcls[$executionOrder] = $doAcl->toArray();
                $executionOrder++;
            }

            // Recompile the banner's compiledlimitations
            $doBanner = OA_Dal::factoryDO('banners');
            $doBanner->get($bannerId);
            $doBanner->compiledlimitation = OA_aclGetSLimitationFromAAcls($aAcls);
            $doBanner->acl_plugins = MAX_AclGetPlugins($aAcls);
            $doBanner->acls_updated = gmdate(OA_DATETIME_FORMAT);
            $doBanner->update();

            return true;
        }
        $this->raiseError('Unknown bannerId Error');
        return false;
    }

    /**
     * This method returns a list of banners for a specified campaign.
     *
     * @access public
     *
     * @param int $campaignId
     * @param array &$aBannerList
     *
     * @return boolean
     */
    public function getBannerListByCampaignId($campaignId, &$aBannerList)
    {
        $aBannerList = [];

        if (!$this->checkIdExistence('campaigns', $campaignId)) {
            return false;
        }

        if (!$this->checkPermissions(null, 'campaigns', $campaignId)) {
            return false;
        }

        $doBanner = OA_Dal::factoryDO('banners');
        $doBanner->campaignid = $campaignId;
        $doBanner->find();

        while ($doBanner->fetch()) {
            $bannerData = $doBanner->toArray();

            $oBanner = new OA_Dll_BannerInfo();
            $this->_setBannerDataFromArray($oBanner, $bannerData);

            $aBannerList[] = $oBanner;
        }
        return true;
    }

    /**
     * Returns the banners linked to a zone.
     *
     * @param int $zoneId
     * @param array &$aBannerList
     * @return boolean
     */
    public function getLinkedBannersByZone($zoneId, &$aBannerList)
    {
        $aBannerList = [];

        if (empty($zoneId)) {
            $this->checkIdExistence('zones', $zoneId);
            return false;
        }

        if (!$this->checkPermissions(null, 'zones', $zoneId)) {
            return false;
        }

        $doBanner = OA_Dal::factoryDO('banners');
        $doAdZone = OA_Dal::factoryDO('ad_zone_assoc');
        $doAdZone->zone_id = $zoneId;
        $doBanner->joinAdd($doAdZone);
        $doBanner->find();

        while ($doBanner->fetch()) {
            $oBanner = new OA_Dll_BannerInfo();
            $this->_setBannerDataFromArray($oBanner, $doBanner->toArray());
            $aBannerList[] = $oBanner;
        }

        return true;
    }

    /**
     * This method returns daily statistics for a banner for a specified period.
     *
     * @access public
     *
     * @param integer $bannerId The ID of the banner to view statistics for
     * @param date $oStartDate The date from which to get statistics (inclusive)
     * @param date $oEndDate The date to which to get statistics (inclusive)
     * @param bool $localTZ Should stats be using the manager TZ or UTC?
     * @param array &$rsStatisticsData The data returned by the function
     *   <ul>
     *   <li><b>day date</b> The day
     *   <li><b>requests integer</b> The number of requests for the day
     *   <li><b>impressions integer</b> The number of impressions for the day
     *   <li><b>clicks integer</b> The number of clicks for the day
     *   <li><b>revenue decimal</b> The revenue earned for the day
     *   </ul>
     *
     * @return boolean  True if the operation was successful and false if not.
     *
     */
    public function getBannerDailyStatistics($bannerId, $oStartDate, $oEndDate, $localTZ, &$rsStatisticsData)
    {
        if (!$this->checkStatisticsPermissions($bannerId)) {
            return false;
        }

        if ($this->_validateForStatistics($bannerId, $oStartDate, $oEndDate)) {
            $dalBanner = new OA_Dal_Statistics_Banner();
            $rsStatisticsData = $dalBanner->getBannerDailyStatistics($bannerId, $oStartDate, $oEndDate, $localTZ);

            return true;
        }
        return false;
    }

    /**
     * This method returns hourly statistics for a banner for a specified period.
     *
     * @access public
     *
     * @param integer $bannerId The ID of the banner to view statistics for
     * @param date $oStartDate The date from which to get statistics (inclusive)
     * @param date $oEndDate The date to which to get statistics (inclusive)
     * @param bool $localTZ Should stats be using the manager TZ or UTC?
     * @param array &$rsStatisticsData The data returned by the function
     *   <ul>
     *   <li><b>day date</b> The day
     *   <li><b>requests integer</b> The number of requests for the day
     *   <li><b>impressions integer</b> The number of impressions for the day
     *   <li><b>clicks integer</b> The number of clicks for the day
     *   <li><b>revenue decimal</b> The revenue earned for the day
     *   </ul>
     *
     * @return boolean  True if the operation was successful and false if not.
     *
     */
    public function getBannerHourlyStatistics($bannerId, $oStartDate, $oEndDate, $localTZ, &$rsStatisticsData)
    {
        if (!$this->checkStatisticsPermissions($bannerId)) {
            return false;
        }

        if ($this->_validateForStatistics($bannerId, $oStartDate, $oEndDate)) {
            $dalBanner = new OA_Dal_Statistics_Banner();
            $rsStatisticsData = $dalBanner->getBannerHourlyStatistics($bannerId, $oStartDate, $oEndDate, $localTZ);

            return true;
        }
        return false;
    }

    /**
     * This method returns publisher statistics for a banner for a specified period.
     *
     * @access public
     *
     * @param integer $bannerId The ID of the banner to view statistics for
     * @param date $oStartDate The date from which to get statistics (inclusive)
     * @param date $oEndDate The date to which to get statistics (inclusive)
     * @param bool $localTZ Should stats be using the manager TZ or UTC?
     * @param array &$rsStatisticsData The data returned by the function
     *   <ul>
     *   <li><b>publisherID integer</b> The ID of the publisher
     *   <li><b>publisherName string (255)</b> The name of the publisher
     *   <li><b>requests integer</b> The number of requests for the day
     *   <li><b>impressions integer</b> The number of impressions for the day
     *   <li><b>clicks integer</b> The number of clicks for the day
     *   <li><b>revenue decimal</b> The revenue earned for the day
     *   </ul>
     *
     * @return boolean  True if the operation was successful and false if not.
     *
     */
    public function getBannerPublisherStatistics($bannerId, $oStartDate, $oEndDate, $localTZ, &$rsStatisticsData)
    {
        if (!$this->checkStatisticsPermissions($bannerId)) {
            return false;
        }

        if ($this->_validateForStatistics($bannerId, $oStartDate, $oEndDate)) {
            $dalBanner = new OA_Dal_Statistics_Banner();
            $rsStatisticsData = $dalBanner->getBannerPublisherStatistics($bannerId, $oStartDate, $oEndDate, $localTZ);

            return true;
        }
        return false;
    }

    /**
     * This method returns zone statistics for a banner for a specified period.
     *
     * @access public
     *
     * @param integer $bannerId The ID of the banner to view statistics for
     * @param date $oStartDate The date from which to get statistics (inclusive)
     * @param date $oEndDate The date to which to get statistics (inclusive)
     * @param bool $localTZ Should stats be using the manager TZ or UTC?
     * @param array &$rsStatisticsData The data returned by the function
     *   <ul>
     *   <li><b>publisherID integer</b> The ID of the publisher
     *   <li><b>publisherName string (255)</b> The name of the publisher
     *   <li><b>zoneID integer</b> The ID of the zone
     *   <li><b>zoneName string (255)</b> The name of the zone
     *   <li><b>requests integer</b> The number of requests for the day
     *   <li><b>impressions integer</b> The number of impressions for the day
     *   <li><b>clicks integer</b> The number of clicks for the day
     *   <li><b>revenue decimal</b> The revenue earned for the day
     *   </ul>
     *
     * @return boolean  True if the operation was successful and false if not.
     *
     */
    public function getBannerZoneStatistics($bannerId, $oStartDate, $oEndDate, $localTZ, &$rsStatisticsData)
    {
        if (!$this->checkStatisticsPermissions($bannerId)) {
            return false;
        }

        if ($this->_validateForStatistics($bannerId, $oStartDate, $oEndDate)) {
            $dalBanner = new OA_Dal_Statistics_Banner();
            $rsStatisticsData = $dalBanner->getBannerZoneStatistics($bannerId, $oStartDate, $oEndDate, $localTZ);

            return true;
        }
        return false;
    }
}
