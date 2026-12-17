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
 * Plugins_InvocationTagsOptions contains all standard options.
 *
 * Each option describes its field, for the invocation form (see
 * MAX_Admin_Invocation::presentInvocationForm() and
 * invocation/_options.html.twig, which lays them out like the ported
 * HTML_QuickForm forms), as an array with:
 *
 * - type: "text", "textarea", "select", "radio", "checkbox", "color",
 *   "hidden", "fields" (several fields on a line), "separator" (the start
 *   of a new card) or "html" (the table rows of a plugin that does not
 *   describe its fields);
 * - name, label and value;
 * - options: for selects and radios, a list of {value, label}, where a
 *   radio option can have an "input" field of its own;
 * - suffix: the unit after a text field ("sec", "px");
 * - size: "xs", "sm" or "md", the width of a text field;
 * - submit: whether changing the field reloads the form (a select);
 * - fields: the fields of a "fields" line, each with its own label, and
 *   stacked: whether they go one per line;
 * - checked: for a checkbox;
 * - disabled_when: {name, value}, the field is disabled while the field
 *   named has that value (a checkbox: is ticked).
 *
 * An option that does not apply returns null.
 *
 * @package    OpenXPlugin
 * @subpackage InvocationTags
 */
class Plugins_InvocationTagsOptions
{
    public $maxInvocation;

    public $defaultValues = [
        'target' => '',
        'source' => '',
        'withtext' => 0,
        'refresh' => '',
        'transparent' => 0,
        'ilayer' => 0,
        'block' => 0,
        'blockcampaign' => 0,
        'raw' => 0,
        'delay' => '-',
        'absolute' => ['top' => '-', 'left' => '-'],
        'timeout' => '-',
        'windowoptions' => ['toolbars' => 0, 'location' => 0, 'menubar' => 0, 'status' => 0, 'resizable' => 0, 'scrollbars' => 0],
        'hostlanguage' => '',
        'cachebuster' => 1,
        'comments' => 0,
        'charset' => '',
        'https' => 1,
    ];

    public function setInvocation(&$invocation)
    {
        $this->maxInvocation = &$invocation;
    }

    /**
     * A text field.
     */
    public static function text(string $name, string $label, mixed $value, ?string $suffix = null, string $size = 'md'): array
    {
        return ['type' => 'text', 'name' => $name, 'label' => $label, 'value' => (string) $value, 'suffix' => $suffix, 'size' => $size];
    }

    /**
     * A drop-down.
     *
     * @param array<string|int, string> $aOptions Labels by value
     */
    public static function select(string $name, string $label, array $aOptions, mixed $value, bool $submit = false): array
    {
        $options = [];
        foreach ($aOptions as $k => $v) {
            $options[] = ['value' => (string) $k, 'label' => (string) $v];
        }

        return ['type' => 'select', 'name' => $name, 'label' => $label, 'options' => $options, 'value' => (string) $value, 'submit' => $submit];
    }

    /**
     * Yes and No radios, valued 1 and 0 or as given.
     */
    public static function yesNo(string $name, string $label, mixed $value, string $yes = '1', string $no = '0'): array
    {
        return [
            'type' => 'radio',
            'name' => $name,
            'label' => $label,
            'options' => [['value' => $yes, 'label' => $GLOBALS['strYes']], ['value' => $no, 'label' => $GLOBALS['strNo']]],
            'value' => (string) $value === $yes ? $yes : $no,
        ];
    }

    /**
     * A color.
     */
    public static function color(string $name, string $label, string $value): array
    {
        return ['type' => 'color', 'name' => $name, 'label' => $label, 'value' => $value];
    }

    /**
     * A checkbox, with its label beside it.
     */
    public static function checkbox(string $name, string $label, string $value, bool $checked): array
    {
        return ['type' => 'checkbox', 'name' => $name, 'label' => $label, 'value' => $value, 'checked' => $checked];
    }

    public static function separator(): array
    {
        return ['type' => 'separator'];
    }

    /**
     * The legacy spacer row: the new form spaces its fields itself.
     */
    public function spacer()
    {
        return null;
    }

    public function what()
    {
        $mi = &$this->maxInvocation;
        if ($mi->zone_invocation || $mi->codetype == 'adviewnocookies') {
            return null;
        }

        return [
            'type' => 'textarea',
            'name' => 'what',
            'label' => $GLOBALS['strInvocationWhat'],
            'value' => isset($mi->what) ? stripslashes((string) $mi->what) : '',
        ];
    }

