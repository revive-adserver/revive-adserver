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

/*
 * The addUrlParams delivery hook for tests/Unit/Max/Delivery/AdRenderTest.php
 */

function Plugin_test_fake_Delivery_addUrlParams($aAd)
{
    return ['add' => 'url'];
}
