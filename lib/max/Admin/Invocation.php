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

use RV\ZoneType\ZoneTypes;

require_once RV_PATH . '/lib/RV.php';

require_once MAX_PATH . '/lib/OA.php';
require_once MAX_PATH . '/lib/max/Admin_DA.php';
if (!isset($GLOBALS['_MAX']['FILES']['/lib/max/Delivery/common.php'])) {
    require_once MAX_PATH . '/lib/max/Delivery/common.php';
}
require_once MAX_PATH . '/lib/max/language/Loader.php';
require_once MAX_PATH . '/lib/max/other/lib-io.inc.php';
require_once LIB_PATH . '/Plugin/Component.php';
require_once MAX_PATH . '/www/admin/lib-zones.inc.php';

// Load the required language files
Language_Loader::load('invocation');

/**
 * MAX_Admin_Invocation class is a common class for placingInvocationForm(s)
 * and generating invocation codes
 *
 * @property int $affiliateid
 * @property string $codetype
 * @property string $dest
 * @property string $size
 * @property string $text
 * @property int $tabindex
 * @property bool $zone_invocation
 */
#[AllowDynamicProperties]
class MAX_Admin_Invocation
{
    public $defaultOptionValues = [
        'cacheBuster' => 1,
    ];

    public function getAllowedVariables()
    {
        $aVariables = [
            // IDs
            'affiliateid', 'bannerid', 'clientid', 'campaignid', 'zoneid',
            // Special vars
            'codetype', 'submitbutton',
            // Others
            'bannerUrl',
            'block',
            'blockcampaign',
            'cachebuster',
            'charset',
            'comments',
            'delay',
            'delay_type',
            'domains_table',
            'extra',
            'frame_width',
            'frame_height',
            'height',
            'hostlanguage',
            'https',
            'ilayer',
            'layerstyle',
            'left',
            'location',
            'menubar',
            'noscript',
            'parameters',
            'popunder',
            'raw',
            'refresh',
            'resizable',
            'resize',
            'scrollbars',
            'source',
            'ssl',
            'status',
            'target',
            'template',
            'timeout',
            'toolbars',
            'top',
            'transparent',
            'uniqueid',
            'website',
            'what',
            'width',
            'withtext',
        ];

        return $aVariables;
    }

    /**
     * A method to assign invocation variables to the current object
     *
     * @param array $aParams The invocation parameters. If null, variables will be fetched from $GLOBALS
     */
    public function assignVariables($aParams = null)
    {
        // Get all variables
        $globalVariables = $this->getAllowedVariables();

        // Check if we need to fetch variables from the global scope
        if (!isset($aParams)) {
            // Register globals
            call_user_func_array(phpAds_registerGlobal(...), $globalVariables);

            foreach ($globalVariables as $makeMeGlobal) {
                global ${$makeMeGlobal};
                // If values are unset, populate them from the Plugin/Parent object if present
                if (isset(${$makeMeGlobal})) {
                    if (isset($this->defaultOptionValues[$makeMeGlobal])) {
                        ${$makeMeGlobal} = $this->defaultOptionValues[$makeMeGlobal];
                    }
                }
                // also make this variable a class attribute
                // so plugins could have access to these values (and modify them)
                $this->$makeMeGlobal = &${$makeMeGlobal};
            }
        } else {
            // Variables passed in as a parameter
            foreach ($globalVariables as $makeMeGlobal) {
                if (isset($aParams[$makeMeGlobal])) {
                    $this->$makeMeGlobal = $aParams[$makeMeGlobal];
                }
            }
        }
    }

    /**
     * Generate bannercode (invocation code for banner)
     *
     * @param object $invocationTag    If null the invocation tag is factory by OX_Component class,
     *                                 else this object is used
     * @param array  $aParams          Input parameters, if null globals will be fetched
     *
     * @return string    Generated invocation code
     */
    public function generateInvocationCode(&$invocationTag, $aParams = null)
    {
        $conf = $GLOBALS['_MAX']['CONF'];

        // register all the variables
        $this->assignVariables($aParams);

        $invocationTag ??= OX_Component::factoryByComponentIdentifier($this->codetype);
        if ($invocationTag === false) {
            OA::debug('Error while factory invocationTag plugin ' . $this->codetype);
            exit();
        }

        // pass global variables as object attributes
        $invocationTag->setInvocation($this);

        // generate invocation code
        return $invocationTag->generateInvocationCode();
    }

