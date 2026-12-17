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

declare(strict_types=1);

namespace RV\Admin;

/**
 * The data of the Home page (dashboard.php, dashboard.html.twig) for the
 * administrator or a manager: the statistics of the last 7 days, the
 * campaigns' latest status changes and the latest changes in the audit
 * trail. The admin pages run in the user's time zone (www/admin/config.php).
 */
final class Dashboard
{
    public const DAYS = 7;

    /**
     * Impressions and clicks of each of the last 7 days (today excluded), and
     * the totals of the 7 days before.
     *
     * @return array{days: list<array{date: string, label: string, impressions: int, clicks: int}>, previous: array{impressions: int, clicks: int}}
     */
    public static function statistics(): array
    {
        $tz = new \DateTimeZone(date_default_timezone_get());
        $utc = new \DateTimeZone('UTC');
        $end = new \DateTimeImmutable('today', $tz);
        $start = $end->modify('-' . (2 * self::DAYS) . ' days');

        // Hourly totals, added up by local day
        $doDsah = \OA_Dal::factoryDO('data_summary_ad_hourly');
        $table = $doDsah->tableName();
        $doDsah->selectAdd();
        $doDsah->selectAdd("{$table}.date_time AS date_time");
        $doDsah->selectAdd("SUM({$table}.impressions) AS total_impressions");
        $doDsah->selectAdd("SUM({$table}.clicks) AS total_clicks");
        $doDsah->whereAdd("{$table}.date_time >= " . \DBC::makeLiteral($start->setTimezone($utc)->format('Y-m-d H:i:s')));
        $doDsah->whereAdd("{$table}.date_time < " . \DBC::makeLiteral($end->setTimezone($utc)->format('Y-m-d H:i:s')));
        if (\OA_Permission::isAccount(OA_ACCOUNT_MANAGER)) {
            $doBanners = \OA_Dal::factoryDO('banners');
            $doCampaigns = \OA_Dal::factoryDO('campaigns');
            $doClients = \OA_Dal::factoryDO('clients');
            $doClients->agencyid = \OA_Permission::getEntityId();
            $doCampaigns->joinAdd($doClients);
            $doBanners->joinAdd($doCampaigns);
            $doDsah->joinAdd($doBanners);
        }
        $doDsah->groupBy("{$table}.date_time");
        $doDsah->find();

        $aByDay = [];
        while ($doDsah->fetch()) {
            $day = (new \DateTimeImmutable((string) $doDsah->date_time, $utc))->setTimezone($tz)->format('Y-m-d');
            $aByDay[$day]['impressions'] = ($aByDay[$day]['impressions'] ?? 0) + (int) $doDsah->total_impressions;
            $aByDay[$day]['clicks'] = ($aByDay[$day]['clicks'] ?? 0) + (int) $doDsah->total_clicks;
        }

        $oTrans = new \OX_Translation();
        $aDays = [];
        $aPrevious = ['impressions' => 0, 'clicks' => 0];
        for ($i = 0; $i < 2 * self::DAYS; $i++) {
            $date = $start->modify("+{$i} days");
            $key = $date->format('Y-m-d');
            $impressions = $aByDay[$key]['impressions'] ?? 0;
            $clicks = $aByDay[$key]['clicks'] ?? 0;
            if ($i < self::DAYS) {
                $aPrevious['impressions'] += $impressions;
                $aPrevious['clicks'] += $clicks;
                continue;
            }
            $aDays[] = [
                'date' => \RV_Admin_DateTimeFormat::formatLocalDate($key),
                // The short day names are translated, e.g. "Mon"
                'label' => (string) $oTrans->translate($date->format('D')),
                'impressions' => $impressions,
                'clicks' => $clicks,
            ];
        }

        return ['days' => $aDays, 'previous' => $aPrevious];
    }

