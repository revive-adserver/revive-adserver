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

/**
 * @package    OpenX
 *
 * The banner XML-RPC service enables XML-RPC communication with the banner object.
 */

// Require the initialisation file.
require_once '../../../../init.php';

// Require the XML-RPC classes on the server.
require_once MAX_PATH . '/lib/pear/XML/RPC/Server.php';

// Require the BaseBannerService class.
require_once MAX_PATH . '/www/api/v2/common/BaseBannerService.php';

// Require the XML-RPC utilities.
require_once MAX_PATH . '/www/api/v2/common/XmlRpcUtils.php';

// Require the BannerInfo class.
require_once MAX_PATH . '/lib/OA/Dll/Banner.php';

/**
 * The BannerXmlRpcService class extends the BaseBannerService class.
 *
 */
class BannerXmlRpcService extends BaseBannerService
{
    /**
     * The BannerXmlRpcService constructor calls the base service constructor to
     * initialise the service
     *
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * The addBanner method adds details for a new banner to the banner
     * object and returns either the banner ID or an error message.
     *
     * @access public
     *
     * @param  XML_RPC_Message &$oParams
     *
     * @return generated result (data or error)
     */
    public function addBanner(&$oParams)
    {
        $sessionId = null;
        $oBannerInfo = new OA_Dll_BannerInfo();
        $oResponseWithError = null;

        if (!XmlRpcUtils::getRequiredScalarValue(
            $sessionId,
            $oParams,
            0,
            $oResponseWithError,
        ) ||
            !XmlRpcUtils::getStructureScalarAndNotScalarFields(
                $oBannerInfo,
                $oParams,
                1,
                ['campaignId', 'bannerName', 'storageType', 'extBannerType', 'fileName',
                    'imageURL', 'htmlTemplate', 'width', 'height', 'weight',
                    'target', 'url', 'bannerText', 'status', 'adserver', 'transparent',
                    'capping', 'sessionCapping', 'block', 'comments', 'alt', 'append', 'prepend'],
                ['aImage', 'aBackupImage', 'extFields'],
                $oResponseWithError,
            )) {
            return $oResponseWithError;
        }

        if ($this->_oBannerServiceImp->addBanner($sessionId, $oBannerInfo)) {
            return XmlRpcUtils::integerTypeResponse($oBannerInfo->bannerId);
        }
        return XmlRpcUtils::generateError($this->_oBannerServiceImp->getLastError());
    }

    /**
     * The modifyBanner method changes the details for an existing banner
     * in the banner object or returns an error message.
     *
     * @access public
     *
     * @param  XML_RPC_Message &$oParams
     *
     * @return generated result (data or error)
     */
    public function modifyBanner(&$oParams)
    {
        $sessionId = null;
        $oBannerInfo = new OA_Dll_BannerInfo();
        $oResponseWithError = null;

        if (!XmlRpcUtils::getRequiredScalarValue(
            $sessionId,
            $oParams,
            0,
            $oResponseWithError,
        ) ||
            !XmlRpcUtils::getStructureScalarAndNotScalarFields(
                $oBannerInfo,
                $oParams,
                1,
                ['bannerId', 'campaignId', 'bannerName', 'storageType', 'extBannerType', 'fileName',
                    'imageURL', 'htmlTemplate', 'width', 'height', 'weight',
                    'target', 'url', 'bannerText', 'status', 'adserver', 'transparent',
                    'capping', 'sessionCapping', 'block', 'comments', 'alt', 'append', 'prepend'],
                ['aImage', 'aBackupImage', 'extFields'],
                $oResponseWithError,
            )) {
            return $oResponseWithError;
        }

        if ($this->_oBannerServiceImp->modifyBanner($sessionId, $oBannerInfo)) {
            return XmlRpcUtils::booleanTypeResponse(true);
        }
        return XmlRpcUtils::generateError($this->_oBannerServiceImp->getLastError());
    }

    /**
     * The deleteBanner method either deletes an existing banner or
     * returns an error message.
     *
     * @access public
     *
     * @param  XML_RPC_Message &$oParams
     *
     * @return generated result (data or error)
     */
    public function deleteBanner(&$oParams)
    {
        $oResponseWithError = null;
        if (!XmlRpcUtils::getScalarValues(
            [&$sessionId, &$bannerId],
            [true, true],
            $oParams,
            $oResponseWithError,
        )) {
            return $oResponseWithError;
        }

        if ($this->_oBannerServiceImp->deleteBanner($sessionId, $bannerId)) {
            return XmlRpcUtils::booleanTypeResponse(true);
        }
        return XmlRpcUtils::generateError($this->_oBannerServiceImp->getLastError());
    }