    /**
     * Generate bannercode (invocation code for banner)
     *
     * @param object $invocationTag    If null the invocation tag is factory by OX_Component class,
     *                                 else this object is used
     * @param array  $aParams          Input parameters, if null globals will be fetched
     *
     * @return string    Generated invocation code
     */
    public function generateWebsiteInvocationCode(&$invocationTag, $aParams = null)
    {
        $conf = $GLOBALS['_MAX']['CONF'];

        // register all the variables
        $this->assignVariables($aParams);

        $invocationTag ??= OX_Component::factoryByComponentIdentifier($this->codetype);

        if ($invocationTag === false) {
            OA::debug('Error while factory invocationTag plugin ' . $this->codetype);
            exit();
        }

        if (!$invocationTag instanceof \RV\Extension\InvocationTags\WebsiteInvocationInterface) {
            OA::debug("{$this->codetype} is not a WebsiteInvocationInterface");
            exit();
        }

        // pass global variables as object attributes
        $invocationTag->setInvocation($this);

        // generate invocation code
        return $invocationTag->generateWebsiteInvocationCode();
    }

    /**
     * Generate tracker code
     *
     * @return string  Generated tracker code
     */
    public function generateTrackerCode($trackerId)
    {
        $conf = $GLOBALS['_MAX']['CONF'];
        global $trackerid;

        $variablesComment = '';
        $variablesQuerystring = '';

        $variables = Admin_DA::getVariables(['trackerid' => $trackerId], true);

        $name = PRODUCT_NAME;
        if (!empty($GLOBALS['_MAX']['CONF']['ui']['applicationName'])) {
            $name = $GLOBALS['_MAX']['CONF']['ui']['applicationName'];
        }
        $buffer = "
<!--/*
  *
  *  " . $name . " Image Beacon Tracker Code
  *  - Generated with " . PRODUCT_NAME . " v" . VERSION . "
  *
  *  If this tag is being served on a secure (SSL) page, you must replace
  *  'http://{$conf['webpath']['delivery']}/...'
  * with
  *  'https://{$conf['webpath']['deliverySSL']}/...'
  *
  *  To help prevent caching of this tracker beacon, if possible,
  *  Replace %%RANDOM_NUMBER%% with a randomly generated number (or timestamp)
  *";
        if (!empty($variables)) {
            $buffer .= "
  *  In order for the adserver to track variables for this conversion,
  *  they must be provided by the client.
  *
  *  Additional variables may be added, however they must be added
  *  in the adserver as well before they will be logged.
  *
  *  The '%%VARIABLE_VALUE%%' should be replaced with the
  *  actual values for this sale.
  *";
            $variablesQuerystring = '';
            foreach ($variables as $variable) {
                $variablesQuerystring .= "&amp;{$variable['name']}=%%" . strtoupper($variable['name']) . "_VALUE%%";
            }
        }
        $buffer .= "
  *
  *  Place this code at the top of your thank-you page, just after the <body> tag.
  *
  */-->

" . $this->_generateTrackerImageBeacon($trackerId);
        $buffer .= "\n";
        return $buffer;
    }

    /**
     * The invocation form, with the code generated for the options chosen,
     * for invocation/_form.html.twig (see presentInvocationForm()).
     *
     * @param array|string $extra The zone (zone-invocation.php), or '' for
     *                            direct selection (admin-generate.php)
     * @param bool $zone_invocation
     * @param array|null $aParams Input parameters, if null globals will be fetched
     *
     * @return string  Generated invocation form
     */
    public function placeInvocationForm($extra = '', $zone_invocation = false, $aParams = null)
    {
        return (new \RV\Admin\Template('invocation/_form.html.twig'))
            ->assign('invocation', $this->presentInvocationForm($extra, $zone_invocation, $aParams))
            ->render();
    }

