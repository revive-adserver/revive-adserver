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

use RV\ZoneType\ZoneTypes;

require_once MAX_PATH . '/lib/max/Admin_DA.php';
require_once MAX_PATH . '/www/admin/lib-statistics.inc.php';
require_once LIB_PATH . '/Plugin/Component.php';
require_once MAX_PATH . '/lib/OX/Util/Utils.php';
require_once MAX_PATH . '/lib/OA/Admin/UI/model/InventoryPageHeaderModelBuilder.php';


function MAX_buildName($id, $name)
{
    return htmlspecialchars($name);
}

function MAX_getEntityIcon($entity, $active = true, $type = '')
{
    include_once MAX_PATH . '/www/admin/lib-zones.inc.php';

    $icon = '';
    switch ($entity) {
        case 'agency':
        case 'advertiser':
            $icon = $active ? 'images/icon-advertiser.gif' : 'images/icon-advertiser-d.gif';
            break;

        case 'placement':
            $icon = $active ? 'images/icon-campaign.gif' : 'images/icon-campaign-d.gif';
            break;

        case 'publisher':
            $icon = 'images/icon-affiliate.gif';
            break;

        case 'ad':
            $icon = match ($type) {
                'html' => $active ? 'images/icon-banner-html.gif' : 'images/icon-banner-html-d.gif',
                'txt' => $active ? 'images/icon-banner-text.gif' : 'images/icon-banner-text-d.gif',
                'url' => $active ? 'images/icon-banner-url.gif' : 'images/icon-banner-url-d.gif',
                'web' => $active ? 'images/icon-banner-stored.gif' : 'images/icon-banner-stored-d.gif',
                default => $active ? 'images/icon-banner-stored.gif' : 'images/icon-banner-stored-d.gif',
            };
            break;

        case 'zone':
            switch ($type) {
                default:
                case phpAds_ZoneBanner: $icon = 'images/icon-zone.gif';
                    break;
                case phpAds_ZoneText: $icon = 'images/icon-textzone.gif';
                    break;
                case MAX_ZoneEmail: $icon = 'images/icon-zone-email.gif';
                    break;
                case MAX_ZoneClick: $icon = 'images/icon-zone-click.gif';
                    break;
            }
            break;
    }

    return str_starts_with($icon, 'http') ? $icon : (OX::assetPath() . "/" . $icon);
}

function _getEntityString($entityIds)
{
    $entity = '';
    if (!empty($entityIds)) {
        $entityArr = [];
        foreach ($entityIds as $entityId => $entityValue) {
            $entityArr[] = "$entityId=" . urlencode($entityValue);
        }
        $entity = implode('&', $entityArr) . '&';
    }

    return $entity;
}

/**
 * Builds header model for advertiser edit page tabs
 *
 * @param mixed $idOrAdvertiser - either advertiser id or advertiser array
 * @return OA_Admin_UI_Model_PageHeaderModel
 */
function buildAdvertiserHeaderModel($idOrAdvertiser)
{
    if (is_array($idOrAdvertiser)) {
        $aAdvertiser = $idOrAdvertiser;
    } elseif (!empty($idOrAdvertiser)) {
        $aAdvertiser = phpAds_getClientDetails($idOrAdvertiser);
    } else {
        $aAdvertiser = [];
    }

    $builder = new OA_Admin_UI_Model_InventoryPageHeaderModelBuilder();
    $pageType = empty($aAdvertiser['clientid']) ? 'edit-new' : 'edit';

    $oHeaderModel = $builder->buildEntityHeader(
        [
            ["name" => $aAdvertiser['clientname']]],
        "advertiser",
        $pageType,
    );
    return $oHeaderModel;
}

function MAX_displayTrackerBreadcrumbs($clientid, $trackerid = null)
{
    if ($trackerid) {
        $parentClientId = phpAds_getTrackerParentClientID($trackerid);
        $tracker = phpAds_getTrackerDetails($trackerid);
        $trackerName = $tracker['trackername'];
        $pageType = 'edit';
    } else {
        $parentClientId = $clientid;
        $trackerName = "";
        $pageType = 'edit-new';
    }
    $advertiserEditUrl = "advertiser-edit.php?clientid=$parentClientId";
    $advertiser = phpAds_getClientDetails($parentClientId);
    $advertiserName = $advertiser['clientname'];

    $builder = new OA_Admin_UI_Model_InventoryPageHeaderModelBuilder();
    $oHeaderModel = $builder->buildEntityHeader(
        [
            ["name" => $advertiserName, "url" => $advertiserEditUrl],
            ["name" => $trackerName]],
        'tracker',
        $pageType,
    );

    return $oHeaderModel;
}

function MAX_displayWebsiteBreadcrumbs($affiliateid)
{
    if ($affiliateid) {
        $publisher = Admin_DA::getPublisher($affiliateid);
        $websiteName = $publisher['name'];
        $pageType = "edit";
    } else {
        $websiteName = "";
        $pageType = "edit-new";
    }
    $builder = new OA_Admin_UI_Model_InventoryPageHeaderModelBuilder();
    $oHeaderModel = $builder->buildEntityHeader([
        ["name" => $websiteName]], "website", $pageType);

    return $oHeaderModel;
}



/**
 * Show a confirm message for zone delete
 *
 * @param int $zoneId Zone ID
 * @return string
 */
function MAX_zoneDelConfirm($zoneId)
{
    $dalZones = OA_Dal::factoryDAL('zones');
    return phpAds_DelConfirm(
        ($dalZones->checkZoneLinkedToActiveCampaign($zoneId)) ?
                    $GLOBALS['strConfirmDeleteZoneLinkActive'] . '\n' . $GLOBALS['strConfirmDeleteZone']
                    : $GLOBALS['strConfirmDeleteZone'],
    );
}