    /**
     * This method return targeting limitations for banner.
     *
     * @access public
     *
     * @param  XML_RPC_Message &$oParams
     *
     * @return generated result (array or error)
     */
    public function getBannerTargeting(&$oParams)
    {
        $oResponseWithError = null;
        if (!XmlRpcUtils::getScalarValues(
            [&$sessionId, &$bannerId],
            [true, true],
            $oParams,
            $oResponseWithError,
        )) {
            return $oResponseWithError;
        }

        $aTargeting = null;
        if ($this->_oBannerServiceImp->getBannerTargeting(
            $sessionId,
            $bannerId,
            $aTargeting,
        )) {
            return XmlRpcUtils::getArrayOfEntityResponse($aTargeting);
        }
        return XmlRpcUtils::generateError($this->_oBannerServiceImp->getLastError());
    }

    /**
     * This method sets targeting limitations for banner.
     * It overrides existing limitations.
     *
     * @access public
     *
     * @param  XML_RPC_Message &$oParams
     *
     * @return generated result (boolean or error)
     */
    public function setBannerTargeting(&$oParams)
    {
        $oResponseWithError = null;
        $aTargeting = [];
        if (!XmlRpcUtils::getScalarValues(
            [&$sessionId, &$bannerId],
            [true, true],
            $oParams,
            $oResponseWithError,
        ) ||
            !XmlRpcUtils::getArrayOfStructuresScalarFields(
                $aTargeting,
                'OA_Dll_TargetingInfo',
                $oParams,
                2,
                ['logical', 'type',
                    'comparison', 'data'],
                $oResponseWithError,
            )) {
            return $oResponseWithError;
        }

        if ($this->_oBannerServiceImp->setBannerTargeting(
            $sessionId,
            $bannerId,
            $aTargeting,
        )) {
            return XmlRpcUtils::booleanTypeResponse(true);
        }
        return XmlRpcUtils::generateError($this->_oBannerServiceImp->getLastError());
    }

    /**
     * The bannerDailyStatistics method returns daily statistics for a banner
     * for a specified period, or returns an error message.
     *
     * @access public
     *
     * @param  XML_RPC_Message &$oParams
     *
     * @return generated result (data or error)
     */
    public function bannerDailyStatistics(&$oParams)
    {
        $oResponseWithError = null;
        if (!XmlRpcUtils::getScalarValues(
            [&$sessionId, &$bannerId, &$oStartDate, &$oEndDate, &$localTZ],
            [true, true, false, false, false],
            $oParams,
            $oResponseWithError,
        )) {
            return $oResponseWithError;
        }

        $aData = null;
        if ($this->_oBannerServiceImp->getBannerDailyStatistics(
            $sessionId,
            $bannerId,
            $oStartDate,
            $oEndDate,
            $localTZ,
            $aData,
        )) {
            return XmlRpcUtils::arrayOfStructuresResponse(['day' => 'date',
                'requests' => 'integer',
                'impressions' => 'integer',
                'clicks' => 'integer',
                'revenue' => 'float',
            ], $aData);
        }
        return XmlRpcUtils::generateError($this->_oBannerServiceImp->getLastError());
    }

    /**
     * The bannerHourlyStatistics method returns hourly statistics for a banner
     * for a specified period, or returns an error message.
     *
     * @access public
     *
     * @param  XML_RPC_Message &$oParams
     *
     * @return generated result (data or error)
     */
    public function bannerHourlyStatistics(&$oParams)
    {
        $oResponseWithError = null;
        if (!XmlRpcUtils::getScalarValues(
            [&$sessionId, &$bannerId, &$oStartDate, &$oEndDate, &$localTZ],
            [true, true, false, false, false],
            $oParams,
            $oResponseWithError,
        )) {
            return $oResponseWithError;
        }

        $aData = null;
        if ($this->_oBannerServiceImp->getBannerHourlyStatistics(
            $sessionId,
            $bannerId,
            $oStartDate,
            $oEndDate,
            $localTZ,
            $aData,
        )) {
            return XmlRpcUtils::arrayOfStructuresResponse(['day' => 'date',
                'hour' => 'integer',
                'requests' => 'integer',
                'impressions' => 'integer',
                'clicks' => 'integer',
                'revenue' => 'float',
            ], $aData);
        }
        return XmlRpcUtils::generateError($this->_oBannerServiceImp->getLastError());
    }

    /**
     * The bannerPublisherStatistics method returns publisher statistics for a banner
     * for a specified period, or returns an error message.
     *
     * @access public
     *
     * @param  XML_RPC_Message &$oParams
     *
     * @return generated result (data or error)
     */
    public function bannerPublisherStatistics(&$oParams)
    {
        $oResponseWithError = null;
        if (!XmlRpcUtils::getScalarValues(
            [&$sessionId, &$bannerId, &$oStartDate, &$oEndDate, &$localTZ],
            [true, true, false, false, false],
            $oParams,
            $oResponseWithError,
        )) {
            return $oResponseWithError;
        }

        $rsStatisticsData = null;
        if ($this->_oBannerServiceImp->getBannerPublisherStatistics(
            $sessionId,
            $bannerId,
            $oStartDate,
            $oEndDate,
            $localTZ,
            $rsStatisticsData,
        )) {
            return XmlRpcUtils::arrayOfStructuresResponse(['publisherId' => 'integer',
                'publisherName' => 'string',
                'requests' => 'integer',
                'impressions' => 'integer',
                'clicks' => 'integer',
                'revenue' => 'float',
            ], $rsStatisticsData);
        }
        return XmlRpcUtils::generateError($this->_oBannerServiceImp->getLastError());
    }

