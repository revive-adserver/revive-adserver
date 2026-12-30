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

use RV\Extension\ZoneTypes\AbstractZoneType;

/**
 * A type of zone that can't be set through the API, for the tests
 */
class Plugins_ZoneTypes_TestFieldsZoneTypes_Unsupported extends AbstractZoneType {}