function _secondsToWindowArray($seconds)
{
    $return['days'] = floor($seconds / (60 * 60 * 24));
    $seconds %= 60 * 60 * 24;
    $return['hours'] = floor($seconds / (60 * 60));
    $seconds %= 60 * 60;
    $return['minutes'] = floor($seconds / (60));
    $seconds %= 60;
    $return['seconds'] = $seconds;
    return $return;
}

function _windowValuesToseconds($days, $hours, $minutes, $seconds)
{
    $days = ($days > 0) ? $days : 0;
    $hours = ($hours > 0) ? $hours : 0;
    $minutes = ($minutes > 0) ? $minutes : 0;
    $seconds = ($seconds > 0) ? $seconds : 0;
    return $days * (24 * 60 * 60) + $hours * (60 * 60) + $minutes * (60) + $seconds;
}

function _multiSort($array, $arg1, $arg2)
{
    $arr1 = [];
    $arr2 = [];

    foreach ($array as $key => $value) {
        $arr1[$key] = strtolower($value[$arg1]);
        $arr2[$key] = $value[$arg2];
    }

    array_multisort($arr1, $arr2, $array);
    return $array;
}

/** Tools and Breadcrumbs **/

/**
 * Prints the page header in the layout the page uses.
 *
 * @param string|int|null $ID
 * @param OA_Admin_UI_Model_PageHeaderModel|null $oHeaderModel
 * @param string|null $layout null for content that is not a Twig template
 *                            (phpAds_PageHeader(), see \RV\Admin\UI\Layout::showLegacyHeader()),
 *                            or \RV\Admin\UI\Layout::CONTENT_TWIG
 */
function MAX_showPageHeader($ID, $oHeaderModel, $layout = null)
{
    if (null === $layout) {
        phpAds_PageHeader($ID, $oHeaderModel);
    } else {
        \RV\Admin\UI\Layout::showHeader($ID, $oHeaderModel);
    }
}

function MAX_displayNavigationTracker($advertiserId, $trackerId, $aOtherAdvertisers, $layout = null)
{
    addTrackerPageTools($advertiserId, $trackerId, $aOtherAdvertisers);
    $oHeaderModel = MAX_displayTrackerBreadcrumbs($advertiserId, $trackerId);
    MAX_showPageHeader(null, $oHeaderModel, $layout);
}


function MAX_displayNavigationCampaign($campaignId, $aOtherAdvertisers, $aOtherCampaigns, $aEntities, $layout = null)
{
    $advertiserId = $aEntities['clientid'];


    $doCampaign = OA_Dal::factoryDO('campaigns');
    $doCampaign->campaignid = $campaignId;
    $doCampaign->find();
    $doCampaign->fetch();
    $campaignName = $doCampaign->campaignname;

    $advertiserName = $aOtherAdvertisers[$advertiserId]['name'];
    $advertiserEditUrl = '';
    if (OA_Permission::hasAccessToObject('clients', $advertiserId, OA_Permission::OPERATION_EDIT)) {
        $advertiserEditUrl = "advertiser-edit.php?clientid=$advertiserId";
    }

    addCampaignPageTools($advertiserId, $campaignId, $aOtherAdvertisers, $aEntities);

    $builder = new OA_Admin_UI_Model_InventoryPageHeaderModelBuilder();
    $oHeaderModel = $builder->buildEntityHeader(
        [
            ["name" => $advertiserName, "url" => $advertiserEditUrl],
            ["name" => $campaignName]],
        "campaign",
        "edit",
    );
    MAX_showPageHeader(null, $oHeaderModel, $layout);
}


function MAX_displayNavigationBanner($pageName, $aOtherCampaigns, $aOtherBanners, $aEntities, $layout = null)
{
    global $phpAds_TextDirection;

    $advertiserId = $aEntities['clientid'];
    $campaignId = $aEntities['campaignid'];
    $bannerId = $aEntities['bannerid'];
    $entityString = _getEntityString($aEntities);
    $aOtherEntities = $aEntities;
    unset($aOtherEntities['bannerid']);
    $otherEntityString = _getEntityString($aOtherEntities);
    if ($pageName == 'banner-edit.php' && empty($bannerId)) {
        $tabValue = 'banner-edit_new';
        $pageType = 'edit-new';
    } else {
        $pageType = 'edit';
    }

    $advertiserEditUrl = '';
    $campaignEditUrl = '';

    if (OA_Permission::hasAccessToObject('clients', $advertiserId)) {
        $advertiserEditUrl = "advertiser-edit.php?clientid=$advertiserId";
    }
    if (!OA_Permission::isAccount(OA_ACCOUNT_ADVERTISER)) {
        $campaignEditUrl = "campaign-edit.php?clientid=$advertiserId&campaignid=$campaignId";
    }

    $advertiserDetails = phpAds_getClientDetails($advertiserId);
    $advertiserName = $advertiserDetails['clientname'];
    $campaignDetails = Admin_DA::getPlacement($campaignId);

    // Build banner preview
    if ($bannerId && !empty($GLOBALS['_MAX']['PREF']['ui_show_banner_preview']) && empty($_GET['nopreview'])) {
        $bannerCode = MAX_bannerPreview($bannerId, null, ($campaignDetails['anonymous'] ?? 'f') == 't');
    } elseif ($bannerId) {
        // With previews disabled, still offer a way to see the banner
        $bannerCode = MAX_bannerPreviewLink($bannerId);
    } else {
        $bannerCode = '';
    }
    $campaignName = $campaignDetails['name'];
    $bannerName = $aOtherBanners[$bannerId]['name'];

    $builder = new OA_Admin_UI_Model_InventoryPageHeaderModelBuilder();
    $oHeaderModel = $builder->buildEntityHeader(
        [
            ["name" => $advertiserName, "url" => $advertiserEditUrl],
            ["name" => $campaignName, "url" => $campaignEditUrl],
            ["name" => $bannerName]],
        "banner",
        $pageType,
    );

    global $phpAds_breadcrumbs_extra;
    $phpAds_breadcrumbs_extra .= "<div class='bannercode'>$bannerCode</div>";
    if ($bannerCode != '') {
        $phpAds_breadcrumbs_extra .= "<br />";
    }

    addBannerPageTools($advertiserId, $campaignId, $bannerId, $aOtherCampaigns, $aOtherBanners, $aEntities);
    MAX_showPageHeader($tabValue, $oHeaderModel, $layout);
}

