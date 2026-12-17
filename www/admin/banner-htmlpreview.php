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
require_once MAX_PATH . '/www/admin/config.php';
require_once MAX_PATH . '/www/admin/lib-statistics.inc.php';
require_once MAX_PATH . '/lib/max/other/html.php';

/*-------------------------------------------------------*/
/* Main code                                             */
/*-------------------------------------------------------*/

OA_Permission::enforceAccount(OA_ACCOUNT_MANAGER, OA_ACCOUNT_ADVERTISER);
OA_Permission::enforceAccessToObject('banners', $bannerid);

$aBanner = Admin_DA::getAd((int) $bannerid);

if (!empty($aBanner)) {
    [$width, $height, $autoSize] = MAX_bannerPreviewSize($aBanner);

    (new \RV\Admin\Template('banner-htmlpreview.html.twig'))->assign([
        'page_title' => phpAds_buildBannerName($bannerid, $aBanner['name'], $aBanner['alt'], 30, false),
        'preview' => MAX_bannerPreview($bannerid, $aBanner),
        'size' => ($aBanner['type'] == 'txt' || $autoSize) ? null : "{$width} × {$height}",
    ])->display();
}