    public function campaignid()
    {
        $conf = $GLOBALS['_MAX']['CONF'];
        $mi = &$this->maxInvocation;
        if ($mi->zone_invocation || !OA_Permission::isAccount(OA_ACCOUNT_MANAGER)) {
            return null;
        }

        $aCampaigns = ['0' => '-'];
        $query = "SELECT m.campaignid AS campaignid" .
            ",m.campaignname AS campaignname" .
            " FROM " . $conf['table']['prefix'] . $conf['table']['campaigns'] . " AS m" .
            "," . $conf['table']['prefix'] . $conf['table']['clients'] . " AS c" .
            " WHERE m.clientid=c.clientid" .
            " AND c.agencyid=" . (int) OA_Permission::getAgencyId();
        $aResult = OA_DB::singleton()->queryAll($query);
        if (!PEAR::isError($aResult)) {
            foreach ($aResult as $row) {
                $aCampaigns[$row['campaignid']] = phpAds_buildName($row['campaignid'], $row['campaignname']);
            }
        }

        return self::select('campaignid', $GLOBALS['strInvocationCampaignID'], $aCampaigns, $mi->campaignid ?? 0);
    }

    public function bannerid()
    {
        return self::text('bannerid', $GLOBALS['strInvocationBannerID'], $this->maxInvocation->bannerid ?? '', null, 'sm');
    }

    public function target()
    {
        $mi = &$this->maxInvocation;
        $target = empty($mi->target) ? $this->defaultValues['target'] : $mi->target;

        return self::select('target', $GLOBALS['strInvocationTarget'], ['' => 'Default', '_blank' => 'New window', '_top' => 'Same window'], $target);
    }

    public function source()
    {
        $mi = &$this->maxInvocation;

        return self::text('source', $GLOBALS['strInvocationSource'], isset($mi->source) ? stripslashes((string) $mi->source) : $this->defaultValues['source']);
    }

    public function withtext()
    {
        return self::yesNo('withtext', $GLOBALS['strInvocationWithText'], empty($this->maxInvocation->withtext) ? 0 : 1);
    }

    public function refresh()
    {
        return self::text('refresh', $GLOBALS['strIFrameRefreshAfter'], $this->maxInvocation->refresh ?? $this->defaultValues['refresh'], $GLOBALS['strAbbrSeconds'], 'xs');
    }

    public function size()
    {
        $mi = &$this->maxInvocation;
        if ($mi->zone_invocation && $mi->width != -1 && $mi->height != -1) {
            return null;
        }

        return [
            'type' => 'fields',
            'label' => $GLOBALS['strFrameSize'],
            'fields' => [
                self::text('frame_width', $GLOBALS['strWidth'], (isset($mi->frame_width) && $mi->frame_width > 0) ? $mi->frame_width : '', null, 'xs'),
                self::text('frame_height', $GLOBALS['strHeight'], (isset($mi->frame_height) && $mi->frame_height > 0) ? $mi->frame_height : '', null, 'xs'),
            ],
        ];
    }

    public function resize()
    {
        return ['type' => 'hidden', 'name' => 'resize', 'value' => '0'];
    }

    public function transparent()
    {
        return self::yesNo('transparent', $GLOBALS['strIframeMakeTransparent'], $this->maxInvocation->transparent ?? 0);
    }

    public function ilayer()
    {
        return self::yesNo('ilayer', $GLOBALS['strIframeIncludeNetscape4'], $this->maxInvocation->ilayer ?? 0);
    }

    public function block()
    {
        return self::yesNo('block', $GLOBALS['strInvocationDontShowAgain'], empty($this->maxInvocation->block) ? 0 : 1);
    }

    public function blockcampaign()
    {
        return self::yesNo('blockcampaign', $GLOBALS['strInvocationDontShowAgainCampaign'], empty($this->maxInvocation->blockcampaign) ? 0 : 1);
    }

    public function raw()
    {
        return self::yesNo('raw', $GLOBALS['strInvocationTemplate'], empty($this->maxInvocation->raw) ? 0 : 1);
    }

    public function delay()
    {
        $mi = &$this->maxInvocation;
        $type = in_array($mi->delay_type ?? null, ['exit', 'seconds'], true) ? $mi->delay_type : 'none';

        return [
            'type' => 'radio',
            'name' => 'delay_type',
            'label' => $GLOBALS['strPopUpCreateInstance'],
            'value' => $type,
            'options' => [
                ['value' => 'none', 'label' => $GLOBALS['strPopUpImmediately']],
                ['value' => 'exit', 'label' => $GLOBALS['strPopUpOnClose']],
                [
                    'value' => 'seconds',
                    'label' => $GLOBALS['strPopUpAfterSec'],
                    'input' => self::text('delay', $GLOBALS['strPopUpAfterSec'], $mi->delay ?? $this->defaultValues['delay'], $GLOBALS['strAbbrSeconds'], 'xs'),
                ],
            ],
        ];
    }

