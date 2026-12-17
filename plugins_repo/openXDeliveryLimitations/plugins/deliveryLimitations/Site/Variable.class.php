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
 * @package    OpenXPlugin
 * @subpackage DeliveryLimitations
 */

require_once LIB_PATH . '/Extension/deliveryLimitations/DeliveryLimitationsCommaSeparatedData.php';
require_once MAX_PATH . '/lib/max/Plugin/Translation.php';
require_once MAX_PATH . '/lib/max/Delivery/limitations.delivery.php';

/**
 * "Variable" delivery limitation plugin.
 *
 */
class Plugins_DeliveryLimitations_Site_Variable extends Plugins_DeliveryLimitations_CommaSeparatedData
{
    public function __construct()
    {
        $this->delimiter = '|';
        $this->aOperations = MAX_limitationsGetAOperationsForString($this) + MAX_limitationsGetAOperationsForNumeric($this);
        $this->nameEnglish = 'Site - Variable';
    }

    /**
    * Method to check input data
    *
    * @param array $data Most important to check is $data['data'] field
    * @return bool|string true or error message
    */
    public function checkInputData($data)
    {
        $result = parent::checkInputData($data);
        if ($result === true) { //if parent check was OK
            if (is_array($data['data'])) {
                if (str_contains($data['data'][0], '|')) {
                    return MAX_Plugin_Translation::translate('Site:Variable: Name contains unallowed character(s)', $this->extension, $this->group);
                }
            }
        }
        return true;
    }

    public function getTemplate(): ?string
    {
        return 'acl/data-fields.html.twig';
    }

    public function getTemplateVars(): array
    {
        return ['fields' => [
            ['label' => $this->translate('Name')],
            ['label' => $this->translate('Value')],
        ]];
    }

    /**
     * A private method to "expand" a delivery limitation from the string format that
     * is saved in the database (ie. in the acls or acls_channel table) into its
     * "expanded" form.
     *
     * Expands the string format into an array of browser codes.
     *
     * @access private
     * @param string $data An optional, flat form delivery limitation data string.
     * @return mixed The delivery limitation data in expanded format.
     */
    public function _expandData($data = null)
    {
        $result = [
            substr($data, 0, strpos($data, '|')),
            substr($data, strpos($data, '|') + 1),
        ];
        return $result;
    }

    /**
     * Because this plugin takes user-entered data it needs to be correctly escaped when compiling it
     *
     * @return string   The compiled data string ready for use in the compiledlimitation field
     */
    public function compile()
    {
        return $this->compileData($this->_preCompile($this->data));
    }

    /**
     * Override precompile not to lowercase the variable name.
     *
     * @param string $sData
     * @return string
     */
    public function _preCompile($sData)
    {
        $aData = $this->_expandData($sData);
        $aData[0] = trim($aData[0]);
        $aData[1] = MAX_limitationsGetPreprocessedString($aData[1]);
        return $this->_flattenData($aData);
    }
}
