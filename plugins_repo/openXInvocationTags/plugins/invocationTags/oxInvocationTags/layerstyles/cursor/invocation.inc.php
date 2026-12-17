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

// Define constant used to place code generator
define('phpAds_adLayerLoaded', true);


// Register input variables
MAX_commonRegisterGlobalsArray(['stickyness', 'offsetx', 'offsety', 'hide',
    'transparancy', 'delay', 'trail']);

/**
 *
 * Layerstyle for invocation tag plugin
 *
 */
class Plugins_oxInvocationTags_Adlayer_Layerstyles_Cursor_Invocation extends Plugins_InvocationTags_OxInvocationTags_adlayer
{
    /**
     * The style's fields, for the invocation form (see
     * Plugins_InvocationTagsOptions).
     *
     * @return list<array<string, mixed>>
     */
    public function placeLayerSettings()
    {
        global $stickyness, $offsetx, $offsety, $hide, $transparancy, $delay, $trail;

        $trail ??= '0';
        $stickyness ??= 5;
        $offsetx ??= 10;
        $offsety ??= 10;
        $hide ??= '0';
        $transparancy ??= 0;
        $delay ??= 90;

        $aTransparancy = [];
        for ($i = 0; $i <= 9; $i++) {
            $aTransparancy[$i * 10] = ($i * 10) . ' %';
        }

        $stickynessField = Plugins_InvocationTagsOptions::select('stickyness', $this->translate("Speed"), array_combine(range(1, 9), range(1, 9)), $stickyness);
        $stickynessField['disabled_when'] = ['name' => 'trail', 'value' => '0'];
        $delayField = Plugins_InvocationTagsOptions::text('delay', $this->translate("Delay before banner is hidden"), $delay, 'ms', 'xs');
        $transparancyField = Plugins_InvocationTagsOptions::select('transparancy', $this->translate("Transparancy of the hidden banner"), $aTransparancy, $transparancy);
        $delayField['disabled_when'] = $transparancyField['disabled_when'] = ['name' => 'hide', 'value' => '0'];

        return [
            Plugins_InvocationTagsOptions::separator(),
            Plugins_InvocationTagsOptions::yesNo('trail', $this->translate("Smooth movement"), $trail),
            $stickynessField,
            Plugins_InvocationTagsOptions::separator(),
            Plugins_InvocationTagsOptions::yesNo('hide', $this->translate("Hide the banner when the cursor is not moving"), $hide),
            $delayField,
            $transparancyField,
            Plugins_InvocationTagsOptions::separator(),
            Plugins_InvocationTagsOptions::text('offsetx', $this->translate("Horizontal shift"), $offsetx, $GLOBALS['strAbbrPixels'], 'xs'),
            Plugins_InvocationTagsOptions::text('offsety', $this->translate("Vertical shift"), $offsety, $GLOBALS['strAbbrPixels'], 'xs'),
        ];
    }

    /*-------------------------------------------------------*/
    /* Place ad-generator settings                           */
    /*-------------------------------------------------------*/

    public function generateLayerCode(&$mi)
    {
        $conf = $GLOBALS['_MAX']['CONF'];
        global $stickyness, $offsetx, $offsety, $hide, $transparancy, $delay, $trail;

        $mi->parameters[] = 'layerstyle=cursor';
        $mi->parameters[] = 'hide=' . $hide;
        $mi->parameters[] = 'trail=' . $trail;
        $mi->parameters[] = 'offsetx=' . $offsetx;
        $mi->parameters[] = 'offsety=' . $offsety;

        if (!empty($mi->charset)) {
            $mi->parameters[] = 'charset=' . urlencode($mi->charset);
        }
        if ($trail == '1') {
            $mi->parameters[] = 'stickyness=' . $stickyness;
        }

        if ($hide == '1') {
            $mi->parameters[] = 'transparancy=' . $transparancy;
            $mi->parameters[] = 'delay=' . $delay;
        }

        $scriptUrl = MAX_commonConstructDeliveryUrl($conf['file']['layer'], $mi->https);
        if ($mi->parameters !== []) {
            $scriptUrl .= "?" . implode("&", $mi->parameters);
        }

        $buffer = "<script type='text/javascript'><!--//<![CDATA[
   var ox_u = '{$scriptUrl}';
   if (document.context) ox_u += '&context=' + encodeURIComponent(document.context);
   document.write(\"<scr\"+\"ipt type='text/javascript' src='\" + ox_u + \"'></scr\"+\"ipt>\");
//]]>--></script>";

        return $buffer;
    }



    /*-------------------------------------------------------*/
    /* Return $show var for generators                       */
    /*-------------------------------------------------------*/

    public function getlayerShowVar()
    {
        return [
            'spacer' => MAX_PLUGINS_INVOCATION_TAGS_STANDARD,
            'what' => MAX_PLUGINS_INVOCATION_TAGS_STANDARD,
            //'acid'        => MAX_PLUGINS_INVOCATION_TAGS_STANDARD,
            'campaignid' => MAX_PLUGINS_INVOCATION_TAGS_STANDARD,
            'target' => MAX_PLUGINS_INVOCATION_TAGS_STANDARD,
            'source' => MAX_PLUGINS_INVOCATION_TAGS_STANDARD,
            'charset' => MAX_PLUGINS_INVOCATION_TAGS_STANDARD,
            'layerstyle' => MAX_PLUGINS_INVOCATION_TAGS_CUSTOM,
            'layercustom' => MAX_PLUGINS_INVOCATION_TAGS_CUSTOM,
        ];
    }
}
