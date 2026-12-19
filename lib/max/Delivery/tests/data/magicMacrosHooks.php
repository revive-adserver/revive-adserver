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
 * Delivery hooks for tests/Unit/Max/Delivery/AdRenderMagicMacrosTest.php
 */

function Plugin_adRender_test_1_Delivery_addMagicMacros(array $aBanner, string $code)
{
    return 'broken';
}

function Plugin_adRender_test_2_Delivery_addMagicMacros(array $aBanner, string $code): array
{
    return ['bar' => 'baz'];
}

function Plugin_adRender_test_3_Delivery_addMagicMacros(array $aBanner, string $code): array
{
    return ['bar' => 'bar', 'a' => 'b'];
}