    /**
     * The invocation form's data: the tag types to choose from, the code
     * generated and the options of the chosen type (see
     * Plugins_InvocationTags::presentOptions()).
     *
     * @param array|string $extra The zone (zone-invocation.php), or '' for
     *                            direct selection (admin-generate.php)
     * @param bool $zone_invocation
     * @param array|null $aParams Input parameters, if null globals will be fetched
     *
     * @return array<string, mixed>
     */
    public function presentInvocationForm($extra = '', $zone_invocation = false, $aParams = null): array
    {
        $this->tabindex = 1;
        $this->zone_invocation = $zone_invocation;

        // register all the variables
        $this->assignVariables($aParams);
        if (is_array($extra)) {
            $this->assignVariables($extra);
        }

        $aForm = [
            'codetypes' => [],
            'codetype' => '',
            'header_html' => '',
            'show_options' => false,
            'generated' => false,
            'code' => null,
            'code_html' => null,
            'options' => [],
            'hidden' => is_array($extra) ? array_map(strval(...), $extra) : [],
        ];

        $invocationTags = OX_Component::getComponents('invocationTags');

        if (is_array($extra) && isset($extra['delivery'])) {
            $oZoneType = ZoneTypes::getForZone($extra);
            if ($oZoneType->isMissing()) {
                $aForm['header_html'] = '<p>' . htmlspecialchars($GLOBALS['strZoneTypeMissingInvocation']) . '</p>';

                return $aForm;
            }
            $invocationTags = array_filter($invocationTags, $oZoneType->acceptsInvocationTag(...), ARRAY_FILTER_USE_KEY);
            if ([] === $invocationTags) {
                $aForm['header_html'] = '<p>' . htmlspecialchars($GLOBALS['strZoneTypeNoInvocation']) . '</p>';

                return $aForm;
            }
        }

        // Pop-up, interstitial and email zones have a tag type of their own, the others a choice
        if (!is_array($extra) || !in_array($extra['delivery'] ?? null, [phpAds_ZoneInterstitial, phpAds_ZonePopup, MAX_ZoneEmail], false)) {
            $aOrderedComponents = [];
            foreach ($invocationTags as $pluginKey => $invocationTag) {
                if ($invocationTag->isAllowed($extra)) {
                    $aOrderedComponents[$invocationTag->getOrder()] = [
                        'pluginKey' => $pluginKey,
                        'name' => $invocationTag->getName(),
                    ];
                }
            }
            ksort($aOrderedComponents);

            foreach ($aOrderedComponents as $aComponent) {
                $aForm['codetypes'][] = ['value' => $aComponent['pluginKey'], 'label' => $aComponent['name']];
            }

            $allowed = array_column($aForm['codetypes'], 'value');
            if (!isset($this->codetype) || !in_array($this->codetype, $allowed, true)) {
                $this->codetype = $allowed[0] ?? '';
            }
        } else {
            foreach ($invocationTags as $invocationCode => $invocationTag) {
                if (isset($invocationTag->defaultZone) && $extra['delivery'] == $invocationTag->defaultZone) {
                    $this->codetype = $invocationCode;
                    break;
                }
            }
            $this->codetype ??= '';
        }

        $aForm['codetype'] = (string) $this->codetype;

        if ('' === $aForm['codetype']) {
            return $aForm;
        }

        $invocationTag = OX_Component::factoryByComponentIdentifier($this->codetype);
        if ($invocationTag === false) {
            OA::debug('Error while factory invocationTag plugin');
            exit();
        }
        $invocationTag->setInvocation($this);

        $aForm['header_html'] = (string) $invocationTag->getHeaderHtml($this, $extra);

        if (!$invocationTag->displayTextAreaAndOptions) {
            return $aForm;
        }

        $aForm['show_options'] = true;

        // Generate tag if the plugin agrees that it's ok to proceed
        if ($invocationTag->canGenerate()) {
            $aForm['generated'] = true;
            // Plugins can print their own output instead of the textarea
            if (empty($invocationTag->suppressTextarea)) {
                $aForm['code'] = (string) $this->generateInvocationCode($invocationTag);
            } else {
                $aForm['code_html'] = (string) $this->generateInvocationCode($invocationTag);
            }
        }

        $aForm['options'] = $invocationTag->presentOptions($this);

        return $aForm;
    }

    /**
     * Present options common to all invocation methods
     *
     * @return array HTML to display options
     */
    public function getDefaultOptionsList()
    {
        return [
            'spacer' => MAX_PLUGINS_INVOCATION_TAGS_STANDARD,
            'cacheBuster' => MAX_PLUGINS_INVOCATION_TAGS_STANDARD,
            'comments' => MAX_PLUGINS_INVOCATION_TAGS_STANDARD,
            'https' => MAX_PLUGINS_INVOCATION_TAGS_STANDARD,
        ];
    }