    public function absolute()
    {
        $mi = &$this->maxInvocation;

        // A row each
        return [
            self::text('top', $GLOBALS['strPopUpTop'], $mi->top ?? $this->defaultValues['absolute']['top'], $GLOBALS['strAbbrPixels'], 'xs'),
            self::text('left', $GLOBALS['strPopUpLeft'], $mi->left ?? $this->defaultValues['absolute']['left'], $GLOBALS['strAbbrPixels'], 'xs'),
        ];
    }

    public function timeout()
    {
        return self::text('timeout', $GLOBALS['strAutoCloseAfter'], $this->maxInvocation->timeout ?? $this->defaultValues['timeout'], $GLOBALS['strAbbrSeconds'], 'xs');
    }

    public function windowoptions()
    {
        $mi = &$this->maxInvocation;
        $fields = [];
        foreach (['toolbars' => 'strShowToolbars', 'location' => 'strShowLocation', 'menubar' => 'strShowMenubar', 'status' => 'strShowStatus', 'resizable' => 'strWindowResizable', 'scrollbars' => 'strShowScrollbars'] as $name => $label) {
            $fields[] = self::yesNo($name, $GLOBALS[$label], empty($mi->$name) ? 0 : 1);
        }

        return ['type' => 'fields', 'label' => $GLOBALS['strWindowOptions'], 'fields' => $fields, 'stacked' => true];
    }

    public function hostlanguage()
    {
        return self::select('hostlanguage', $GLOBALS['strXmlRpcLanguage'], ['php' => 'PHP'], 'php');
    }

    public function cacheBuster()
    {
        return self::yesNo('cachebuster', $GLOBALS['strCacheBuster'], $this->maxInvocation->cachebuster ?? $this->defaultValues['cachebuster']);
    }

    public function comments()
    {
        return self::yesNo('comments', $GLOBALS['strInvocationComments'], $this->maxInvocation->comments ?? $this->defaultValues['comments']);
    }

    public function charset()
    {
        $mi = $this->maxInvocation;
        $aCharsets = ['' => empty($mi->canDetectCharset) ? $GLOBALS['strNone'] : $GLOBALS['strAutoDetect']];
        $availableCharsets = $this->_getAvailableCharsets();
        asort($availableCharsets);

        return self::select('charset', $GLOBALS['strCharset'], $aCharsets + $availableCharsets, $mi->charset ?? '');
    }

    public function https()
    {
        return self::yesNo('https', $GLOBALS['strGenerateHttpsTags'], $this->maxInvocation->https ?? $this->defaultValues['https']);
    }

    public function _getAvailableCharsets()
    {
        if (class_exists('UConverter') || function_exists('iconv') || function_exists('mb_convert_encoding')) {
            return [
                'ISO-8859-6' => 'Arabic (ISO-8859-6)',
                'Windows-1256' => 'Arabic (Windows-1256)',
                'ISO-8859-4' => 'Baltic (ISO-8859-4)',
                'Windows-1257' => 'Baltic (Windows-1257)',
                'ISO-8859-2' => 'Central European (ISO-8859-2)',
                'Windows-1250' => 'Central European (Windows-1250)',
                'GB18030' => 'Chinese Simplified (GB18030)',
                'GB2312' => 'Chinese Simplified (GB2312)',
                'HZ' => 'Chinese Simplified (HZ)',
                'Big5' => 'Chinese Traditional (Big5)',
                'KOI8-R' => 'Cyrillic (KOI8-R)',
                'ISO-8859-5' => 'Cyrillic (ISO-8859-5)',
                'Windows-1251' => 'Cyrillic (Windows-1251)',
                'ISO-8859-13' => 'Estonian (ISO-8859-13)',
                'ISO-8859-7' => 'Greek (ISO-8859-7)',
                'Windows-1253' => 'Greek (Windows-1253)',
                'ISO-8859-8-l' => 'Hebrew (ISO Logical: ISO-8859-8-l)',
                'ISO-8859-8' => 'Hebrew (ISO:Visual: ISO-8859-8)',
                'Windows-1255' => 'Hebrew (Windows-1255)',
                'EUC-JP' => 'Japanese (EUC-JP)',
                'Shift-JIS' => 'Japanese (Shift-JIS)',
                'EUC-KR' => 'Korean (EUC-KR)',
                'ISO-8859-15' => 'Latin 9 (ISO-8859-15)',
                'TIS-620' => 'Thai (TIS-620)',
                'ISO-8859-9' => 'Turkish (ISO-8859-9)',
                'Windows-1254' => 'Turkish (Windows-1254)',
                'UTF-8' => 'Unicode (UTF-8)',
                'Windows-1258' => 'Vietnamese (Windows-1258)',
                'ISO-8859-1' => 'Western European (ISO-8859-1)',
                'Windows-1252' => 'Western European (Windows-1252)',
            ];
        }
        return [];
    }
}
