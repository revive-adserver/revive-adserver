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

namespace RV\Admin\UI\Zone;

/**
 * The Linked Banners tab of a zone (zone-include.php) in the Twig layout:
 * plain data for zone-include.html.twig, built from the same queries and
 * rules as the legacy MAX_displayZoneEntitySelection(),
 * MAX_displayLinkedPlacementsAds() and MAX_displayLinkedAdsPlacements().
 */
final readonly class LinkedBannersPresenter
{
    public function __construct(
        private int $publisherId,
        private int $zoneId,
        private bool $hideInactive,
    ) {
    }

    /**
     * The chained selects to pick what to link: advertiser, then campaign,
     * then (when linking banners) banner. Each select only shows once the
     * one before it has a value, and is sent with the values before it.
     *
     * @param 'placement'|'ad' $entity What gets linked
     *
     * @return list<array{name: string, label: string, icon: string, selected: int, options: list<array{value: int, label: string}>, hidden: array<string, int>, last: bool}>
     */
    public function selection(string $entity, array $aAdvertisers, ?array $aPlacements, ?array $aAds, int $advertiserId, int $placementId, int $adId): array
    {
        $hidden = ['affiliateid' => $this->publisherId, 'zoneid' => $this->zoneId];
        $selects = [$this->select('advertiser', 'clientid', $aAdvertisers, $advertiserId, $hidden, false)];

        if ($advertiserId) {
            $hidden['clientid'] = $advertiserId;
            $selects[] = $this->select('placement', 'campaignid', $aPlacements ?? [], $placementId, $hidden, 'placement' === $entity);

            if ($placementId && 'ad' === $entity) {
                $hidden['campaignid'] = $placementId;
                $selects[] = $this->select('ad', 'bannerid', $aAds ?? [], $adId, $hidden, true);
            }
        }

        return $selects;
    }

    private function select(string $entity, string $name, array $aEntities, int $selected, array $hidden, bool $last): array
    {
        [$key, $label, $icon] = match ($entity) {
            'advertiser' => ['advertiser_id', 'SelectAdvertiser', 'advertiser'],
            'placement' => ['placement_id', 'SelectPlacement', 'campaign'],
            'ad' => ['ad_id', 'SelectAd', 'banner'],
        };

        $options = [];
        foreach (_multiSort($aEntities, 'name', 'advertiser_id') as $aEntity) {
            $text = $aEntity['name'];
            if ('placement' === $entity) {
                $text .= $this->bannerCount((int) $aEntity[$key]);
            }
            $options[] = ['value' => (int) $aEntity[$key], 'label' => $text];
        }

        return [
            'name' => $name,
            'label' => $GLOBALS['str' . $label] ?? $label,
            'icon' => $icon,
            'selected' => $selected,
            'options' => $options,
            'hidden' => $hidden,
            'last' => $last,
        ];
    }

    /**
     * " (n banner(s))" after the remnant campaigns, as the legacy select shows it.
     */
    private function bannerCount(int $placementId): string
    {
        $doCampaign = \OA_Dal::factoryDO('campaigns');
        $doCampaign->campaignid = $placementId;
        if (!$doCampaign->find(true) || $doCampaign->type != \DataObjects_Campaigns::CAMPAIGN_TYPE_DEFAULT) {
            return '';
        }

        $aParams = ['placement_id' => $placementId] + MAX_getLinkedAdParams($this->zoneId);
        $translation = new \OX_Translation();

        return ' (' . $translation->translate($GLOBALS['strWithXBanners'], ['bannerCount' => count(\Admin_DA::getAds($aParams))]) . ')';
    }

    /**
     * Campaigns linked to the zone, each with the banners of it linked to the zone.
     *
     * @param array<int, mixed> $aDirectLinkedAds Banners linked to the zone, by id: those
     *                                            of no linked campaign are returned apart
     * @param bool $showBanners Whether the banners of each campaign are shown (and
     *                          counted when hidden)
     *
     * @return array{rows: list<array>, hidden: int, direct: ?array{rows: list<array>, hidden: int}}
     */
    public function linkedCampaigns(?array $aParams, array $aDirectLinkedAds, bool $showBanners): array
    {
        $rows = [];
        $hidden = 0;
        $aPlacements = empty($aParams) ? [] : \Admin_DA::getPlacements($aParams);

        // Banners linked to the zone: a campaign may have had some unlinked
        $aLinked = array_column(\Admin_DA::getAdZones(['zone_id' => $this->zoneId], true), 'ad_id', 'ad_id');

        foreach ($aPlacements as $placementId => $aPlacement) {
            $active = OA_ENTITY_STATUS_RUNNING == $aPlacement['status'];
            if ($this->hideInactive && !$active) {
                $hidden++;
                continue;
            }

            $aAds = \Admin_DA::getAds(['placement_id' => $placementId] + $aParams, true);
            foreach ($aAds as $aAd) {
                unset($aDirectLinkedAds[$aAd['ad_id']]);
            }
            $aAds = array_intersect_key($aAds, $aLinked);

            $banners = [];
            foreach ($showBanners ? $aAds : [] as $adId => $aAd) {
                $banner = $this->banner((int) $adId, $aAd, (int) $placementId, $aPlacement, false);
                if ($this->hideInactive && !$banner['active']) {
                    $hidden++;
                } else {
                    $banners[] = $banner;
                }
            }

            $rows[] = $this->campaign((int) $placementId, $aPlacement, true) + [
                'type' => \OX_Util_Utils::getCampaignTypeName($aPlacement['priority']),
                'banner_count' => count($aAds),
                'banners' => $banners,
            ];
        }

        $direct = null;
        if ([] !== $aDirectLinkedAds) {
            $direct = $this->linkedBanners(['ad_id' => implode(',', array_keys($aDirectLinkedAds))]);
        }

        return ['rows' => $rows, 'hidden' => $hidden, 'direct' => $direct];
    }

    /**
     * Banners linked to the zone, grouped by campaign.
     *
     * @return array{rows: list<array>, hidden: int}
     */
    public function linkedBanners(?array $aParams): array
    {
        $rows = [];
        $hidden = 0;
        $aPlacements = empty($aParams) ? [] : \Admin_DA::getPlacements($aParams);

        foreach ($aPlacements as $placementId => $aPlacement) {
            $aAds = \Admin_DA::getAds($aParams + ['placement_id' => $placementId], true);
            $active = OA_ENTITY_STATUS_RUNNING == $aPlacement['status'];
            if ($this->hideInactive && !$active) {
                $hidden += count($aAds);
                continue;
            }

            $banners = [];
            foreach ($aAds as $adId => $aAd) {
                $banner = $this->banner((int) $adId, $aAd, (int) $placementId, $aPlacement, true);
                if ($this->hideInactive && !$banner['active']) {
                    $hidden++;
                } else {
                    $banners[] = $banner;
                }
            }

            $rows[] = $this->campaign((int) $placementId, $aPlacement, false) + ['banners' => $banners];
        }

        return ['rows' => $rows, 'hidden' => $hidden];
    }

    private function campaign(int $placementId, array $aPlacement, bool $unlink): array
    {
        return [
            'id' => $placementId,
            'name' => $aPlacement['name'],
            'active' => OA_ENTITY_STATUS_RUNNING == $aPlacement['status'],
            'edit_url' => self::canEdit() ? "campaign-edit.php?clientid={$aPlacement['advertiser_id']}&campaignid={$placementId}" : null,
            'unlink_url' => $unlink ? $this->unlinkUrl('campaignid', $placementId) : null,
        ];
    }

    private function banner(int $adId, array $aAd, int $placementId, array $aPlacement, bool $unlink): array
    {
        [$width, $height] = MAX_bannerPreviewWindowSize($aAd);

        return [
            'id' => $adId,
            'name' => $aAd['name'],
            'active' => OA_ENTITY_STATUS_RUNNING == $aAd['status'] && OA_ENTITY_STATUS_RUNNING == $aPlacement['status'],
            'edit_url' => self::canEdit()
                ? "banner-edit.php?clientid={$aPlacement['advertiser_id']}&campaignid={$placementId}&bannerid={$adId}" : null,
            'unlink_url' => $unlink ? $this->unlinkUrl('bannerid', $adId) : null,
            'preview_width' => $width,
            'preview_height' => $height,
        ];
    }

    private function unlinkUrl(string $name, int $id): string
    {
        return 'zone-include.php?' . http_build_query([
            'affiliateid' => $this->publisherId,
            'zoneid' => $this->zoneId,
            $name => $id,
            'action' => 'remove',
            'token' => phpAds_SessionGetToken(),
        ]);
    }

    private static function canEdit(): bool
    {
        return \OA_Permission::isAccount(OA_ACCOUNT_ADMIN) || \OA_Permission::isAccount(OA_ACCOUNT_MANAGER);
    }
}