/**
 * Returns the size of the sandboxed preview frame for a banner.
 *
 * Banners without a specified size get a default frame which the
 * rv-admin.js listener (ox.bannerpreview.js on legacy pages) resizes to fit
 * the rendered creative.
 *
 * @param array $aBanner A banner row, as returned by Admin_DA::getAd() or the banners DataObject.
 * @return array{0: int, 1: int, 2: bool} Width, height and whether the frame should resize to its content.
 */
function MAX_bannerPreviewSize(array $aBanner): array
{
    $type = $aBanner['type'] ?? $aBanner['storagetype'] ?? '';
    $width = (int) ($aBanner['width'] ?? 0);
    $height = (int) ($aBanner['height'] ?? 0);
    $autoSize = $width <= 0 || $height <= 0;

    return [
        $width > 0 ? $width : 300,
        $height > 0 ? $height : ($type == 'txt' ? 100 : 250),
        $autoSize,
    ];
}

/**
 * Returns the initial size of the banner-htmlpreview.php popup window for a banner.
 *
 * The popup adds a 32px margin on each side of the preview frame, and a taller bottom
 * row when the banner has text below it. Popups of banners without a specified size
 * grow to fit the frame once it has been resized to its content.
 *
 * @param array $aBanner A banner row, as returned by Admin_DA or the banners DataObject.
 * @return array{0: int, 1: int} Width and height.
 */
function MAX_bannerPreviewWindowSize(array $aBanner): array
{
    [$width, $height] = MAX_bannerPreviewSize($aBanner);

    return [$width + 64, $height + (empty($aBanner['bannertext']) ? 64 : 90)];
}

/**
 * Builds a "Show banner" link opening the banner-htmlpreview.php popup,
 * for the page head of the banner pages when previews are disabled.
 *
 * @param int $bannerId
 * @param array|null $aBanner The banner row, if already loaded by the caller. Loaded from the database when null.
 * @return string
 */
function MAX_bannerPreviewLink($bannerId, ?array $aBanner = null)
{
    $aBanner ??= Admin_DA::getAd((int) $bannerId);
    if (empty($aBanner)) {
        return '';
    }

    $bannerId = (int) ($aBanner['ad_id'] ?? $aBanner['bannerid'] ?? $bannerId);
    [$width, $height] = MAX_bannerPreviewWindowSize($aBanner);
    $url = "banner-htmlpreview.php?bannerid={$bannerId}";

    // A pop-up of that size, opened by rv-admin.js (data-rv-popup)
    return "<a class='link link-primary' href='" . htmlspecialchars($url, ENT_QUOTES) . "' target='_new'"
        . " data-rv-popup='width={$width},height={$height}'>"
        . htmlspecialchars($GLOBALS['strShowBanner'], ENT_QUOTES) . "</a>";
}

/**
 * Builds the sandboxed iframe used to preview a banner in the admin interface.
 *
 * @param int $bannerId
 * @param array|null $aBanner The banner row, if already loaded by the caller (Admin_DA::getAd() or
 *                            banners DataObject format). Loaded from the database when null.
 * @param bool|null $anonymous Whether the banner's campaign is anonymous. Looked up when null.
 * @return string
 */
function MAX_bannerPreview($bannerId, ?array $aBanner = null, ?bool $anonymous = null)
{
    $aBanner ??= Admin_DA::getAd((int) $bannerId);
    if (empty($aBanner)) {
        return '';
    }

    $bannerId = (int) ($aBanner['ad_id'] ?? $aBanner['bannerid'] ?? $bannerId);

    if (null === $anonymous) {
        $anonymous = false;
        if (OA_Permission::isAccount(OA_ACCOUNT_ADVERTISER, OA_ACCOUNT_TRAFFICKER)) {
            $aCampaign = Admin_DA::getPlacement((int) ($aBanner['placement_id'] ?? $aBanner['campaignid'] ?? 0));
            $anonymous = ($aCampaign['anonymous'] ?? 'f') == 't';
        }
    }

    [$width, $height, $autoSize] = MAX_bannerPreviewSize($aBanner);

    $aAttributes = [
        // Keep in sync with the CSP sandbox header sent by www/admin/banner-preview.php
        'sandbox' => 'allow-scripts allow-popups allow-popups-to-escape-sandbox',
        'referrerpolicy' => 'no-referrer',
        'loading' => 'lazy',
        'src' => MAX::constructURL(MAX_URL_ADMIN, 'banner-preview.php?bannerid=' . $bannerId),
        'title' => MAX_getAdName($aBanner['name'] ?? $aBanner['description'] ?? '', $aBanner['alt'] ?? null, null, $anonymous, $bannerId),
        'width' => $width,
        'height' => $height,
        'style' => 'border:0;vertical-align:middle',
    ];
    if ($autoSize) {
        $aAttributes['data-revive-preview-autosize'] = '1';
    }

    $html = '<iframe';
    foreach ($aAttributes as $name => $value) {
        $html .= ' ' . $name . '="' . htmlspecialchars((string) $value, ENT_QUOTES) . '"';
    }

    return $html . '></iframe>';
}

