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

// Require the initialisation file
require_once '../../init.php';

// Required files
require_once MAX_PATH . '/lib/OA/Dal.php';
require_once MAX_PATH . '/www/admin/config.php';
require_once MAX_PATH . '/lib/max/Plugin.php';
require_once MAX_PATH . '/lib/max/other/lib-acl.inc.php';
require_once MAX_PATH . '/www/admin/lib-maintenance.inc.php';


// Security check
OA_Permission::enforceAccount(OA_ACCOUNT_ADMIN);

phpAds_registerGlobal('action');

$aNotice = null;
if (!empty($action) && ($action == 'Recompile')) {
    OA_Permission::checkSessionToken();

    // Disable the time limit
    @set_time_limit(0);

    MAX_AclReCompileAll();
    $aNotice = ['type' => 'success', 'html' => $strAllBannerChannelCompiled];
}

OX_increaseMemoryLimit(OX_getMinimumRequiredMemory('maintenance'));

// Delivery rule sets
$aChannels = [];
$dalChannel = OA_Dal::factoryDAL('channel');
$rsChannel = $dalChannel->getChannelsAndAffiliates();
$rsChannel->find();
while ($rsChannel->fetch() && $row = $rsChannel->toArray()) {
    if (!MAX_AclValidate('channel-acl.php', ['channelid' => $row['channelid']])) {
        $aChannels[] = [
            'url' => 'channel-acl.php?' . http_build_query(['affiliateid' => $row['affiliateid'], 'channelid' => $row['channelid']]),
            'label' => empty($row['name']) ? $strUntitled : $row['name'],
        ];
    }
}

// Banners
$aBanners = [];
$dalBanners = OA_Dal::factoryDAL('banners');
$rsBanners = $dalBanners->getBannersCampaignsClients();
$rsBanners->find();
while ($rsBanners->fetch() && $row = $rsBanners->toArray()) {
    if (!MAX_AclValidate('banner-acl.php', ['bannerid' => $row['bannerid']])) {
        $aBanners[] = [
            'path' => [
                empty($row['clientname']) ? $strUntitled : $row['clientname'],
                empty($row['campaignname']) ? $strUntitled : $row['campaignname'],
            ],
            'url' => 'banner-acl.php?' . http_build_query(['clientid' => $row['clientid'], 'campaignid' => $row['campaignid'], 'bannerid' => $row['bannerid']]),
            'label' => empty($row['description']) ? $strUntitled : $row['description'],
        ];
    }
}

phpAds_MaintenanceHeader('acls');

(new \RV\Admin\Template('maintenance/check.html.twig'))
    ->assign([
        'notice' => $aNotice,
        'intro' => [$strBannerChannelResult],
        'groups' => [
            ['title' => $strChannels, 'items' => $aChannels, 'valid' => $strChannelCompiledLimitationsValid],
            ['title' => $strBanners, 'items' => $aBanners, 'valid' => $strBannerCompiledLimitationsValid],
        ],
        'repair' => [] === $aChannels && [] === $aBanners ? null : [
            'title' => $strErrorsFound,
            'html' => $strRepairCompiledLimitations,
            'label' => $strRecompile,
            'action' => 'Recompile',
            'token' => phpAds_SessionGetToken(),
        ],
    ])
    ->display();

\RV\Admin\UI\Layout::showFooter();
