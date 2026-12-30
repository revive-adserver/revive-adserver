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

require_once LIB_PATH . '/Extension/bannerTypeHtml/bannerTypeHtml.php';

/**
 * A type of HTML banner added by a plugin, for the tests
 */
class Plugins_BannerTypeHtml_TestBannerTypes_CustomHtml extends Plugins_BannerTypeHTML implements ApiFieldsInterface
{
    use ApiFieldsTrait;
}