function MAX_displayNavigationZone($pageName, $aOtherPublishers, $aOtherZones, $aEntities, $layout = null)
{
    global $phpAds_TextDirection;

    $websiteId = $aEntities['affiliateid'];
    $zoneId = $aEntities['zoneid'];
    $entityString = _getEntityString($aEntities);
    $aOtherEntities = $aEntities;
    unset($aOtherEntities['zoneid']);
    $otherEntityString = _getEntityString($aOtherEntities);
    $aPublisher = $aOtherPublishers[$websiteId];
    $publisherName = $aPublisher['name'];
    $zoneName = (empty($zoneId)) ? $GLOBALS['strUntitled'] : $aOtherZones[$zoneId]['name'];

    if (OA_Permission::isAccount(OA_ACCOUNT_ADMIN) || OA_Permission::isAccount(OA_ACCOUNT_MANAGER)) {
        $tabSections = ['4.2.3.2', '4.2.3.6', '4.2.3.3', '4.2.3.4', '4.2.3.5'];
        // Determine which tab is highlighted
        switch ($pageName) {
            case 'zone-edit.php':
                if (empty($zoneId)) {
                    $tabValue = 'zone-edit_new';
                } else {
                    $tabValue = 'zone-edit';
                }
                break;
            default: $tabSections = basename($pageName);
                break;
        }
    } elseif (OA_Permission::isAccount(OA_ACCOUNT_TRAFFICKER)) {
        $tabSections = [];
        if (OA_Permission::hasPermission(OA_PERM_ZONE_EDIT)) {
            $tabSections[] = '2.1.1';
        }
        if (OA_Permission::hasPermission(OA_PERM_ZONE_LINK)) {
            $tabSections[] = '2.1.2';
        }
        $tabSections[] = '2.1.3';
        if (OA_Permission::hasPermission(OA_PERM_ZONE_INVOCATION)) {
            $tabSections[] = '2.1.4';
        }
        switch ($pageName) {
            case 'zone-edit.php': {
                $tabValue = 'zone-edit';
                if (empty($zoneId)) {
                    $tabValue = 'zone-edit_new';
                }
                break;
            }
            case 'zone-include.php': $tabValue = '2.1.2';
                break;
            case 'zone-probability.php': $tabValue = '2.1.3';
                break;
            case 'zone-invocation.php': $tabValue = '2.1.4';
                break;
        }
    }
    // Sort the zones by name...
    require_once(MAX_PATH . '/lib/max/other/stats.php');

    $publisherEditUrl = "affiliate-edit.php?affiliateid=$websiteId";
    if (!OA_Permission::isAccount(OA_ACCOUNT_ADMIN, OA_ACCOUNT_MANAGER)) {
        $publisherEditUrl = "affiliate-zones.php?affiliateid=$websiteId";
    }

    $builder = new OA_Admin_UI_Model_InventoryPageHeaderModelBuilder();
    $oHeaderModel = $builder->buildEntityHeader([
        ["name" => $publisherName, "url" => $publisherEditUrl],
        ["name" => empty($zoneId) ? '' : $zoneName],
    ], "zone", empty($zoneId));

    if (!empty($zoneId)) {
        $oHeaderModel->setProblem(ZoneTypes::getProblem($aOtherZones[$zoneId]));
        addZonePageTools($websiteId, $zoneId, $aOtherPublishers, $aEntities);
    }
    MAX_showPageHeader($tabValue, $oHeaderModel, $layout);
    phpAds_ShowSections($tabSections);
}

function MAX_displayNavigationChannel($pageName, $aOtherChannels, $aEntities, $layout = null)
{
    global $phpAds_TextDirection;

    $agencyId = $aEntities['agencyid'] ?? null;
    $websiteId = $aEntities['affiliateid'] ?? null;
    $channelId = $aEntities['channelid'];
    $channelName = $aOtherChannels[$channelId]['name'];

    $entityString = _getEntityString($aEntities);
    $aOtherEntities = $aEntities;
    unset($aOtherEntities['channelid']);
    $otherEntityString = _getEntityString($aOtherEntities);

    if (!empty($websiteId)) {
        $channelType = 'publisher';
    } else {
        $channelType = 'agency';
    }

    // Determine which set of tabs to show...
    if ($channelType == 'publisher') {
        // Determine which tab is highlighted
        switch ($pageName) {
            case 'channel-edit.php': $tabValue = (empty($channelId)) ? 'channel-edit-affiliate_new' : 'channel-edit-affiliate';
                break;
            case 'channel-acl.php': $tabValue = 'channel-affiliate-acl';
                break;
        }
    } else {
        // Determine which tab is highlighted
        switch ($pageName) {
            case 'channel-edit.php': $tabValue = (empty($channelId)) ? 'channel-edit_new' : 'channel-edit';
                break;
            case 'channel-acl.php': $tabValue = 'channel-acl';
                break;
        }
    }

    // Sort the channels by name...
    require_once(MAX_PATH . '/lib/max/other/stats.php');

    $publisherEditUrl = "affiliate-edit.php?affiliateid=$websiteId";
    if (!empty($channelId)) {
        addChannelPageTools($agencyId, $websiteId, $channelId, $channelType);
        // Determine which tab is highlighted
        $publisher = Admin_DA::getPublisher($websiteId);
        $publisherName = $publisher['name'];
        if (!empty($channelId)) {
            $builder = new OA_Admin_UI_Model_InventoryPageHeaderModelBuilder();
            $oHeaderModel = $builder->buildEntityHeader([
                ["name" => $publisherName, 'url' => $publisherEditUrl],
                ["name" => $channelName]], "channel", "edit");
            MAX_showPageHeader($tabValue, $oHeaderModel, $layout);
        } else {
            $builder = new OA_Admin_UI_Model_InventoryPageHeaderModelBuilder();
            $oHeaderModel = $builder->buildEntityHeader([
                ["name" => $publisherName, 'url' => $publisherEditUrl],
                ["name" => $channelName]], "channel", "edit-new");
            MAX_showPageHeader($tabValue, $oHeaderModel, $layout);
        }
    } elseif (!empty($channelId)) {
        $builder = new OA_Admin_UI_Model_InventoryPageHeaderModelBuilder();
        $oHeaderModel = $builder->buildEntityHeader([
            ["name" => $channelName]], "global-channel", "edit");
        MAX_showPageHeader($tabValue, $oHeaderModel, $layout);
    } else {
        $builder = new OA_Admin_UI_Model_InventoryPageHeaderModelBuilder();
        $oHeaderModel = $builder->buildEntityHeader([
            ["name" => ""]], "global-channel", "edit-new");
        MAX_showPageHeader($tabValue, $oHeaderModel, $layout);
    }
}