    /**
     * The bannerZoneStatistics method returns zone statistics for a banner
     * for a specified period, or returns an error message.
     *
     * @access public
     *
     * @param  XML_RPC_Message &$oParams
     *
     * @return generated result (data or error)
     */
    public function bannerZoneStatistics(&$oParams)
    {
        $oResponseWithError = null;
        if (!XmlRpcUtils::getScalarValues(
            [&$sessionId, &$bannerId, &$oStartDate, &$oEndDate, &$localTZ],
            [true, true, false, false, false],
            $oParams,
            $oResponseWithError,
        )) {
            return $oResponseWithError;
        }

        $rsStatisticsData = null;
        if ($this->_oBannerServiceImp->getBannerZoneStatistics(
            $sessionId,
            $bannerId,
            $oStartDate,
            $oEndDate,
            $localTZ,
            $rsStatisticsData,
        )) {
            return XmlRpcUtils::arrayOfStructuresResponse(['publisherId' => 'integer',
                'publisherName' => 'string',
                'zoneId' => 'integer',
                'zoneName' => 'string',
                'requests' => 'integer',
                'impressions' => 'integer',
                'clicks' => 'integer',
                'revenue' => 'float',
                'conversions' => 'integer',
            ], $rsStatisticsData);
        }
        return XmlRpcUtils::generateError($this->_oBannerServiceImp->getLastError());
    }

    /**
     * The getBanner method returns either information about a banner or
     * an error message.
     *
     * @access public
     *
     * @param XML_RPC_Message &$oParams
     *
     * @return generated result (data or error)
     */
    public function getBanner(&$oParams)
    {
        $oResponseWithError = null;
        if (!XmlRpcUtils::getScalarValues(
            [&$sessionId, &$bannerId],
            [true, true],
            $oParams,
            $oResponseWithError,
        )) {
            return $oResponseWithError;
        }

        $oBanner = null;
        if ($this->_oBannerServiceImp->getBanner(
            $sessionId,
            $bannerId,
            $oBanner,
        )) {
            return XmlRpcUtils::getEntityResponse($oBanner);
        }
        return XmlRpcUtils::generateError($this->_oBannerServiceImp->getLastError());
    }

    /**
     * The getBannerListByCampaignId method returns a list of banners
     * for a campaign, or returns an error message.
     *
     * @access public
     *
     * @param XML_RPC_Message &$oParams
     *
     * @return generated result (data or error)
     */
    public function getBannerListByCampaignId(&$oParams)
    {
        $oResponseWithError = null;
        if (!XmlRpcUtils::getScalarValues(
            [&$sessionId, &$campaignId],
            [true, true],
            $oParams,
            $oResponseWithError,
        )) {
            return $oResponseWithError;
        }

        $aBannerList = null;
        if ($this->_oBannerServiceImp->getBannerListByCampaignId(
            $sessionId,
            $campaignId,
            $aBannerList,
        )) {
            return XmlRpcUtils::getArrayOfEntityResponse($aBannerList);
        }
        return XmlRpcUtils::generateError($this->_oBannerServiceImp->getLastError());
    }

    /**
     * Returns the banners linked to a zone.
     */
    public function getLinkedBannersByZone(&$oParams)
    {
        $oResponseWithError = null;
        if (!XmlRpcUtils::getScalarValues(
            [&$sessionId, &$zoneId],
            [true, true],
            $oParams,
            $oResponseWithError,
        )) {
            return $oResponseWithError;
        }

        $aBannerList = null;
        if ($this->_oBannerServiceImp->getLinkedBannersByZone(
            $sessionId,
            $zoneId,
            $aBannerList,
        )) {
            return XmlRpcUtils::getArrayOfEntityResponse($aBannerList);
        }

        return XmlRpcUtils::generateError($this->_oBannerServiceImp->getLastError());
    }

    /**
     * The getBannerTypes method returns the types of banners that can be set, with
     * the fields of their plugins, or returns an error message.
     *
     * @access public
     *
     * @param XML_RPC_Message &$oParams
     *
     * @return generated result (data or error)
     */
    public function getBannerTypes(&$oParams)
    {
        $sessionId = null;
        $oResponseWithError = null;
        if (!XmlRpcUtils::getRequiredScalarValue($sessionId, $oParams, 0, $oResponseWithError)) {
            return $oResponseWithError;
        }

        $aTypes = null;
        if ($this->_oBannerServiceImp->getBannerTypes($sessionId, $aTypes)) {
            return new XML_RPC_Response(XmlRpcUtils::encodeValue($aTypes));
        }
        return XmlRpcUtils::generateError($this->_oBannerServiceImp->getLastError());
    }
}
