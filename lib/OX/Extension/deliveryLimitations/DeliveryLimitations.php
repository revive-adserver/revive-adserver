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

require_once MAX_PATH . '/lib/max/Plugin/Common.php';
require_once MAX_PATH . '/lib/max/Plugin/Translation.php';
require_once MAX_PATH . '/lib/max/Delivery/limitations.delivery.php';
require_once MAX_PATH . '/lib/OA/Maintenance/Priority/DeliveryLimitation/Empty.php';
require_once LIB_PATH . '/Plugin/Component.php';

/**
 * Plugins_DeliveryLimitations is an abstract class for every Delivery limitation plugin.  Note that
 * subclasses of this plugin need to build an 'evaluation' function, which is named of the form:
 * 'MAX_check{Type}_{Plugin}.
 *
 * {Type} is the group which the plugin belongs to (e.g. Time, Geo, etc.), and is also the subfolder
 * under 'deliveryLimitations' where the plugin lives.
 *
 * {Plugin} is the actual name of the plugin.  The plugin file name is also called {Plugin}.plugin.php.
 *
 * @package    OpenXPlugin
 * @subpackage DeliveryLimitations
 */
abstract class Plugins_DeliveryLimitations extends OX_Component
{
    public $ad_id;
    public $logical;
    public $type;
    public $comparison;
    public $data = '';
    public $executionorder;
    public $count;
    public $res;
    public $nameEnglish = '';
    public $defaultComparison = '==';

    /**
     * An array list of operations available for this type of plugin.
     *
     * @var array
     */
    public $aOperations;

    /**
     * @var string
     */
    public $displayName;

    public function __construct()
    {
        $this->aOperations = MAX_limitationsGetAOperationsForString($this);
    }

    /**
     * This is a placeholder for the old PHP4 constructor.
     *
     * DO NOT DELETE OTHERWISE THE PLUGIN UPGRADE WILL FAIL!
     */
    final public function Plugins_DeliveryLimitations() {}

    /**
     * Initialise this plugin
     */
    public function init($data)
    {
        if (!is_null($data)) {
            foreach ($data as $name => $value) {
                if (in_array($name, ['logical', 'type', 'comparison', 'data', 'executionorder'])) {
                    $this->$name = $value;
                }
            }
        }
        $this->displayName = $this->getName();
        $this->res = $this->_getRes();
    }

    public function _getRes()
    {
        $file = MAX_PATH . $GLOBALS['_MAX']['CONF']['pluginPaths']['plugins'] . "/deliveryLimitations/{$this->group}/{$this->component}.res.inc.php";

        if (!is_readable($file)) {
            return [];
        }

        // Init var
        $res = [];

        // Use include here, not require_once, so that the $res array will be created every time,
        // even if the plugin is initialised more than once
        include $file;

        return $res;
    }

    /**
     * Returns the localized name of the plugin. The method is based
     * on the data stored in nameEnglish member variable.
     *
     * @return string Localized name of the plugin.
     */
    public function getName()
    {
        return MAX_Plugin_Translation::translate(
            $this->nameEnglish,
            $this->extension,
            $this->group,
        );
    }

    /**
     * Evaluates whether the person or agency can use this plugin (e.g. if they have the right permissions)
     *
     * @return boolean
     */
    public function isAllowed($page = false)
    {
        return true;
    }

    /**
     * Method to check input data
     *
     * @param array $data Most important to check is $data['data'] field
     * @return bool|string true or error message
     */
    public function checkInputData($data)
    {
        //        if (!($data['data'] && !is_array($data['data']) && trim($data['data'] != ''))) {
        //            return MAX_Plugin_Translation::translate($this->group.' - '.$this->getName().': Please provide a non-empty limitation parameters', $this->extension, $this->group);
        //        }
        return true;
    }

    public function checkComparison($acl)
    {
        if (!empty($acl['comparison']) && !isset($this->aOperations[$acl['comparison']])) {
            return "Unknown operator";
        }
        return true;
    }

    public function checkLogical($acl): bool|string
    {
        if (in_array($acl['logical'], ['and', 'or'])) {
            return true;
        }

        return 'Unknown logical operator';
    }