function addAdvertiserPageToolsAndShortcuts($advertiserId)
{
    if (!OA_Permission::isAccount(OA_ACCOUNT_ADVERTISER)) {
        $token = phpAds_SessionGetToken();

        if (OA_Permission::hasPermission(OA_PERM_MANAGER_DELETE)) {
            //delete
            $deleteConfirm = phpAds_DelConfirm($GLOBALS['strConfirmDeleteClient']);
            addPageLinkTool($GLOBALS["strDelete"], MAX::constructUrl(MAX_URL_ADMIN, "advertiser-delete.php?token=" . urlencode($token) . "&clientid=" . $advertiserId . "&returnurl=advertiser-index.php"), "iconDelete", null, $deleteConfirm);
        }

        addPageLinkTool($GLOBALS["strAddCampaign"], MAX::constructUrl(MAX_URL_ADMIN, "campaign-edit.php?clientid=" . $advertiserId), "iconCampaignAdd");
    }

    addPageShortcut($GLOBALS['strAdvertiserCampaigns'], MAX::constructUrl(MAX_URL_ADMIN, "advertiser-campaigns.php?clientid=$advertiserId"), "iconCampaigns");
    addPageShortcut($GLOBALS['strClientHistory'], MAX::constructUrl(MAX_URL_ADMIN, 'stats.php?entity=advertiser&breakdown=history&clientid=' . $advertiserId), 'iconStatistics');
}


function addTrackerPageTools($advertiserId, $trackerId, $aOtherAdvertisers)
{
    if (OA_Permission::isAccount(OA_ACCOUNT_ADMIN) || OA_Permission::isAccount(OA_ACCOUNT_MANAGER)) {
        $token = phpAds_SessionGetToken();

        //duplicate
        addPageLinkTool($GLOBALS["strDuplicate"], MAX::constructUrl(MAX_URL_ADMIN, "tracker-modify.php?token=" . urlencode($token) . "&clientid=" . $advertiserId . "&trackerid=" . $trackerId . "&duplicate=true&returnurl=" . urlencode(basename($_SERVER['SCRIPT_NAME']))), "iconTrackerDuplicate");

        //move to
        $form = "<form action='" . MAX::constructUrl(MAX_URL_ADMIN, 'tracker-modify.php') . "'>
            <input type='hidden' name='token' value='" . htmlspecialchars($token, ENT_QUOTES) . "'>
            <input type='hidden' name='trackerid' value='$trackerId'>
            <input type='hidden' name='clientid' value='$advertiserId'>
            <input type='hidden' name='returnurl' value='tracker-edit.php'>
            <select name='moveto'>";
        foreach ($aOtherAdvertisers as $advertiser) {
            $form .= "<option value='" . $advertiser['clientid'] . "'>" . htmlspecialchars($advertiser['clientname']) . "</option>";
        }
        $form .= "</select><input type='image' class='submit' src='" . OX::assetPath() . "/images/" . $GLOBALS['phpAds_TextDirection'] . "/go_blue.gif'></form>";
        addPageFormTool($GLOBALS['strMoveTo'], 'iconTrackerMove', $form);

        //delete
        $deleteConfirm = phpAds_DelConfirm($GLOBALS['strConfirmDeleteTracker']);
        addPageLinkTool($GLOBALS["strDelete"], MAX::constructUrl(MAX_URL_ADMIN, "tracker-delete.php?token=" . urlencode($token) . "&clientid=" . $advertiserId . "&trackerid=" . $trackerId . "&returnurl=advertiser-trackers.php"), "iconDelete", null, $deleteConfirm);

        addPageShortcut($GLOBALS['strBackToTrackers'], MAX::constructUrl(MAX_URL_ADMIN, "advertiser-trackers.php?clientid=$advertiserId"), "iconBack");
    }
}


