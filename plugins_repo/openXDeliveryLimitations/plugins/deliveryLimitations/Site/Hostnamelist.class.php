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

use RV\Parser\DomainParser;

require_once LIB_PATH . '/Extension/deliveryLimitations/DeliveryLimitations.php';
require_once RV_PATH . '/lib/max/Plugin/Translation.php';

/**
 * A Site delivery rule plugin, for filtering delivery of ads on the basis of a
 * whitelist/blacklist of the hostname of the website the ad is on.
 *
 * Valid comparison operators:
 * =x, !x
 *
 * @package    OpenXPlugin
 * @subpackage DeliveryLimitations
 */
class Plugins_DeliveryLimitations_Site_Hostnamelist extends Plugins_DeliveryLimitations
{
    public $defaultComparison = '=~';

    /**
     * Override the parent contstructor to:
     *  - Set the comparison operators (which are bespoke to this plugin); and
     *  - Set the name of the delivery rule for use in the UI.
     */
    public function __construct()
    {
        $this->aOperations = [
            '=~' => MAX_Plugin_Translation::translate('Whitelist - Only deliver on these hostnames', $this->extension, $this->group),
            '!~' => MAX_Plugin_Translation::translate('Blacklist - Do not deliver on these hostnames', $this->extension, $this->group),
        ];
        $this->nameEnglish = 'Site - Hostname List';
    }

    public function getTemplate(): ?string
    {
        return 'acl/data-list.html.twig';
    }

    public function getTemplateVars(): array
    {
        return [
            'remove_label' => $this->translate('Enter hostnames below to remove matching entries from the list'),
            'remove_button' => $this->translate('Remove Hostnames'),
            'removed' => 'Removed',
            'not_removed' => 'Not Removed',
        ];
    }

    /**
     * Override the parent _preCompile() method for how the data as displayed
     * in the UI should be transformed for use in compiled delivery rule
     * evaluation. Specifically:
     *
     * - Convert hostnames into puny-code format;
     * - Create a lookup array, where existence of hostnames can be determined
     *   by the hostname as a key; and
     * - Flattens the lookup array into a string.
     *
     * @param string $sData The input data string.
     * @return string The transformed string.
     */
    public function _preCompile($sData)
    {
        $aData = explode("\n", $this->_sanitiseData($sData));
        $aData = array_map(idn_to_ascii(...), $aData);

        $aCompiledData = [];
        foreach ($aData as $hostname) {
            $aCompiledData[$hostname] = true;
        }

        return serialize($aCompiledData);
    }

    /**
     * Override the parent compile() method, because the parent doesn't
     * correctly call the _preCompile() method.
     *
     * @return string The delivery limitation in compiled form.
     */
    public function compile()
    {
        return $this->compileData($this->_preCompile($this->data));
    }

    /**
     * Override the parent getData() method, to call the _sanitiseData() method
     * on the provided data before returning it.
     *
     * @return string A "\n" separated string of sanitised hostnames.
     */
    public function getData()
    {
        return $this->_sanitiseData($this->data);
    }

    /**
     * A local private method to sanitise the registerable domain data.
     *
     *  What it does:
     *  - Parses the list of URLs / hostnames;
     *  - Filters out invalid hostnames;
     *  - Deduplicates and sorts the list.
     *
     * @param string $data A "\n" separated string of input hostnames
     *                      and/or URLs.
     * @return string A "\n" separated string of hostnames.
     */
    public function _sanitiseData($data)
    {
        /** @var DomainParser $oParser */
        $oParser = RV_getContainer()->get('domain.parser');

        $aData = [];
        foreach (explode("\n", $data) as $domain) {
            $aData[] = $oParser->getHostname('http://' . trim($domain));
        }

        $aData = array_unique(array_filter($aData));

        return implode("\n", $aData);
    }
}
