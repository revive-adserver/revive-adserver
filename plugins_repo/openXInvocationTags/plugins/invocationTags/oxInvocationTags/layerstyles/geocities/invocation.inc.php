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
MAX_commonRegisterGlobalsArray(['align', 'collapsetime', 'padding', 'closetext']);


/**
 *
 * Layerstyle for invocation tag plugin
 *
 */
class Plugins_oxInvocationTags_Adlayer_Layerstyles_Geocities_Invocation extends Plugins_InvocationTags_OxInvocationTags_adlayer
{
    /**
     * The style's fields, for the invocation form (see
     * Plugins_InvocationTagsOptions).
     *
     * @return list<array<string, mixed>>
     */
    public function placeLayerSettings()
    {
        global $align, $collapsetime, $padding, $closetext;

        $align ??= 'right';
        $collapsetime ??= '-';
        $padding ??= '2';
        $closetext ??= $this->translate("[Close]");

        return [
            Plugins_InvocationTagsOptions::separator(),
            Plugins_InvocationTagsOptions::select('align', $this->translate("Alignment"), ['left' => $this->translate("Left"), 'center' => $this->translate("Center"), 'right' => $this->translate("Right")], $align),
            Plugins_InvocationTagsOptions::text('closetext', $this->translate("Close text"), $closetext, null, 'sm'),
            Plugins_InvocationTagsOptions::text('collapsetime', $this->translate("Automatically collapse after"), $collapsetime, $GLOBALS['strAbbrSeconds'], 'xs'),
            Plugins_InvocationTagsOptions::text('padding', $this->translate("Banner padding"), $padding, $GLOBALS['strAbbrPixels'], 'xs'),
        ];
    }

    /*-------------------------------------------------------*/
    /* Place ad-generator settings                           */
    /*-------------------------------------------------------*/

    public function generateLayerCode(&$mi)
    {
        $conf = $GLOBALS['_MAX']['CONF'];
        global $align, $collapsetime, $padding, $closetext;

        $mi->parameters[] = 'layerstyle=geocities';
        $mi->parameters[] = 'align=' . ($align ?? 'right');
        $mi->parameters[] = 'padding=' . (isset($padding) ? (int) $padding : '2');

        if (isset($closetext)) {
            $mi->parameters[] = 'closetext=' . urlencode($closetext);
        }
        if (!empty($mi->charset)) {
            $mi->parameters[] = 'charset=' . urlencode($mi->charset);
        }

        if (isset($collapsetime) && $collapsetime > 0) {
            $mi->parameters[] = 'collapsetime=' . $collapsetime;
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
