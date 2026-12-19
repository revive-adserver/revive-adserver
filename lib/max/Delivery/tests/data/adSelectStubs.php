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
 * Stubs that _adSelect() calls when they exist, for
 * tests/Unit/Max/Delivery/AdSelectTest.php. PHPUnit loads every test file
 * before running any test, so they behave like the real functions unless a
 * test sets $GLOBALS['rand_val'] and $GLOBALS['test_MAX_cacheGetAd_val'].
 */

/**
 * Controls the mt_rand() output in _adSelect()
 */
function test_mt_rand($low, $high)
{
    if (!isset($GLOBALS['rand_val'])) {
        return mt_rand($low, $high);
    }

    return $GLOBALS['rand_val'] * $high;
}

/**
 * Overrides MAX_cacheGetAd() in _adSelect()
 */
function test_MAX_cacheGetAd($ad_id)
{
    if (!isset($GLOBALS['test_MAX_cacheGetAd_val'])) {
        return MAX_cacheGetAd($ad_id);
    }
    if (isset($GLOBALS['test_MAX_cacheGetAd_val'][$ad_id])) {
        return $GLOBALS['test_MAX_cacheGetAd_val'][$ad_id];
    }

    return [];
}