    /**
     * The Twig template showing the rule data on the delivery rules pages in
     * the Twig layout, in place of displayData():
     *
     * - one of the shared templates (lib/templates/twig/acl): acl/data-text.html.twig,
     *   acl/data-checklist.html.twig, acl/data-chips.html.twig,
     *   acl/data-fields.html.twig, acl/data-country.html.twig,
     *   acl/data-list.html.twig or acl/data-date.html.twig, each documenting
     *   the getTemplateVars() it reads;
     * - or, for something very specific, the plugin's own
     *   "@{Group}/deliveryLimitations/{Component}.html.twig" (installed in
     *   {ADMINPATH}/templates/deliveryLimitations/), which is also picked up
     *   when this returns null.
     *
     * With null and no such template, a plugin keeping the default
     * displayData() gets acl/data-text.html.twig; any other has the HTML of its
     * displayData() shown as it is. See RV\Admin\UI\Acl\AclPresenter.
     */
    public function getTemplate(): ?string
    {
        return null;
    }

    /**
     * The "vars" of the template of getTemplate()
     *
     * @return array<string, mixed>
     */
    public function getTemplateVars(): array
    {
        return [];
    }

    /**
     * Echos the HTML of the data on the delivery rules pages, for plugins
     * without a Twig template (see getTemplate()): kept as it is, while
     * keeping this default (a text input) picks acl/data-text.html.twig.
     *
     * @return void
     */
    public function displayData()
    {
        global $tabindex;
        echo "<input type='text' size='40' name='acl[{$this->executionorder}][data]' value=\"" . htmlspecialchars($this->data ?? "") . "\" tabindex='" . ($tabindex++) . "'>";
    }

    /**
     * A private method to "flatten" a delivery limitation into the string format that is
     * saved to the database (either in the acls, acls_channel or banners table, when part
     * of a compiled limitation string).
     *
     * By default, simply returns the data exactly as is, as the default plugin data format
     * is a string itself.
     *
     * Should be overridden in any delivery limitation plugin where data is input from or
     * displayed in the UI in anything other than string format, or where the string data
     * needs to be interpreted in any way to be usable in the delivery limitation.
     *
     * @access private
     * @param mixed $data An optional, expanded form delivery limitation.
     * @return string The delivery limitation in flattened format.
     */
    public function _flattenData($data = null)
    {
        if (is_null($data)) {
            return $this->data;
        }
        return $data;
    }

    /**
     * A private method to "expand" a delivery limitation from the string format that
     * is saved in the database (ie. in the acls or acls_channel table) into its
     * "expanded" form.
     *
     * By default, simply returns the data exactly as is, as the default plugin data format
     * is a string itself.
     *
     * Should be overridden in any delivery limitation plugin where data is input from or
     * displayed in the UI in anything other than string format, or where the string data
     * needs to be interpreted in any way to be useable in the delivery limitation.
     *
     * @access private
     * @param string $data An optional, flat form delivery limitation data string.
     * @return mixed The delivery limitation data in expanded format.
     */
    public function _expandData($data = null)
    {
        if (is_null($data)) {
            return $this->data;
        }
        return $data;
    }

    /**
     * A private method to pre-compile limitaions.
     *
     * Will generally be overridden by delivery limitations with special requirements (eg. converting
     * the data stored in the database for the limitation from "as entered" data into lowercase, etc.).
     *
     * @access private
     * @param string $sData An internal representation of the limitation data
     *                     for this plugin as a string.
     * @return string The delivery limitation in pre-compiled form, with any changes to the format
     *                of the data stored in the database having been made, ready to be used for
     *                either compiling the limitation into final form, or converting the limitation
     *                into SQL form.
     */
    public function _preCompile($sData)
    {
        return MAX_limitationsGetPreprocessedString($sData);
    }

    /**
     * Returns the compiledlimitation string for this limitation.  The compiledlimitation variable is
     * then used for functions which need to evaluate whether the banner can be shown without the need
     * to loop through every single limitation.
     *
     * @return string The delivery limitation in compiled form.
     */
    public function compile()
    {
        return $this->compileData($this->data);
    }

    /**
     * The same as compile(), but works on arbitrary data.
     *
     * @param string $data
     */
    public function compileData($data)
    {
        return 'MAX_check' . ucfirst($this->group) . '_' . $this->component . "(" . var_export($data, true) . ", " . var_export($this->comparison, true) . ")";
    }

    /**
     * Returns a data in its basic form, so it can be saved to the database.
     *
     * @return string The data.
     */
    public function getData()
    {
        return $this->data;
    }

    /**
     * A method to return an instance to be used by the MPE
     *
     * @param unknown_type $aDeliveryLimitation
     */
    public function getMpeClassInstance($aDeliveryLimitation)
    {
        return new OA_Maintenance_Priority_DeliveryLimitation_Empty($aDeliveryLimitation);
    }
}
