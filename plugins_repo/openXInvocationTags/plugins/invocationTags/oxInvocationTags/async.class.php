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
 * @subpackage InvocationTags
 *
 */

require_once LIB_PATH . '/Extension/invocationTags/InvocationTags.php';
require_once MAX_PATH . '/lib/max/Plugin/Translation.php';

/**
 *
 * Invocation tag plugin.
 *
 */
class Plugins_InvocationTags_OxInvocationTags_async extends Plugins_InvocationTags implements \RV\Extension\InvocationTags\WebsiteInvocationInterface
{
    /**
     * Set default values for options used by this plugin
     *
     * @var array Array of $key => $defaultValue
     */
    private $defaultOptionValues = [
        'block' => 0,
        'blockcampaign' => 0,
        'target' => '',
        'source' => '',
    ];

    /**
     * Return name of plugin
     *
     * @return string
     */
    public function getName()
    {
        return $this->translate("Asynchronous JS Tag");
    }

    /**
     * Return the English name of the plugin. Used when
     * generating translation keys based on the plugin
     * name.
     *
     * @return string An English string describing the class.
     */
    public function getNameEN()
    {
        return 'Asynchronous JS Tag';
    }

    /**
     * Check if plugin is allowed
     *
     * @return boolean  True - allowed, false - not allowed
     */
    public function isAllowed($extra = null)
    {
        $isAllowed = parent::isAllowed($extra);
        return $isAllowed;
    }

    public function getOrder()
    {
        parent::getOrder();
        return 0;
    }

    /**
     * Return list of options
     *
     * @return array    Group of options
     */
    public function getOptionsList()
    {
        if (is_array($this->defaultOptions)) {
            unset($this->defaultOptions['cacheBuster']);
            unset($this->defaultOptions['comments']);
            unset($this->defaultOptions['https']);
        }
        $options = [
            'block' => MAX_PLUGINS_INVOCATION_TAGS_STANDARD,
            'blockcampaign' => MAX_PLUGINS_INVOCATION_TAGS_STANDARD,
            'target' => MAX_PLUGINS_INVOCATION_TAGS_STANDARD,
            'source' => MAX_PLUGINS_INVOCATION_TAGS_STANDARD,
        ];

        return $options;
    }

    /**
     * Return invocation code for this plugin (codetype)
     *
     * @return string
     */
    public function generateInvocationCode()
    {
        $aComments = [
            'Comment' => "",
        ];
        parent::prepareCommonInvocationData($aComments);

        $conf = $GLOBALS['_MAX']['CONF'];
        $mi = &$this->maxInvocation;

        $buffer = $mi->buffer;

        if (isset($mi->block) && $mi->block == '1') {
            $mi->parameters['block'] = "block=1";
        }
        if (isset($mi->blockcampaign) && $mi->blockcampaign == '1') {
            $mi->parameters['blockcampaign'] = "blockcampaign=1";
        }

        // The cachebuster for async tags isn't needed
        unset($mi->parameters['cb']);

        // Add ID
        $mi->parameters['id'] = 'id=' . md5("{$conf['webpath']['delivery']}*{$conf['webpath']['deliverySSL']}");

        // Remap as tag attributes with data-revive prefix
        $mi->parameters = array_map(fn($v) => preg_replace('#^(.*)=(.*)$#', 'data-' . $conf['var']['product'] . '-$1="$2"', $v), $mi->parameters);

        $buffer .= '<ins ' . implode(' ', $mi->parameters) . '></ins>' . PHP_EOL;
        if ($conf['webpath']['delivery'] === $conf['webpath']['deliverySSL']) {
            // Yes, we can use the short version!
            $buffer .= '<script async src="' . MAX_commonConstructPartialDeliveryUrl($conf['file']['asyncjs']) . '"></script>';
        } else {
            // Bummer, we need the longer variant
            $url = [
                MAX_commonConstructDeliveryUrl($conf['file']['asyncjs']),
                MAX_commonConstructSecureDeliveryUrl($conf['file']['asyncjs']),
            ];
            $buffer .= <<<EOF
<script>
(function () {
  var d = document, s = d.createElement('script'), p = d.location.protocol,
      i = d.getElementsByTagName('ins'), j = i[i.length-1];
  try {
    s.src = p === 'http:' ? '{$url[0]}' :
      '{$url[1]}';
    s.async = true; j.appendChild(s);
  } catch (e) {}
})();
</script>
EOF;
        }

        return $buffer;
    }

    public function setInvocation($invocation)
    {
        $this->maxInvocation = $invocation;
        $this->maxInvocation->canDetectCharset = true;
    }