function addCampaignPageTools($clientid, $campaignid, $aOtherAdvertisers, $aEntities)
{
    global $phpAds_TextDirection;

    if (!OA_Permission::isAccount(OA_ACCOUNT_ADVERTISER)) {
        $token = phpAds_SessionGetToken();

        addPageLinkTool($GLOBALS["strDuplicate"], MAX::constructUrl(MAX_URL_ADMIN, "campaign-modify.php?token=" . urlencode($token) . "&duplicate=1&clientid=$clientid&campaignid=$campaignid&returnurl=" . urlencode(basename($_SERVER['SCRIPT_NAME']))), "iconCampaignDuplicate");

        if (OA_Permission::hasAccessToObject('campaigns', $campaignid, OA_Permission::OPERATION_MOVE)) {
            $form = "<form action='" . MAX::constructUrl(MAX_URL_ADMIN, 'campaign-modify.php') . "'>
            <input type='hidden' name='token' value='" . htmlspecialchars($token, ENT_QUOTES) . "'>
            <input type='hidden' name='clientid' value='$clientid'>
            <input type='hidden' name='campaignid' value='$campaignid'>
            <input type='hidden' name='returnurl' value='" . htmlspecialchars(basename($_SERVER['SCRIPT_NAME'], ENT_QUOTES)) . "'>
            <select name='newclientid'>";

            $aOtherAdvertisers = _multiSort($aOtherAdvertisers, 'name', 'advertiser_id');
            foreach ($aOtherAdvertisers as $aOtherAdvertiser) {
                $otherAdvertiserId = $aOtherAdvertiser['advertiser_id'];
                $otherAdvertiserName = $aOtherAdvertiser['name'];

                if ($otherAdvertiserId != $clientid) {
                    $form .= "<option value='$otherAdvertiserId'>" . htmlspecialchars($otherAdvertiserName) . "</option>";
                }
            }

            $form .= "</select><input type='image' class='submit' src='" . OX::assetPath() . "/images/$phpAds_TextDirection/go_blue.gif'></form>";

            addPageFormTool($GLOBALS['strMoveTo'], 'iconCampaignMove', $form);
        }

        if (OA_Permission::hasPermission(OA_PERM_MANAGER_DELETE)) {
            $deleteConfirm = phpAds_DelConfirm($GLOBALS['strConfirmDeleteCampaign']);
            addPageLinkTool($GLOBALS["strDelete"], MAX::constructUrl(MAX_URL_ADMIN, "campaign-delete.php?token=" . urlencode($token) . "&clientid=$clientid&campaignid=$campaignid&returnurl=advertiser-campaigns.php"), "iconDelete", null, $deleteConfirm);
        }
    }

    //shortcuts
    if (!empty($campaignid) && !OA_Permission::isAccount(OA_ACCOUNT_ADVERTISER)) {
        if (OA_Permission::hasAccessToObject('campaigns', $campaignid, OA_Permission::OPERATION_ADD_CHILD)) {
            addPageLinkTool($GLOBALS["strAddBanner"], MAX::constructUrl(MAX_URL_ADMIN, "banner-edit.php?clientid=$clientid&campaignid=$campaignid"), "iconBannerAdd");
        }
        addPageShortcut($GLOBALS['strBackToCampaigns'], MAX::constructUrl(MAX_URL_ADMIN, "advertiser-campaigns.php?clientid=$clientid"), "iconBack");
    }
    if (!empty($campaignid)) {
        if (OA_Permission::hasAccessToObject('campaigns', $campaignid, OA_Permission::OPERATION_VIEW_CHILDREN)) {
            addPageShortcut($GLOBALS['strCampaignBanners'], MAX::constructUrl(MAX_URL_ADMIN, "campaign-banners.php?clientid=$clientid&campaignid=$campaignid"), "iconBanners");
        }
        $entityString = _getEntityString($aEntities);
        addPageShortcut($GLOBALS['strCampaignHistory'], MAX::constructUrl(MAX_URL_ADMIN, "stats.php?entity=campaign&breakdown=history&$entityString"), 'iconStatistics');
    }
}

function addBannerPageTools($advertiserId, $campaignId, $bannerId, $aOtherCampaigns, $aOtherBanners, $aEntities)
{
    global $phpAds_TextDirection;

    if (empty($bannerId)) {
        return;
    }

    if (!OA_Permission::isAccount(OA_ACCOUNT_ADVERTISER)) {
        $token = phpAds_SessionGetToken();

        //duplicate
        addPageLinkTool($GLOBALS["strDuplicate"], MAX::constructUrl(MAX_URL_ADMIN, "banner-modify.php?token=" . urlencode($token) . "&duplicate=true&clientid=$advertiserId&campaignid=$campaignId&bannerid=$bannerId&returnurl=" . urlencode(basename($_SERVER['SCRIPT_NAME']))), "iconBannerDuplicate");

        //move to
        $form = "<form action='" . MAX::constructUrl(MAX_URL_ADMIN, 'banner-modify.php') . "'>
        <input type='hidden' name='token' value='" . htmlspecialchars($token, ENT_QUOTES) . "'>
        <input type='hidden' name='clientid' value='$advertiserId'>
        <input type='hidden' name='campaignid' value='$campaignId'>
        <input type='hidden' name='bannerid' value='$bannerId'>
        <input type='hidden' name='returnurl' value='" . htmlspecialchars(basename($_SERVER['SCRIPT_NAME'])) . "'>
        <select name='moveto'>";
        $aOtherCampaigns = _multiSort($aOtherCampaigns, 'name', 'placement_id');
        foreach ($aOtherCampaigns as $otherCampaignId => $aOtherCampaign) {
            // mask campaign name if anonymous campaign
            $aOtherCampaign['name'] = MAX_getPlacementName($aOtherCampaign);
            $otherCampaignName = $aOtherCampaign['name'];

            if ($aOtherCampaign['placement_id'] != $campaignId) {
                $form .= "<option value='" . $aOtherCampaign['placement_id'] . "'>" . htmlspecialchars($otherCampaignName) . "</option>";
            } else {
                $campaignName = $otherCampaignName;
            }
        }
        $form .= "</select><input name='moveto' class='submit' type='image' src='" . OX::assetPath() . "/images/$phpAds_TextDirection/go_blue.gif'></form>";
        addPageFormTool($GLOBALS['strMoveTo'], 'iconBannerMove', $form);

        //apply to
        if (basename($_SERVER['SCRIPT_NAME']) == 'banner-acl.php') {
            $form = "<form action='" . MAX::constructUrl(MAX_URL_ADMIN, 'banner-modify.php') . "'>
            <input type='hidden' name='token' value='" . htmlspecialchars($token, ENT_QUOTES) . "'>
            <input type='hidden' name='clientid' value='$advertiserId'>
            <input type='hidden' name='campaignid' value='$campaignId'>
            <input type='hidden' name='bannerid' value='$bannerId'>
            <input type='hidden' name='returnurl' value='" . htmlspecialchars(basename($_SERVER['SCRIPT_NAME'])) . "'>
            <select name='applyto'>";

            $aOtherBanners = _multiSort($aOtherBanners, 'name', 'ad_id');
            foreach ($aOtherBanners as $idx => $aOtherBanner) {
                if ($aOtherBanner['ad_id'] != $bannerId) {
                    $form .= "<option value='{$aOtherBanner['ad_id']}'>" . htmlspecialchars($aOtherBanner['name']) . "</option>";
                }
            }
            $form .= "</select><input type='image' class='submit' name='applyto' src='" . OX::assetPath() . "/images/" . $phpAds_TextDirection . "/go_blue.gif'></form>";

            addPageFormTool($GLOBALS['strApplyLimitationsTo'], 'iconBannerApplyLimitations', $form);
        }

        //delete
        if (OA_Permission::hasPermission(OA_PERM_MANAGER_DELETE)) {
            $deleteConfirm = phpAds_DelConfirm($GLOBALS['strConfirmDeleteBanner']);
            addPageLinkTool($GLOBALS["strDelete"], MAX::constructUrl(MAX_URL_ADMIN, "banner-delete.php?token=" . urlencode($token) . "&clientid=$advertiserId&campaignid=$campaignId&bannerid=$bannerId&returnurl=campaign-banners.php"), "iconDelete", null, $deleteConfirm);
        }
    }

    /* Shortcuts */
    addPageShortcut($GLOBALS['strBackToBanners'], MAX::constructUrl(MAX_URL_ADMIN, "campaign-banners.php?clientid=$advertiserId&campaignid=$campaignId"), "iconBack");
    $entityString = _getEntityString($aEntities);
    addPageShortcut($GLOBALS['strBannerHistory'], MAX::constructUrl(MAX_URL_ADMIN, "stats.php?entity=banner&breakdown=history&$entityString"), 'iconStatistics');
}