    /**
     * The latest status changes of the campaigns (added, started, paused…),
     * recorded with the audit trail by DataObjects_Campaigns.
     *
     * @return list<array{name: string, campaignid: string, clientid: string, advertiser: string, action: string, time: string, datetime: string}>
     */
    public static function campaignActivity(): array
    {
        $oCache = new \OA_Cache('campaignOverview', 'Widgets');
        $aCache = $oCache->load(true);
        if (!isset($aCache['maxItems'])) {
            return [];
        }

        $aCampaigns = [];
        if (\OA_Permission::isAccount(OA_ACCOUNT_ADMIN)) {
            $aAccountIds = array_keys($aCache['aAccounts']);
        } else {
            $aAccountIds = \OA_Permission::getOwnedAccounts(\OA_Permission::getAccountId());
        }
        foreach ($aAccountIds as $accountId) {
            foreach ($aCache['aAccounts'][$accountId] ?? [] as $aAction) {
                $aCampaigns[$aAction['auditid']] = $aAction;
            }
        }
        krsort($aCampaigns);
        $aCampaigns = array_slice($aCampaigns, 0, $aCache['maxItems'], true);
        if ([] === $aCampaigns) {
            return [];
        }

        // When each happened, and the advertisers' names
        $aUpdated = [];
        $doAudit = \OA_Dal::factoryDO('audit');
        $doAudit->whereInAdd('auditid', array_keys($aCampaigns));
        $doAudit->find();
        while ($doAudit->fetch()) {
            $aUpdated[$doAudit->auditid] = (string) $doAudit->updated;
        }
        $aAdvertisers = [];
        $aClientIds = array_filter(array_unique(array_column($aCampaigns, 'clientid')));
        if ([] !== $aClientIds) {
            $doClients = \OA_Dal::factoryDO('clients');
            $doClients->whereInAdd('clientid', $aClientIds);
            $doClients->find();
            while ($doClients->fetch()) {
                $aAdvertisers[$doClients->clientid] = (string) $doClients->clientname;
            }
        }

        $aResult = [];
        foreach ($aCampaigns as $auditId => $aAction) {
            $aResult[] = [
                'name' => (string) $aAction['name'],
                // Emptied when the campaign was deleted
                'campaignid' => (string) $aAction['campaignid'],
                'clientid' => (string) $aAction['clientid'],
                'advertiser' => $aAdvertisers[$aAction['clientid']] ?? '',
                'action' => (string) $aAction['action'],
            ] + self::when($aUpdated[$auditId] ?? null, true);
        }

        return $aResult;
    }

    /**
     * Whether the user has any campaign, to tell an empty activity list
     * from an installation not used yet.
     */
    public static function hasCampaigns(): bool
    {
        $doCampaigns = \OA_Dal::factoryDO('campaigns');
        if (\OA_Permission::isAccount(OA_ACCOUNT_MANAGER)) {
            $doClients = \OA_Dal::factoryDO('clients');
            $doClients->agencyid = \OA_Permission::getEntityId();
            $doCampaigns->joinAdd($doClients);
        }
        $doCampaigns->limit(1);

        return $doCampaigns->count() > 0;
    }

    /**
     * The latest changes in the audit trail, in the last 7 days.
     *
     * @return list<array{auditid: string, username: string, action: string, context: string, name: string, contextid: string, time: string, datetime: string}>
     */
    public static function recentChanges(): array
    {
        $aParams = [];
        if (\OA_Permission::isAccount(OA_ACCOUNT_MANAGER)) {
            $aParams['account_id'] = \OA_Permission::getAccountId();
        }

        $oAudit = new \OA_Dll_Audit();
        $aResult = [];
        foreach ($oAudit->getAuditLogForAuditWidget($aParams) as $aAudit) {
            $aResult[] = [
                'auditid' => (string) $aAudit['auditid'],
                'username' => (string) $aAudit['username'],
                'action' => (string) $oAudit->getActionName((int) $aAudit['actionid']),
                'context' => (string) $aAudit['context'],
                'name' => (string) ($aAudit['details']['key_desc'] ?? ''),
                'contextid' => (string) $aAudit['contextid'],
            ] + self::when($aAudit['updated'], false);
        }

        return $aResult;
    }

    /**
     * When something happened: the time if today, else the date.
     *
     * @param ?string $dateTime Y-m-d H:i:s
     * @param bool    $isUtc    Whether in UTC, else in the user's time zone
     *
     * @return array{time: string, datetime: string}
     */
    private static function when(?string $dateTime, bool $isUtc): array
    {
        if (null === $dateTime || '' === $dateTime) {
            return ['time' => '', 'datetime' => ''];
        }
        $tz = new \DateTimeZone(date_default_timezone_get());
        $oDate = new \DateTimeImmutable($dateTime, $isUtc ? new \DateTimeZone('UTC') : $tz);
        $oDate = $oDate->setTimezone($tz);
        $local = $oDate->format('Y-m-d H:i:s');

        return [
            'time' => $oDate->format('Y-m-d') === (new \DateTimeImmutable('now', $tz))->format('Y-m-d')
                ? \RV_Admin_DateTimeFormat::formatLocalTime($local)
                : \RV_Admin_DateTimeFormat::formatLocalDate($local),
            'datetime' => $oDate->format('c'),
        ];
    }
}
