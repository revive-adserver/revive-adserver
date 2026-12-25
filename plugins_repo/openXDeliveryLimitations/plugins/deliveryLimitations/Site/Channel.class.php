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

require_once LIB_PATH . '/Extension/deliveryLimitations/DeliveryLimitationsCommaSeparatedData.php';

/**
 * A Site delivery limitation plugin, for filtering delivery of ads on the
 * basis of the pre-defined channels.
 *
 * Works with:
 * A comma separated list of channel IDs.
 *
 * Valid comparison operators:
 * ==, =~, !=, !~
 *
 * @package    OpenXPlugin
 * @subpackage DeliveryLimitations
 *
 * @TODO overlap() methods now checks only if there is an overlap of channel ids.
 * Id does not check if contents of different channels overlap.
 */
class Plugins_DeliveryLimitations_Site_Channel extends Plugins_DeliveryLimitations_CommaSeparatedData
{
    public $bannerid;
    public $agencyid;
    public $defaultComparison = '=~';

    public function __construct()
    {
        parent::__construct();
        $this->nameEnglish = 'Site - Delivery Rule Set';
    }

    public function init($data)
    {
        parent::init($data);
        $this->aOperations['=='] = $this->translate('Is all of');
    }

    /**
     * Return if this plugin is available in the current context
     *
     * @return boolean
     */
    public function isAllowed($page = false)
    {
        return ($page != 'channel-acl.php');
    }

    public function getTemplate(): ?string
    {
        return 'acl/data-checklist.html.twig';
    }

    public function getTemplateVars(): array
    {
        $options = $links = [];
        foreach ($this->getChannels() as $aChannel) {
            $options[$aChannel['channelid']] = $aChannel['channelname'];
            $links[$aChannel['channelid']] = $this->getEditUrl($aChannel);
        }

        return ['options' => $options, 'links' => $links];
    }

    /**
     * The rule sets that could be used for the banner: the agency's and those
     * of the websites the banner is linked to, by name, selected ones first
     *
     * @return array<int, array<string, mixed>>
     */
    private function getChannels(): array
    {
        $conf = $GLOBALS['_MAX']['CONF'];
        $this->bannerid = $GLOBALS['bannerid'] ?? 0;

        $aChannels = $this->getAvailableChannels((int) $this->bannerid);

        $aSelected = $this->_expandData();
        $aSelectedChannels = [];
        // Sort the list, and move selected items to the top of the list
        usort($aChannels, _sortByChannelName(...));
        foreach ($aChannels as $index => $aChannel) {
            if (in_array($aChannel['channelid'], $aSelected)) {
                $aSelectedChannels[$index] = $aChannel;
                unset($aChannels[$index]);
            }
        }
        $aChannels = $aSelectedChannels + $aChannels;
        return $aChannels;
    }

    private function getEditUrl(array $aChannel): string
    {
        if (empty($aChannel['affiliateid'])) {
            return "channel-acl.php?agencyid={$aChannel['agencyid']}&channelid={$aChannel['channelid']}";
        }

        return "channel-acl.php?affiliateid={$aChannel['affiliateid']}&channelid={$aChannel['channelid']}";
    }

    /**
     * Returns the channels that can be used for a banner, i.e. the channels
     * of the agency owning the banner and of the websites it is linked to
     *
     * @param int $bannerId
     * @return array An array of channels, indexed by channel ID
     */
    private function getAvailableChannels(int $bannerId): array
    {
        $aChannels = [];

        // Get all of the agency channels that could be used for this banner
        //  select the agency ID that owns this banner (it may be the admin ID, 0)
        $doChannel = OA_Dal::factoryDO('channel');
        $doAgency = OA_Dal::factoryDO('agency');
        $doClients = OA_Dal::factoryDO('clients');
        $doCampaigns = OA_Dal::factoryDO('campaigns');
        $doBanners = OA_Dal::factoryDO('banners');
        $doBanners->bannerid = $bannerId;
        $doCampaigns->joinAdd($doBanners);
        $doClients->joinAdd($doCampaigns);
        $doAgency->joinAdd($doClients);
        $doChannel->joinAdd($doAgency);
        $doChannel->affiliateid = 0;
        $doChannel->selectAdd("{$doChannel->tableName()}.name as channelname");
        $doChannel->find();
        while ($doChannel->fetch()) {
            $aChannel = $doChannel->toArray();
            $channelId = $aChannel['channelid'];
            $aChannels[$channelId] = $aChannel;
        }

        // Get all of the publisher channels that could be used for this banner
        //  only publishers (affiliates) which are linked to the banner
        $doChannel = OA_Dal::factoryDO('channel');
        $doAffiliates = OA_Dal::factoryDO('affiliates');
        $doZones = OA_Dal::factoryDO('zones');
        $doAdZoneAssoc = OA_Dal::factoryDO('ad_zone_assoc');
        $doAdZoneAssoc->ad_id = $bannerId;
        $doZones->joinAdd($doAdZoneAssoc);
        $doAffiliates->joinAdd($doZones);
        $doChannel->joinAdd($doAffiliates);
        $doChannel->selectAdd("{$doChannel->tableName()}.name as channelname");
        $doChannel->find();
        while ($doChannel->fetch()) {
            $aChannel = $doChannel->toArray();
            $channelId = $aChannel['channelid'];
            $aChannels[$channelId] = $aChannel;
        }

        return $aChannels;
    }

    /**
     * Method to check input data: only the channels available for the
     * banner can be used
     *
     * @param array $data
     * @return bool|string true or error message
     */
    public function checkInputData($data)
    {
        $result = parent::checkInputData($data);
        if ($result !== true) {
            return $result;
        }

        $aChannelIds = is_array($data['data'] ?? null) ? $data['data'] : MAX_limitationsGetAFromS($data['data'] ?? '');
        $aChannels = $this->getAvailableChannels((int) ($data['bannerid'] ?? $GLOBALS['bannerid'] ?? 0));

        foreach ($aChannelIds as $channelId) {
            if (!isset($aChannels[$channelId])) {
                return $this->translate('Site - Delivery Rule Set') . ': invalid channel';
            }
        }

        return true;
    }

    /**
     * Returns the compiledlimitation string for this limitation
     *
     * @return string
     */
    public function compile()
    {
        switch ($this->comparison) {
            case '==':
                $join = ' && ';
                break;
            case '=~':
                $join = ' || ';
                break;
            case '!~':
                $join = ' || ';
                break;
            default:
                // Unknown operator, never deliver
                return 'false';
        }
        $aChannelIds = MAX_limitationsGetAFromS($this->data);
        if (empty($aChannelIds)) {
            return 'true';
        }

        $compile = [];
        foreach ($aChannelIds as $channelId) {
            $compile[] = $this->compileData($channelId);
        }

        $result = '(' . implode($join, $compile) . ')';
        if ('!~' == $this->comparison) {
            return '!' . $result;
        }
        return $result;
    }
}

function _sortByChannelName($a, $b)
{
    $a['channelname'] = strtolower($a['channelname']);
    $b['channelname'] = strtolower($b['channelname']);

    if ($a['channelname'] == $b['channelname']) {
        return 0;
    }
    return strcmp($a['channelname'], $b['channelname']);
}