function addWebsitePageTools($websiteId)
{
    $token = phpAds_SessionGetToken();

    if (!empty($websiteId) && (OA_Permission::isAccount(OA_ACCOUNT_ADMIN) || OA_Permission::isAccount(OA_ACCOUNT_MANAGER))) {
        addPageLinkTool($GLOBALS["strDuplicate"], MAX::constructUrl(MAX_URL_ADMIN, "affiliate-duplicate.php?token=" . urlencode($token) . "&affiliateid=$websiteId"), "iconWebsiteDuplicate");
    }

    if (!empty($websiteId) && OA_Permission::isAccount(OA_ACCOUNT_MANAGER) && OA_Permission::hasPermission(OA_PERM_MANAGER_DELETE)) {
        //delete
        $deleteConfirm = phpAds_DelConfirm($GLOBALS['strConfirmDeleteAffiliate']);
        addPageLinkTool($GLOBALS["strDelete"], MAX::constructUrl(MAX_URL_ADMIN, "affiliate-delete.php?token=" . urlencode($token) . "&affiliateid=" . $websiteId . "&returnurl=website-index.php"), "iconDelete", null, $deleteConfirm);
    }

    if (!empty($websiteId) && (OA_Permission::isAccount(OA_ACCOUNT_ADMIN)
        || OA_Permission::isAccount(OA_ACCOUNT_MANAGER)
        || OA_Permission::hasPermission(OA_PERM_ZONE_ADD))) {
        addPageLinkTool($GLOBALS["strAddNewZone"], MAX::constructUrl(MAX_URL_ADMIN, "zone-edit.php?affiliateid=$websiteId"), "iconZoneAdd");
        addPageShortcut($GLOBALS['strWebsiteZones'], MAX::constructUrl(MAX_URL_ADMIN, "affiliate-zones.php?affiliateid=$websiteId"), "iconZones");
    }
    addPageShortcut($GLOBALS['strAffiliateHistory'], MAX::constructUrl(MAX_URL_ADMIN, 'stats.php?entity=affiliate&breakdown=history&affiliateid=' . $websiteId), 'iconStatistics');
}


