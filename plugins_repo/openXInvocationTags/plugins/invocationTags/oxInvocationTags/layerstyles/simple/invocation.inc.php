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
MAX_commonRegisterGlobalsArray(['target', 'align', 'padding', 'closebutton', 'backcolor', 'bordercolor',
    'valign', 'closetime', 'shifth', 'shiftv', 'nobg', 'noborder']);


/**
 *
 * Layerstyle for invocation tag plugin
 *
 */
class Plugins_oxInvocationTags_Adlayer_Layerstyles_Simple_Invocation extends Plugins_InvocationTags_OxInvocationTags_adlayer
{
    /**
     * The style's fields, for the invocation form (see
     * Plugins_InvocationTagsOptions).
     *
     * @return list<array<string, mixed>>
     */
    public function placeLayerSettings()
    {
        global $align, $valign, $closetime, $padding;
        global $shifth, $shiftv, $closebutton;
        global $backcolor, $bordercolor;
        global $nobg, $noborder;

        $align ??= 'right';
        $valign ??= 'top';
        $closetime ??= '-';
        $padding ??= '2';
        $shifth ??= 0;
        $shiftv ??= 0;
        $closebutton ??= 'f';
        $backcolor ??= '#FFFFFF';
        $bordercolor ??= '#000000';
        $nobg ??= 'f';
        $noborder ??= 'f';

        $backcolorField = Plugins_InvocationTagsOptions::color('backcolor', $this->translate("Background color"), $backcolor);
        $backcolorField['disabled_when'] = ['name' => 'nobg', 'value' => 't'];
        $bordercolorField = Plugins_InvocationTagsOptions::color('bordercolor', $this->translate("Border color"), $bordercolor);
        $bordercolorField['disabled_when'] = ['name' => 'noborder', 'value' => 't'];

        return [
            Plugins_InvocationTagsOptions::separator(),
            Plugins_InvocationTagsOptions::select('align', $this->translate("Horizontal alignment"), ['left' => $this->translate("Left"), 'center' => $this->translate("Center"), 'right' => $this->translate("Right")], $align),
            Plugins_InvocationTagsOptions::select('valign', $this->translate("Vertical alignment"), ['top' => $this->translate("Top"), 'middle' => $this->translate("Middle"), 'bottom' => $this->translate("Bottom")], $valign),
            Plugins_InvocationTagsOptions::yesNo('closebutton', $this->translate("Show close button"), $closebutton, 't', 'f'),
            Plugins_InvocationTagsOptions::text('closetime', $this->translate("Automatically close after"), $closetime, $GLOBALS['strAbbrSeconds'], 'xs'),
            Plugins_InvocationTagsOptions::separator(),
            Plugins_InvocationTagsOptions::text('padding', $this->translate("Banner padding"), $padding, $GLOBALS['strAbbrPixels'], 'xs'),
            Plugins_InvocationTagsOptions::text('shifth', $this->translate("Horizontal shift"), $shifth, $GLOBALS['strAbbrPixels'], 'xs'),
            Plugins_InvocationTagsOptions::text('shiftv', $this->translate("Vertical shift"), $shiftv, $GLOBALS['strAbbrPixels'], 'xs'),
            Plugins_InvocationTagsOptions::separator(),
            $backcolorField,
            Plugins_InvocationTagsOptions::checkbox('nobg', $this->translate("Transparent background"), 't', $nobg == 't'),
            $bordercolorField,
            Plugins_InvocationTagsOptions::checkbox('noborder', $this->translate("No border"), 't', $noborder == 't'),
        ];
    }

    /*-------------------------------------------------------*/
    /* Place ad-generator settings                           */
    /*-------------------------------------------------------*/

    public function generateLayerCode(&$mi)
    {
        $conf = $GLOBALS['_MAX']['CONF'];

        global $align, $valign, $closetime, $padding;
        global $shifth, $shiftv, $closebutton;
        global $backcolor, $bordercolor;
        global $nobg, $noborder;

        $mi->parameters[] = 'layerstyle=simple';
        $mi->parameters[] = 'align=' . ($align ?? 'right');
        $mi->parameters[] = 'valign=' . ($valign ?? 'top');
        $mi->parameters[] = 'padding=' . (isset($padding) ? (int) $padding : '2');

        if (!empty($mi->charset)) {
            $mi->parameters[] = 'charset=' . urlencode($mi->charset);
        }
        if (isset($closetime) && $closetime > 0) {
            $mi->parameters[] = 'closetime=' . $closetime;
        }
        if (isset($padding)) {
            $mi->parameters[] = 'padding=' . $padding;
        }
        if (isset($shifth)) {
            $mi->parameters[] = 'shifth=' . $shifth;
        }
        if (isset($shiftv)) {
            $mi->parameters[] = 'shiftv=' . $shiftv;
        }
        if (isset($closebutton)) {
            $mi->parameters[] = 'closebutton=' . $closebutton;
        }
        if (isset($backcolor)) {
            $mi->parameters[] = 'backcolor=' . substr($backcolor, 1);
        }
        if (isset($bordercolor)) {
            $mi->parameters[] = 'bordercolor=' . substr($bordercolor, 1);
        }
        if (isset($nobg)) {
            $mi->parameters[] = 'nobg=' . $nobg;
        }
        if (isset($noborder)) {
            $mi->parameters[] = 'noborder=' . $noborder;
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
