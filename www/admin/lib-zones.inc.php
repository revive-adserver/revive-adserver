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

// Set define to prevent duplicate include
define('LIBZONES_INCLUDED', true);

// Define zonetypes
define("phpAds_ZoneBanners", 0);
define("phpAds_ZoneInteractive", 1);
define("phpAds_ZoneRaw", 2);
define("phpAds_ZoneCampaign", 3);

// delivery
define("RV_ZonePlugin", -1); // The type is in ext_zonetype, see RV\ZoneType\ZoneTypes
define("phpAds_ZoneBanner", 0);
/** @deprecated Removed in 7.0: the zones that have these types no longer work, see RV\ZoneType\ZoneTypes */
define("phpAds_ZoneInterstitial", 1);
define("phpAds_ZonePopup", 2);
define("phpAds_ZoneText", 3);
define("MAX_ZoneEmail", 4);
define("MAX_ZoneClick", 5);
define("MAX_ZoneMarketMigrated", 'market-zone-migrated');
define("OX_ZoneVideoInstream", 6);
define("OX_ZoneVideoOverlay", 7);
