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

/**
 * Helper methods for campaign zone linking (campaign-zone.php and the
 * campaign-zone-zones.php and campaign-zone-link.php requests of its page).
 */
class OA_Admin_UI_CampaignZoneLink
{
    public const WEBSITES_PER_PAGE = 10;


    /**
     * The zones of one panel ("available" or "linked") of the campaign zone
     * linking page, as campaign-zone/panel.html.twig renders them.
     *
     * @param bool $single Whether the request is about this panel only
     *                     (parameters "text" and "p") or both (parameters
     *                     "text-<panel>" and "page-<panel>")
     */
    public static function createTemplateWithModel($panel, $single = true): \RV\Admin\Template
    {
        $agencyId = OA_Permission::getAgencyId();
        $oDalZones = OA_Dal::factoryDAL('zones');
        $infix = ($single ? '' : '-' . $panel);
        phpAds_registerGlobalUnslashed('action', 'campaignid', 'clientid', "text$infix", "page$infix");

        $campaignId = $GLOBALS['campaignid'];
        $text = $GLOBALS["text$infix"];
        $linked = ($panel == 'linked');
        $showStats = !empty($GLOBALS['_MAX']['CONF']['ui']['zoneLinkingStatistics']);

        $websites = $oDalZones->getWebsitesAndZonesList($agencyId, $campaignId, $linked, $text);

        $matchingZones = 0;
        foreach ($websites as $aWebsite) {
            $matchingZones += count($aWebsite['zones']);
        }

        $aZonesCounts = [
            'all' => $oDalZones->countZones($agencyId, $campaignId, $linked),
            'matching' => $matchingZones,
        ];

        $pagerFileName = 'campaign-zone-zones.php';
        $pagerParams = [
            'clientid' => $GLOBALS['clientid'],
            'campaignid' => $GLOBALS['campaignid'],
            'status' => $panel,
            'text' => $text,
        ];

        $currentPage = null;
        if (!$single) {
            $currentPage = $GLOBALS["page$infix"];
        }

        $oTpl = new \RV\Admin\Template('campaign-zone/panel.html.twig');
        $oPager = OX_buildPager(
            $websites,
            self::WEBSITES_PER_PAGE,
            true,
            'websites',
            2,
            $currentPage,
            $pagerFileName,
            $pagerParams,
        );
        $oTopPager = OX_buildPager(
            $websites,
            self::WEBSITES_PER_PAGE,
            false,
            'websites',
            2,
            $currentPage,
            $pagerFileName,
            $pagerParams,
        );

        [$itemsFrom, $itemsTo] = $oPager->getOffsetByPageId();
        $websites = array_slice($websites, $itemsFrom - 1, self::WEBSITES_PER_PAGE, true);

        // Add statistics for the displayed zones if required
        if ($showStats) {
            $oDalZones->mergeStatistics($websites, $campaignId);
        }

        // Count how many zone are displayed
        $showingCount = 0;
        foreach ($websites as $website) {
            $showingCount += count($website['zones']);
        }
        $aZonesCounts['showing'] = $showingCount;

        $oTpl->assign('pager', $oPager);
        $oTpl->assign('topPager', $oTopPager);

        // Names with the searched text in bold, as {boldSearchPhrase}
        foreach ($websites as &$website) {
            $website['name_html'] = self::boldSearchPhrase($website['name'], $text);
            foreach ($website['zones'] as &$zone) {
                $zone['name_html'] = self::boldSearchPhrase($zone['name'], $text);
            }
            unset($zone);
        }
        unset($website);

        $oTpl->assign('websites', $websites);
        $oTpl->assign('zonescounts', $aZonesCounts);
        $oTpl->assign('text', $text);
        $oTpl->assign('status', $panel);
        $oTpl->assign('page', $oTopPager->getCurrentPageID());

        $oTpl->assign('showStats', $showStats);
        $oTpl->assign('colspan', ($showStats ? 5 : 2));

        return $oTpl;
    }

    /**
     * The text, escaped, with the first match of the search phrase in bold.
     */
    public static function boldSearchPhrase(?string $text, ?string $search): string
    {
        $text = (string) $text;
        $pos = '' === (string) $search ? false : stripos($text, (string) $search);
        if (false === $pos) {
            return htmlspecialchars($text);
        }
        $len = strlen((string) $search);

        return htmlspecialchars(substr($text, 0, $pos))
            . '<b class="font-semibold text-primary">' . htmlspecialchars(substr($text, $pos, $len)) . '</b>'
            . htmlspecialchars(substr($text, $pos + $len));
    }
}
