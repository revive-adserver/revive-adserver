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
 * whitelist/blacklist of the domain name of the website the ad is on.
 *
 * Valid comparison operators:
 * =x, !x
 *
 * @package    OpenXPlugin
 * @subpackage DeliveryLimitations
 */
class Plugins_DeliveryLimitations_Site_Registerabledomainlist extends Plugins_DeliveryLimitations
{
    public $defaultComparison = '=x';

    /**
     * Override the parent contstructor to:
     *  - Set the comparison operators (which are bespoke to this plugin); and
     *  - Set the name of the delivery rule for use in the UI.
     */
    public function __construct()
    {
        $this->aOperations = [
            '=x' => MAX_Plugin_Translation::translate('Whitelist - Only deliver on these registerable domains', $this->extension, $this->group),
            '!x' => MAX_Plugin_Translation::translate('Blacklist - Do not deliver on these registerable domains', $this->extension, $this->group),
        ];
        $aConf = $GLOBALS['_MAX']['CONF'];
        $this->nameEnglish = 'Site - Registerable Domain List';
    }

    public function getTemplate(): ?string
    {
        return 'acl/data-list.html.twig';
    }

    public function getTemplateVars(): array
    {
        if (!extension_loaded('intl')) {
            return ['warning' => $this->translate('WARNING') . ': ' . $this->translate('The Registerable Domain List delivery rule cannot be used; it requires that the PHP <i>intl</i> extension be installed.')];
        }

        return [
            'remove_label' => $this->translate('Enter domains below to remove matching entries from the list'),
            'remove_button' => $this->translate('Remove Domains'),
            'removed' => 'Removed',
            'not_removed' => 'Not Removed',
        ];
    }

    /**
     * Override the parent _preCompile() method for how the data as displayed
     * in the UI should be transformed for use in compiled delivery rule
     * evaluation. Specifically:
     *
     * - Convert registerable domains into puny-code format;
     * - Append an end-string regex marker (\z) to the end of each registerable
     *   domain, to anchor the point of matching to the end of the hostname;
     * - Ensure that domain dots are treated as literal dots; and
     * - Replace newline separation in the string with alternate regex markers
     *   (|).
     *
     * @param string $sData The input data string.
     * @return string The transformed string.
     */
    public function _preCompile($sData)
    {
        $aData = explode("\n", $this->_sanitiseData($sData));
        $aData = array_map(idn_to_ascii(...), $aData);

        $aData = array_map(
            fn(string $domain) => preg_replace('/\./', '\\\.', $domain . '\z'),
            $aData,
        );

        return implode('|', $aData);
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
     * @return string A "\n" separated string of sanitised registerable domains.
     */
    public function getData()
    {
        return $this->_sanitiseData($this->data);
    }

    /**
     * A local private method to sanitise the registerable domain data.
     *
     *  For each URL input line:
     *  - Trims whitespace;
     *  - Converts to lowercase;
     *  - Parses the line as a URL, considering only the host (for performance),
     *    using the Public Suffic List Manager;
     *      - If the result of parsing is false, the URL was badly broken,
     *        so the line is ignored;
     *      - Otherwise, if a registerable domain was located in the URL, then
     *        the line is added to the output list;
     *  - Deduplicates the list of registerable domains; and
     *  - Sorts the registerable domains into ascending order.
     *
     * @param string $data A "\n" separated string of input registerable
     *                      domains and/or URLs.
     * @return string A "\n" separated string of registerable domains.
     */
    public function _sanitiseData($data)
    {
        /** @var DomainParser $oParser */
        $oParser = RV_getContainer()->get('domain.parser');

        $aData = [];
        foreach (explode("\n", $data) as $domain) {
            $aData[] = $oParser->getRegistrableDomain('http://' . trim($domain));
        }

        $aData = array_unique(array_filter($aData));

        return implode("\n", $aData);
    }
}