    public function generateJavascriptTrackerCode($trackerId, $append = false)
    {
        $conf = $GLOBALS['_MAX']['CONF'];

        $variablemethod = 'default';
        $trackers = Admin_DA::getTrackers(['tracker_id' => $trackerId], true);
        if (count($trackers)) {
            $variablemethod = $trackers[$trackerId]['variablemethod'];
        }

        $variables = Admin_DA::getVariables(['trackerid' => $trackerId], true);
        $variablesQuerystring = '';

        $name = PRODUCT_NAME;
        if (!empty($GLOBALS['_MAX']['CONF']['ui']['applicationName'])) {
            $name = $GLOBALS['_MAX']['CONF']['ui']['applicationName'];
        }
        $buffer = "<!--/*
  *
  *  " . $name . " JavaScript Tracker Code
  *  - Generated with " . PRODUCT_NAME . " v" . VERSION . "
  *
  *  To help prevent caching of the <noscript> beacon, if possible,
  *  Replace %%RANDOM_NUMBER%% with a randomly generated number (or timestamp)
  *
  */-->
";
        $varbuffer = '';
        if (!empty($variables)) {
            foreach ($variables as $id => $variable) {
                if (($variablemethod == 'default' || $variablemethod == 'js') && $variable['variablecode']) {
                    $varcode = stripslashes($variable['variablecode']);
                    $varbuffer .= "    {$varcode};\n";
                }
                $variablesQuerystring .= "&amp;{$variable['name']}=%%" . strtoupper($variable['name']) . "_VALUE%%";
            }
        }

        if (!empty($varbuffer)) {
            $varprefix = $conf['var']['prefix'];
            $buffer .= "
<!--/*
  *
  *  In order for the adserver to track variables for this conversion,
  *  they must be provided by the client.
  *
  *  Additional variables may be added, however they must be added
  *  in the adserver as well before they will be logged.
  *
  *  The '%%VARIABLE_VALUE%%' should be replaced with the
  *  actual values for this sale.
  *
  *  NOTE: In order to track variables from the <noscript> section,
  *  the above replacement must be performed within the img tag as well.
  *
  *  The following values have been pre-configured in the adserver
  *
  */-->

<script type='text/javascript'><!--//<![CDATA[
";
            $buffer .= $varbuffer;
            $buffer .= "//]]>--></script>
";
        }

        $buffer .= "
<!--/*
  *
  *  Place this code at the top of your thank-you page, just after the <body> tag,
  *  below any definitions of Javascript variables that need to be tracked.
  *
  */-->

<script type='text/javascript'><!--//<![CDATA[
    var {$varprefix}p = (location.protocol=='https:'?'https:" . MAX_commonConstructPartialDeliveryUrl($conf['file']['conversionjs'], true) . "':'http:" . MAX_commonConstructPartialDeliveryUrl($conf['file']['conversionjs']) . "');\n
    var {$varprefix}r=Math.floor(Math.random()*999999);
    document.write (\"<\" + \"script language='JavaScript' \");
    document.write (\"type='text/javascript' src='\"+{$varprefix}p);
    document.write (\"?trackerid={$trackerId}";

        if ($append == true) {
            $buffer .= "&amp;append=1";
        } else {
            $buffer .= "&amp;append=0";
        }

        $buffer .= "&amp;r=\"+{$varprefix}r+\"'><\" + \"\\/script>\");
//]]>--></script><noscript>" . $this->_generateTrackerImageBeacon($trackerId) . "</noscript>";
        $buffer .= "\n";
        return $buffer;
    }

    public function _generateTrackerImageBeacon($trackerId)
    {
        $conf = $GLOBALS['_MAX']['CONF'];

        $variables = Admin_DA::getVariables(['trackerid' => $trackerId], true);
        $beacon = "<div id='m3_tracker_{$trackerId}' style='position: absolute; left: 0px; top: 0px; visibility: hidden;'>";
        $beacon .= "<img src='" . MAX_commonConstructDeliveryUrl($conf['file']['conversion']) . "?trackerid={$trackerId}";
        foreach ($variables as $variable) {
            $beacon .= "&amp;{$variable['name']}=%%" . strtoupper($variable['name']) . "_VALUE%%";
        }
        $beacon .= "&amp;cb=%%RANDOM_NUMBER%%' width='0' height='0' alt='' /></div>";
        return $beacon;
    }
}
