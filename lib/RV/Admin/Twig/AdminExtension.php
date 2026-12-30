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

namespace RV\Admin\Twig;

use RV\ZoneType\ZoneTypes;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;

/**
 * Twig counterparts of the helpers registered by OA_Admin_Template.
 *
 * Only what the Twig templates need is ported; add more as pages move over.
 */
final class AdminExtension extends AbstractExtension
{
    public function getFunctions(): array
    {
        return [
            // Plain-text translation: the result is auto-escaped like any other value
            new TwigFunction('t', $this->translate(...)),
            // Translation that keeps the markup contained in the language string itself
            // (e.g. "<u>E</u>xport"); substituted values are always escaped.
            new TwigFunction('t_html', $this->translateHtml(...), ['is_safe' => ['html']]),
            new TwigFunction('asset', $this->asset(...)),
            new TwigFunction('admin_url', $this->adminUrl(...)),
            new TwigFunction('session_token', $this->sessionToken(...)),
            new TwigFunction('show_entity_ids', $this->showEntityIds(...)),
            new TwigFunction('campaign_status', $this->campaignStatus(...)),
            new TwigFunction('campaign_type', $this->campaignType(...)),
            new TwigFunction('tracker_type', $this->trackerType(...)),
            // phpAds_getBannerSize() returns markup (<bdi>), so these are html-safe
            new TwigFunction('banner_size', $this->bannerSize(...), ['is_safe' => ['html']]),
            new TwigFunction('zone_size', $this->zoneSize(...), ['is_safe' => ['html']]),
            new TwigFunction('zone_problem', ZoneTypes::getProblem(...)),
            new TwigFunction('number_separators', $this->numberSeparators(...)),
        ];
    }

    public function getFilters(): array
    {
        return [
            new TwigFilter('utc_to_local', $this->utcToLocal(...)),
            // Applies form element decorators (OA_Admin_UI_Decorator) to the rendered markup
            new TwigFilter('form_decorate', $this->formDecorate(...), ['is_safe' => ['html']]),
        ];
    }

    /**
     * @param list<\OA_Admin_UI_Decorator>|null $decorators
     */
    public function formDecorate(string $html, ?array $decorators): string
    {
        foreach ($decorators ?? [] as $decorator) {
            $html = $decorator->render($html);
        }

        return $html;
    }

    /**
     * The thousands and decimal separators of the user's language, as
     * numberFormat.js.php uses them, for the page scripts that format numbers.
     *
     * @return array{thousands: string, decimal: string}
     */
    public function numberSeparators(): array
    {
        $locale = localeconv();

        return [
            'thousands' => (string) ($GLOBALS['phpAds_ThousandsSeperator'] ?? $locale['thousands_sep'] ?? ','),
            'decimal' => (string) ($GLOBALS['phpAds_DecimalPoint'] ?? $locale['decimal_point'] ?? '.'),
        ];
    }

    public function translate(string $key, array $values = []): string
    {
        $string = $GLOBALS['str' . $key] ?? $key;

        return $values !== [] ? vsprintf($string, $values) : $string;
    }

