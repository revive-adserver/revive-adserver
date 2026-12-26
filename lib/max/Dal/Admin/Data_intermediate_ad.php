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

require_once MAX_PATH . '/lib/max/Dal/Common.php';

class MAX_Dal_Admin_Data_intermediate_ad extends MAX_Dal_Common
{
    public $table = 'data_intermediate_ad';

    /**
     * A method to determine the number of impressions, clicks and conversions
     * delivered by a given campaign to date.
     *
     * Can also determine the delivery information up to a given operation
     * interval end date.
     *
     * @param integer    $campaignId The campaign ID.
     * @param PEAR::Date $oDate      An optional date. If present, limits
     *                               delivery information to that which is
     *                               in or before this maximum possible
     *                               operation interval end date.
     * @return MDB2Record
     */
    public function getDeliveredByCampaign($campaignId, $oDate = null)
    {
        $prefix = $this->getTablePrefix();
        $oDbh = OA_DB::singleton();
        $tableB = $oDbh->quoteIdentifier($prefix . 'banners', true);
        $tableD = $oDbh->quoteIdentifier($prefix . 'data_intermediate_ad', true);
        $query = "
            SELECT
                SUM(dia.impressions) AS impressions_delivered,
                SUM(dia.clicks) AS clicks_delivered,
                SUM(dia.conversions) AS conversions_delivered
            FROM
                {$tableB} AS b,
                {$tableD} AS dia
            WHERE
                b.campaignid = " . DBC::makeLiteral($campaignId) . "
                AND
                b.bannerid = dia.ad_id";
        if (!is_null($oDate)) {
            $query .= "
                AND
                dia.interval_end <= '" . $oDate->format('%Y-%m-%d %H:%M:%S') . "'";
        }
        return DBC::FindRecord($query);
    }

    /**
     * A method to determine the number of impressions, clicks and conversions
     * delivered by a given ecpm campaign to date.
     *
     * Can also determine the delivery information up to a given operation
     * interval end date.
     *
     * @param integer    $agencyId The agency ID.
     * @param PEAR::Date $oDate      Limits delivery information to that which is
     *                               after this date.
     * @param integer    $priority Campaign priority (by default eCPM priority).
     * @return array
     */
    public function getDeliveredEcpmCampainImpressionsByAgency($agencyId, $oDate, $priority = null)
    {
        $prefix = $this->getTablePrefix();
        $oDbh = OA_DB::singleton();
        $priority ??= DataObjects_Campaigns::PRIORITY_ECPM;
        $query = "
            SELECT
                c.campaignid AS campaignid,
                SUM(dia.impressions) AS impressions_delivered
            FROM
                {$oDbh->quoteIdentifier($prefix . 'clients', true)} AS cl,
                {$oDbh->quoteIdentifier($prefix . 'campaigns', true)} AS c,
                {$oDbh->quoteIdentifier($prefix . 'banners', true)} AS b,
                {$oDbh->quoteIdentifier($prefix . 'data_intermediate_ad', true)} AS dia
            WHERE
                cl.agencyid = " . DBC::makeLiteral($agencyId) . "
                AND c.status = " . OA_ENTITY_STATUS_RUNNING . "
                AND c.priority = " . $priority . "
                AND cl.clientid = c.clientid
                AND b.bannerid = dia.ad_id
                AND b.campaignid = c.campaignid
                AND dia.interval_end >= '" . $oDate->format('%Y-%m-%d %H:%M:%S') . "'
            GROUP BY
                c.campaignid";
        $rs = DBC::NewRecordSet($query);
        if (PEAR::isError($rs)) {
            return false;
        }
        return $rs->getAll([], 'campaignid');
    }

    /**
     * TODO: Should we refactor this method in more general one?
     * (maybe by creating common abstract class for all summary tables?)
     *
     * @param string $operation  Either + or -
     * @param int $basketValue
     * @param int $numItems
     * @param int $ad_id
     * @param int $creative_id
     * @param int $zone_id
     * @param strin $day
     * @param string $hour
     * @return unknown
     */
    public function addConversion(
        $operation,
        $basketValue,
        $numItems,
        $ad_id,
        $creative_id,
        $zone_id,
        $day,
        $hour,
        $table = null,
    ) {
        $prefix = $this->getTablePrefix();
        if ($operation != '-') {
            $operation = '+';
        }
        if ($table == null) {
            $table = $this->table;
        }
        // Only the summary tables have the revenue
        $setRevenue = $table == $this->table ? '' : $this->getConversionRevenueSql($operation, $ad_id);
        $oDbh = OA_DB::singleton();
        $table = $oDbh->quoteIdentifier($prefix . $table, true);
        $query = '
            UPDATE ' . $table
                . ' SET ' . $setRevenue . 'conversions=conversions' . $operation . '1
                    , total_basket_value=total_basket_value' . $operation . DBC::makeLiteral($basketValue) . '
                    , total_num_items=total_num_items' . $operation . DBC::makeLiteral($numItems) . '
                    , updated = \'' . OA::getNow() . '\'
                WHERE
                       ad_id       = ' . DBC::makeLiteral($ad_id) . '
                   AND creative_id = ' . DBC::makeLiteral($creative_id) . '
                   AND zone_id     = ' . DBC::makeLiteral($zone_id) . '
                   AND date_time   = ' . DBC::makeLiteral(sprintf("%s %02d:00:00", $day, $hour));

        return DBC::execute($query);
    }

    /**
     * A method to get the SQL that adds the revenue of a conversion to a
     * summary table, or removes it, when the campaign is paid per conversion.
     * With any other pricing model, a conversion doesn't change the revenue.
     *
     * An added conversion has the current price of the campaign. The price of
     * a removed one is not stored, so it's the average of those in the row.
     *
     * @param string $operation Either + or -
     * @param int $ad_id
     * @return string The assignment, to be placed before the one of the
     *                conversions, as MySQL would use their new value otherwise.
     */
    private function getConversionRevenueSql($operation, $ad_id)
    {
        $doBanners = OA_Dal::factoryDO('banners');
        $doBanners->bannerid = $ad_id;
        $doCampaigns = OA_Dal::factoryDO('campaigns');
        $doCampaigns->revenue_type = MAX_FINANCE_CPA;
        $doCampaigns->joinAdd($doBanners);
        if (!$doCampaigns->find(true)) {
            return '';
        }
        if ($operation == '-') {
            return 'total_revenue=CASE WHEN conversions > 1 THEN total_revenue * (conversions - 1) / conversions ELSE 0 END
                    , ';
        }

        return 'total_revenue=COALESCE(total_revenue, 0)+' . DBC::makeLiteral((float) $doCampaigns->revenue) . '
                    , ';
    }
}
