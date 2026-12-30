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

require_once LIB_PATH . '/Extension/bannerTypeHtml/bannerTypeHtml.php';

/**
 * A type of HTML banner that can't be set through the API, for the tests
 */
class Plugins_BannerTypeHtml_TestBannerTypes_UnsupportedHtml extends Plugins_BannerTypeHTML {}