function addZonePageTools($affiliateid, $zoneid, $aOtherPublishers, $aEntities)
{
    global $phpAds_TextDirection;

    $token = phpAds_SessionGetToken();

    //duplicate
    if (OA_Permission::isAccount(OA_ACCOUNT_ADMIN)
        || OA_Permission::isAccount(OA_ACCOUNT_MANAGER)
        || OA_Permission::hasPermission(OA_PERM_ZONE_ADD)) {
        addPageLinkTool($GLOBALS["strDuplicate"], MAX::constructUrl(MAX_URL_ADMIN, "zone-modify.php?token=" . urlencode($token) . "&duplicate=true&affiliateid=$affiliateid&zoneid=$zoneid&returnurl=" . urlencode(basename($_SERVER['SCRIPT_NAME']))), "iconZoneDuplicate");
    }

    //move to
    if (OA_Permission::isAccount(OA_ACCOUNT_ADMIN)
        || OA_Permission::isAccount(OA_ACCOUNT_MANAGER)) {
        $form = "<form action='" . MAX::constructUrl(MAX_URL_ADMIN, 'zone-modify.php') . "'>
        <input type='hidden' name='token' value='" . htmlspecialchars($token, ENT_QUOTES) . "'>
        <input type='hidden' name='affiliateid' value='$affiliateid'>
        <input type='hidden' name='zoneid' value='$zoneid'>
        <input type='hidden' name='returnurl' value='" . htmlspecialchars(basename($_SERVER['SCRIPT_NAME'])) . "'>
        <select name='newaffiliateid'>";
        $aOtherPublishers = _multiSort($aOtherPublishers, 'name', 'publisher_id');
        foreach ($aOtherPublishers as $otherPublisherId => $aOtherPublisher) {
            $otherPublisherName = $aOtherPublisher['name'];
            if ($aOtherPublisher['publisher_id'] != $affiliateid) {
                $form .= "<option value='" . $aOtherPublisher['publisher_id'] . "'>" . htmlspecialchars($otherPublisherName) . "</option>";
            }
        }
        $form .= "</select><input type='image' class='submit' src='" . OX::assetPath() . "/images/" . $phpAds_TextDirection . "/go_blue.gif'></form>";

        addPageFormTool($GLOBALS['strMoveTo'], 'iconZoneMove', $form);
    }

    //delete
    if (OA_Permission::isAccount(OA_ACCOUNT_ADMIN)
       || (OA_Permission::isAccount(OA_ACCOUNT_MANAGER) && OA_Permission::hasPermission(OA_PERM_MANAGER_DELETE))
       || (OA_Permission::isAccount(OA_ACCOUNT_TRAFFICKER) && OA_Permission::hasPermission(OA_PERM_ZONE_DELETE))
    ) {
        $deleteConfirm = phpAds_DelConfirm($GLOBALS['strConfirmDeleteZone']);
        addPageLinkTool($GLOBALS["strDelete"], MAX::constructUrl(MAX_URL_ADMIN, "zone-delete.php?token=" . urlencode($token) . "&affiliateid=$affiliateid&zoneid=$zoneid&returnurl=affiliate-zones.php"), "iconDelete", null, $deleteConfirm);
    }

    //shortcut
    addPageShortcut($GLOBALS['strBackToZones'], MAX::constructUrl(MAX_URL_ADMIN, "affiliate-zones.php?affiliateid=$affiliateid"), "iconBack");
    $entityString = _getEntityString($aEntities);
    addPageShortcut($GLOBALS['strZoneHistory'], MAX::constructUrl(MAX_URL_ADMIN, "stats.php?entity=zone&breakdown=history&$entityString"), 'iconStatistics');
}

function addChannelPageTools($agencyid, $websiteId, $channelid, $channelType)
{
    if ($channelType == 'publisher') {
        $deleteReturlUrl = MAX::constructUrl(MAX_URL_ADMIN, 'affiliate-channels.php');
    } else {
        $deleteReturlUrl = MAX::constructUrl(MAX_URL_ADMIN, 'channel-index.php');
    }

    $token = phpAds_SessionGetToken();

    //duplicate
    addPageLinkTool($GLOBALS["strDuplicate"], MAX::constructUrl(MAX_URL_ADMIN, "channel-modify.php?token=" . urlencode($token) . "&duplicate=true&agencyid=$agencyid&affiliateid=$websiteId&channelid=$channelid&returnurl=" . urlencode(basename($_SERVER['SCRIPT_NAME']))), "iconTargetingChannelDuplicate");

    //delete
    $deleteConfirm = phpAds_DelConfirm($GLOBALS['strConfirmDeleteChannel']);
    addPageLinkTool($GLOBALS["strDelete"], MAX::constructUrl(MAX_URL_ADMIN, "channel-delete.php?token=" . urlencode($token) . "&agencyid=$agencyid&affiliateid=$websiteId&channelid=$channelid&returnurl=$deleteReturlUrl"), "iconDelete", null, $deleteConfirm);
}


/**
 * Builds Pear pager object, preconfigured with items per page. Pager links are
 * processed to make them more readable. Also items name in summary can be added.
 *
 * @param iterable $items
 * @param int $itemsPerPage
 * @param bool $withNumbers
 * @param string $itemsName
 * @return Pager_Common
 *
 * @deprecated 7.0.0 Will be removed in 7.1 with PEAR Pager, use RV\Admin\UI\Pager instead
 */
function OX_buildPager(
    $items,
    $itemsPerPage,
    $withNumbers = true,
    $itemsName = '',
    $delta = 4,
    $currentPage = null,
    $fileName = null,
    $params = null,
) {
    require_once MAX_PATH . '/lib/pear/Pager/Pager.php';

    $oTrans = new OX_Translation();

    /** prepare paging **/
    $count = count($items);
    $delta = $withNumbers ? $delta : 0;


    $pagerOptions = [
        'mode' => 'Sliding',
        'perPage' => min(100, max(1, $itemsPerPage)),
        'delta' => $delta,
        'totalItems' => $count,
        'prevImg' => '&lt; ' . $oTrans->translate('Back'),
        'nextImg' => $oTrans->translate('Next') . ' &gt;',
        'urlVar' => 'p',
        'linkClass' => 'page',
        'curPageLinkClassName' => 'current',
        'spacesBeforeSeparator' => 0,
        'httpMethod' => 'GET',
        'spacesAfterSeparator' => 0,
    ];
    if (!empty($fileName)) {
        $pagerOptions['fileName'] = $fileName;
        $pagerOptions['fixFileName'] = false;
    }
    if (!empty($params)) {
        $pagerOptions['extraVars'] = $params;
    }
    if (!empty($currentPage)) {
        $pagerOptions['currentPage'] = $currentPage;
    }

    $pager = Pager::factory($pagerOptions);
    [$from, $to] = $pager->getOffsetByPageId();
    $summary = "<em>$from</em>-<em>$to</em> of <em>" . $pager->numItems() . " $itemsName</em>";
    $pager->summary = $summary;

    //override links with shorter pager controls
    if (!$withNumbers) {
        $links = $pager->links;
        $shortLinks = preg_replace("/<span class=\"current\">\d+<\/span>/i", "<span class='summary'>$summary</span>", $links);
        $shortLinks = preg_replace("/\[\d+\]/", "", $shortLinks);
        $pager->links = $shortLinks;
    }

    return $pager;
}
