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

require_once(MAX_PATH . '/lib/OA/Admin/Menu/IChecker.php');
require_once(MAX_PATH . '/lib/OA/Permission.php');

class Plugins_admin_openXVideoAds_vastMenuChecker implements OA_Admin_Menu_IChecker
{
    /**
     * @param OA_Admin_Menu_Section $oSection
     */
    public function check($oSection)
    {
        // this checker is called 6 times, not sure why, but we cache the lookup in a static variable
        static $cache = [];
        if (isset($cache[$oSection->getId()])) {
            return $cache[$oSection->getId()];
        }
        $enabled = false;
        require_once MAX_PATH . '/www/admin/plugins/videoReport/stats-api.php';
        $vast = new OX_Video_Report();
        phpAds_registerGlobal('clientid', 'campaignid', 'bannerid', 'zoneid');
        global $clientid, $campaignid, $bannerid, $zoneid, $affiliateid;
        //        echo "<pre>";debug_print_backtrace();
        switch ($oSection->getId()) {
            case 'stats-vast-advertiser':
                $enabled = $this->hasAccess('clients', $clientid) && $vast->doesAdvertiserHaveVast((int) $clientid);
                break;
            case 'stats-vast-campaign':
                $enabled = $this->hasAccess('campaigns', $campaignid) && $vast->doesCampaignHaveVast((int) $campaignid);
                break;
            case 'stats-vast-banner':
                $enabled = $this->hasAccess('banners', $bannerid) && $vast->doesBannerHaveVast((int) $bannerid);
                break;
            case 'stats-vast-zone':
                $enabled = $this->hasAccess('zones', $zoneid) && $vast->isZoneVast((int) $zoneid);
                break;
            case 'stats-vast-website':
                $enabled = $this->hasAccess('affiliates', $affiliateid) && $vast->doesWebsiteHaveVast((int) $affiliateid);
                break;
            case 'players-vast':
                return true;
                break;
            case 'zone-invocation':
                if ($this->hasAccess('zones', $zoneid) && $vast->isZoneVast((int) $zoneid)) {
                    $oSection->setNameKey('Video Invocation Code');
                    $oSection->setLink('plugins/videoReport/zone-invocation-code.php?zoneid=' . (int) $zoneid . '&affiliateid=' . (int) $affiliateid);
                }
                $enabled = true;
                break;
        }
        $cache[$oSection->getId()] = $enabled;
        return $enabled;
    }

    /**
     * Only look up the entities from the request that the user has access to
     *
     * @param string $entityTable
     * @param mixed $entityId
     * @return bool
     */
    private function hasAccess($entityTable, $entityId)
    {
        return (int) $entityId > 0 && OA_Permission::hasAccessToObject($entityTable, (int) $entityId);
    }
}