    public function generateWebsiteInvocationCode(): string
    {
        $conf = $GLOBALS['_MAX']['CONF'];
        $pref = $GLOBALS['_MAX']['CONF'];

        $mi = &$this->maxInvocation;

        // Get the affiliate information
        $doAffiliates = OA_Dal::factoryDO('affiliates');
        if ($doAffiliates->get($mi->affiliateid)) {
            $affiliate = $doAffiliates->toArray();
        }
        $doZones = OA_Dal::factoryDO('zones');
        $doZones->affiliateid = $mi->affiliateid;
        $doZones->find();
        while ($doZones->fetch() && $row = $doZones->toArray()) {
            // Email/Newsletter and DHTML and Video zones are not included in SPC
            if (!in_array($row['delivery'], [MAX_ZoneEmail, phpAds_ZoneInterstitial, OX_ZoneVideoInstream, OX_ZoneVideoOverlay])) {
                $aZones[] = $row;
            }
        }

        if (empty($aZones)) {
            return 'No Zones Available!';
        }


        $settings = [];
        foreach (array_keys($this->defaultOptionValues) as $feature) {
            $settings[] = match ($feature) {
                'block' => [
                    'label' => $GLOBALS['strInvocationDontShowAgain'],
                    'value' => (int) $mi->$feature ? $GLOBALS['strYes'] : $GLOBALS['strNo'],
                ],
                'blockcampaign' => [
                    'label' => $GLOBALS['strInvocationDontShowAgainCampaign'],
                    'value' => (int) $mi->$feature ? $GLOBALS['strYes'] : $GLOBALS['strNo'],
                ],
                'target' => [
                    'label' => $GLOBALS['strInvocationTarget'],
                    'value' => match ($mi->$feature) {
                        '_blank' => $this->translate('New window'),
                        '_top' => $this->translate('Same window'),
                        default => $GLOBALS['strDefault'],
                    },
                ],
                'source' => [
                    'label' => $GLOBALS['strInvocationSource'],
                    'value' => '' != $mi->$feature ? stripslashes($mi->$feature) : '-',
                ],
                default => [
                    'label' => $feature,
                    'value' => stripslashes((string) $mi->$feature),
                ],
            };
        }

        $zones = [];
        foreach ($aZones as $zone) {
            $size = null;
            if (phpAds_ZoneBanner == $zone['delivery']) {
                // Sizes left open (-1) are drawn as 150 pixels
                $size = [
                    'width' => $zone['width'] > -1 ? (int) $zone['width'] : 150,
                    'height' => $zone['height'] > -1 ? (int) $zone['height'] : 150,
                    'label' => ($zone['width'] > -1 ? $zone['width'] : '*') . ' × ' . ($zone['height'] > -1 ? $zone['height'] : '*'),
                    'varies' => -1 == $zone['width'] || -1 == $zone['height'],
                ];
            }

            $zones[] = [
                'id' => $zone['zoneid'],
                'name' => $zone['zonename'],
                'code' => $this->getZoneCode($zone, $affiliate),
                'size' => $size,
            ];
        }

        $title = $this->translate('Tags');
        $websiteName = "[id{$affiliate['affiliateid']}] {$affiliate['name']}";

        return (new \RV\Admin\Template('@oxInvocationTags/website-code.html.twig'))
            ->assign([
                'page_title' => "{$title}: {$websiteName}",
                'branding' => \RV\Admin\UI\Layout::getBranding($conf['ui']),
                'website' => ['id' => $affiliate['affiliateid'], 'name' => $affiliate['name']],
                'settings' => $settings,
                'zones' => $zones,
                'str' => [
                    'tags' => $title,
                    'intro' => $this->translate('This page contains all the information you need to show banners on your website. Please follow the instructions carefully and ensure that you copy the scripts exactly as shown below.'),
                    'settings' => $this->translate('The following settings were used to generate this page'),
                    'copy' => $this->translate('Copy the following script and place it in the site where you want the ad to display:'),
                    'example' => $this->translate('Example:'),
                    'example_varies' => $this->translate('Example (actual size may vary):'),
                    'done' => $this->translate('Done: banners should now appear on your website.'),
                    'close' => $this->translate('Close this window'),
                ],
            ])
            ->render();
    }

    public function isWebsiteDefault(): bool
    {
        return true;
    }

    private function getZoneCode($zone, $affiliate, $zoneAlias = null): string
    {
        $mi = &$this->maxInvocation;
        $conf = $GLOBALS['_MAX']['CONF'];

        $zone['n'] = $affiliate['mnemonic'] . substr(md5(uniqid('', 1)), 0, 7);

        $mi->zoneid = $zone['zoneid'];

        return $this->generateInvocationCode();
    }
}
