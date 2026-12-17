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

// Required files

// Define constant used to place code generator
define('phpAds_adLayerLoaded', true);

// Register input variables
MAX_commonRegisterGlobalsArray(['ltr', 'loop', 'speed', 'pause', 'shiftv', 'transparent', 'backcolor',
    'limited', 'lmargin', 'rmargin']);


/**
 *
 * Layerstyle for invocation tag plugin
 *
 */
class Plugins_oxInvocationTags_Adlayer_Layerstyles_Floater_Invocation extends Plugins_InvocationTags_OxInvocationTags_adlayer
{
    /**
     * The style's fields, for the invocation form (see
     * Plugins_InvocationTagsOptions).
     *
     * @return list<array<string, mixed>>
     */
    public function placeLayerSettings()
    {
        global $ltr, $loop, $speed, $pause, $shiftv, $transparent, $backcolor;
        global $limited, $lmargin, $rmargin;

        $ltr ??= 't';
        $loop ??= 'n';
        $speed ??= 3;
        $pause ??= 10;
        $shiftv ??= 0;
        $limited ??= 'f';
        $transparent ??= 't';
        $backcolor ??= '#FFFFFF';

        if ($limited == 't') {
            if (!isset($lmargin) || !isset($rmargin)) {
                $limited = 'f';
                $lmargin = $rmargin = '';
            }
        }

        $aLoop = ['n' => $this->translate("Always active")];
        for ($i = 1; $i <= 10; $i++) {
            $aLoop[$i] = (string) $i;
        }

        $lmarginField = Plugins_InvocationTagsOptions::text('lmargin', $this->translate("Left margin"), $lmargin ?? '', $GLOBALS['strAbbrPixels'], 'xs');
        $rmarginField = Plugins_InvocationTagsOptions::text('rmargin', $this->translate("Right margin"), $rmargin ?? '', $GLOBALS['strAbbrPixels'], 'xs');
        $lmarginField['disabled_when'] = $rmarginField['disabled_when'] = ['name' => 'limited', 'value' => 'f'];
        $backcolorField = Plugins_InvocationTagsOptions::color('backcolor', $this->translate("Background color"), $backcolor);
        $backcolorField['disabled_when'] = ['name' => 'transparent', 'value' => 't'];

        return [
            Plugins_InvocationTagsOptions::separator(),
            Plugins_InvocationTagsOptions::select('ltr', $this->translate("Direction"), ['t' => $this->translate("Left to right"), 'f' => $this->translate("Right to left")], $ltr),
            Plugins_InvocationTagsOptions::select('loop', $this->translate("Looping"), $aLoop, $loop),
            Plugins_InvocationTagsOptions::select('speed', $this->translate("Speed"), array_combine(range(1, 5), range(1, 5)), $speed),
            Plugins_InvocationTagsOptions::text('pause', $this->translate("Pause"), $pause, $GLOBALS['strSeconds'], 'xs'),
            Plugins_InvocationTagsOptions::text('shiftv', $this->translate("Vertical shift"), $shiftv, $GLOBALS['strAbbrPixels'], 'xs'),
            Plugins_InvocationTagsOptions::separator(),
            Plugins_InvocationTagsOptions::yesNo('limited', $this->translate("Limited"), $limited, 't', 'f'),
            $lmarginField,
            $rmarginField,
            Plugins_InvocationTagsOptions::separator(),
            Plugins_InvocationTagsOptions::yesNo('transparent', $this->translate("Transparent background"), $transparent, 't', 'f'),
            $backcolorField,
        ];
    }

    /*-------------------------------------------------------*/
    /* Place ad-generator settings                           */
    /*-------------------------------------------------------*/

    public function generateLayerCode(&$mi)
    {
        $conf = $GLOBALS['_MAX']['CONF'];
        global $ltr, $loop, $speed, $pause, $shiftv, $transparent, $backcolor;
        global $limited, $lmargin, $rmargin;

        $limited ??= 'f';
        if ($limited == 't') {
            if (!isset($lmargin) || !isset($rmargin)) {
                $limited = 'f';
                $lmargin = $rmargin = '';
            }
        }
        if (!empty($mi->charset)) {
            $mi->parameters[] = 'charset=' . urlencode($mi->charset);
        }
        $mi->parameters[] = 'layerstyle=floater';
        $mi->parameters[] = 'ltr=' . ($ltr ?? 't');
        $mi->parameters[] = 'loop=' . ($loop ?? 'n');
        $mi->parameters[] = 'speed=' . ($speed ?? 3);
        $mi->parameters[] = 'pause=' . ($pause ?? 10);
        $mi->parameters[] = 'shiftv=' . ($shiftv ?? 0);
        $mi->parameters[] = 'transparent=' . ($transparent ?? 't');
        $transparent ??= 't';
        $backcolor ??= '#FFFFFF';
        if ($transparent != 't') {
            $mi->parameters[] = 'backcolor=' . urlencode($backcolor);
        }
        $mi->parameters[] = 'limited=' . $limited;
        if ($limited == 't') {
            $mi->parameters[] = 'lmargin=' . $lmargin;
            $mi->parameters[] = 'rmargin=' . $rmargin;
        }
        $scriptUrl = MAX_commonConstructDeliveryUrl($conf['file']['layer'], $mi->https);
        if ($mi->parameters !== []) {
            $scriptUrl .= "?" . implode("&amp;", $mi->parameters);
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
