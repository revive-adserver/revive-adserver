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

require_once LIB_PATH . '/Extension/bannerTypeText/bannerTypeText.php';

/**
 * A type of text banner added by a plugin, for the tests
 */
class Plugins_BannerTypeText_TestBannerTypes_CustomText extends Plugins_BannerTypeText implements ApiFieldsInterface
{
    use ApiFieldsTrait;
}