    public function translateHtml(string $key, array $values = []): string
    {
        return $this->translate($key, array_map(
            static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES),
            $values,
        ));
    }

    public function asset(string $path = ''): string
    {
        return \OX::assetPath() . ('' === $path ? '' : '/' . ltrim($path, '/'));
    }

    public function adminUrl(string $path = ''): string
    {
        return \MAX::constructURL(MAX_URL_ADMIN, $path);
    }

    /**
     * Query-string fragment carrying the CSRF token, same as {rv_add_session_token}.
     */
    public function sessionToken(): string
    {
        return 'token=' . urlencode(phpAds_SessionGetToken());
    }

    public function showEntityIds(): bool
    {
        return !empty($GLOBALS['_MAX']['PREF']['ui_show_entity_id']);
    }

    public function utcToLocal(?string $input, ?string $type = null): string
    {
        if (empty($input)) {
            return '';
        }

        require_once MAX_PATH . '/lib/RV/Admin/DateTimeFormat.php';

        return 'date' === $type
            ? \RV_Admin_DateTimeFormat::formatUTCDate($input)
            : \RV_Admin_DateTimeFormat::formatUTCDateTime($input);
    }

    /**
     * Status key (used as a CSS modifier) and label of an entity status,
     * as {ox_campaign_status} renders them.
     *
     * @return array{key: string, text: string}
     */
    public function campaignStatus(int|string|null $status): array
    {
        [$key, $label] = match ((int) $status) {
            OA_ENTITY_STATUS_PENDING => ['pending', 'CampaignStatusPending'],
            OA_ENTITY_STATUS_RUNNING => ['running', 'CampaignStatusRunning'],
            OA_ENTITY_STATUS_PAUSED => ['paused', 'CampaignStatusPaused'],
            OA_ENTITY_STATUS_AWAITING => ['awaiting', 'CampaignStatusAwaiting'],
            OA_ENTITY_STATUS_EXPIRED => ['expired', 'CampaignStatusExpired'],
            OA_ENTITY_STATUS_INACTIVE => ['inactive', 'CampaignStatusInactive'],
            OA_ENTITY_STATUS_APPROVAL => ['approval', 'CampaignStatusApproval'],
            OA_ENTITY_STATUS_REJECTED => ['rejected', 'CampaignStatusRejected'],
            default => ['unknown', ''],
        };

        return ['key' => $key, 'text' => '' === $label ? '' : $this->translate($label)];
    }

    /**
     * Label of a campaign type, as {ox_campaign_type} renders it.
     */
    public function campaignType(int|string|null $type): string
    {
        return match (true) {
            $type == OX_CAMPAIGN_TYPE_OVERRIDE => $this->translate('Override'),
            $type == OX_CAMPAIGN_TYPE_CONTRACT_NORMAL => $this->translate('Contract'),
            $type == OX_CAMPAIGN_TYPE_REMNANT, $type == OX_CAMPAIGN_TYPE_ECPM => $this->translate('Remnant'),
            default => (string) $type,
        };
    }

    /**
     * Label of a tracker (conversion) type, as {ox_tracker_type} renders it.
     */
    public function trackerType(int|string|null $type): string
    {
        $key = $GLOBALS['_MAX']['CONN_TYPES'][$type] ?? null;

        // The connection types are names of language strings: "strXxx"
        return null === $key ? '' : $this->translate(substr((string) $key, 3));
    }

    /**
     * Same output as {ox_banner_size}.
     */
    public function bannerSize(int|string $width, int|string $height): string
    {
        // lib-size.inc.php defines $phpAds_IAB at file scope: make it global
        // before including it from inside a method, as {ox_banner_size} does.
        global $phpAds_IAB;
        require_once MAX_PATH . '/www/admin/lib-size.inc.php';

        return \phpAds_getBannerSize(-1 == $width ? '*' : $width, -1 == $height ? '*' : $height);
    }

    /**
     * Same output as {ox_zone_size}, with the names of the zone types added by plugins.
     */
    public function zoneSize(int|string $width, int|string $height, int|string $delivery, ?string $extZoneType = null): string
    {

        $type = ZoneTypes::getForZone([
            'delivery' => $delivery,
            'ext_zonetype' => $extZoneType,
            'width' => $width,
            'height' => $height,
        ]);

        // The types that don't work are shown with the icon of the zone, see zone_problem()
        $typeName = $type->isMissing() ? '' : ' (' . htmlspecialchars($type->getName()) . ')';

        // Types can also have a fixed size which is a real one
        if (($type->getFixedSize()[0] ?? 1) <= 0) {
            return htmlspecialchars($this->translate('Custom')) . $typeName;
        }

        $name = ZoneTypes::getSizes($type)[ZoneTypes::getSizeKey($width, $height)] ?? null;
        $size = null === $name ? $this->bannerSize($width, $height) : '<bdi>' . htmlspecialchars($name) . '</bdi>';

        return null === $type->getExtZoneType() ? $size : $size . $typeName;
    }
}
