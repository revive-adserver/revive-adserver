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

namespace RV\Admin\UI\Form;

/**
 * Presenter of the settings and preferences forms (OA_Admin_Option) for the
 * Twig layout: it turns the parts OA_Admin_Option::show() prepares (one per
 * section start and end and per option, with its value, disabled state and
 * so on already worked out) into the structure TwigFormPresenter gives
 * QuickForm forms, rendered by lib/templates/twig/form/form.html.twig and
 * validated by rv-admin-form.js.
 *
 * The option definitions, their values and how the pages save them are
 * those of OA_Admin_Option: only the markup changes. The legacy client-side
 * parts become data:
 *
 * - "check" and "req" (max_formSetRequirements()) become rv-admin-form.js
 *   rules, with the same semantics;
 * - "depends" (phpAds_refreshEnabled()) becomes a data-rv-enabled-when
 *   attribute for rv-admin-options.js: a list of [name, value] pairs that
 *   must all match, the value being compared to a checkbox's checked state,
 *   a select's selectedIndex or a field's value, as the legacy code did.
 */
final class OptionFormPresenter
{
    private const FORM_ID = 'settingsform';

    /** The padlock of the legacy disabled options (images/padlock-closed.gif) */
    private const PADLOCK = '<svg class="size-4 shrink-0 text-base-content/50" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>';

    /** @var list<array{name: string, type: string, format: mixed, message: string, dependent: ?list<string>}> */
    private array $rules = [];

    private bool $hasRequired = false;

    private bool $hasStrength = false;

    private bool $hasStatsColumns = false;

    /**
     * @param list<array<string, array<string, mixed>>> $parts         OA_Admin_Option::$aOption
     * @param string                                     $action        The form's URL
     * @param bool                                       $frozen        Nothing can be changed (e.g. the database settings)
     * @param bool                                       $disableSubmit No Save button
     *
     * @return array<string, mixed>
     */
    public function present(array $parts, string $action, bool $frozen = false, bool $disableSubmit = false): array
    {
        $this->rules = [];
        $this->hasStatsColumns = false;
        $this->hasRequired = false;
        $this->hasStrength = false;

        $sections = [];
        $hidden = '';
        $hasErrors = false;
        $current = null;

        foreach ($parts as $part) {
            foreach ($part as $file => $aItem) {
                switch ($file) {
                    case 'startsection.html':
                        $current = [
                            'type' => 'header',
                            'name' => 'section_' . (count($sections) + 1),
                            'title' => (string) $aItem['name'],
                            'attributes' => [],
                            'decorators' => [],
                            'elements' => [],
                        ];
                        $errors = array_filter((array) ($aItem['error'] ?? []), static fn ($e) => '' !== (string) $e);
                        if ([] !== $errors) {
                            $hasErrors = true;
                            $current['elements'][] = $this->sectionErrors($errors);
                        }
                        break;

                    case 'endsection.html':
                        if (null !== $current) {
                            $sections[] = $current;
                            $current = null;
                        }
                        break;

                    case 'hiddencheckbox.html':
                        $hidden .= sprintf(
                            '<input type="hidden" name="%s" value="%s">',
                            htmlspecialchars((string) $aItem['name']),
                            htmlspecialchars($this->string($aItem['value'] ?? '')),
                        );
                        break;

                    case 'break.html':
                        // Rows are separated by the layout
                        break;

                    default:
                        $element = $this->element(basename($file, '.html'), $aItem);
                        if (null !== $element && null !== $current) {
                            $current['elements'][] = $element;
                        }
                }
            }
        }

        if (!$frozen && !$disableSubmit) {
            $sections[] = [
                'type' => 'controls',
                'name' => 'controls',
                'title' => '',
                'attributes' => [],
                'decorators' => [],
                'elements' => [[
                    'kind' => 'button',
                    'type' => 'submit',
                    'attributes' => [
                        'name' => 'submitsettings',
                        'value' => $GLOBALS['strSaveChanges'],
                        'class' => 'btn btn-primary',
                    ],
                ]],
            ];
        }

        return [
            'id' => self::FORM_ID,
            'attributes' => [
                'id' => self::FORM_ID,
                'name' => self::FORM_ID,
                'method' => 'post',
                'action' => $action,
                'enctype' => 'multipart/form-data',
            ],
            'hidden' => '<input type="hidden" name="submitok" value="true">' . $hidden,
            'frozen' => $frozen,
            'has_required' => $this->hasRequired,
            'has_errors' => $hasErrors,
            'rules' => $this->rules,
            'elements' => [],
            'sections' => $sections,
            'has_strength' => $this->hasStrength,
            'has_statscolumns' => $this->hasStatsColumns,
        ];
    }

    /**
     * @param array<string, mixed> $aItem
     *
     * @return array<string, mixed>|null
     */
    private function element(string $type, array $aItem): ?array
    {
        $name = (string) ($aItem['name'] ?? '');
        $label = (string) ($aItem['text'] ?? '');
        $disabled = !empty($aItem['disabled']);

        $view = [
            'type' => $type,
            'kind' => 'input',
            'name' => $name,
            'id' => $name,
            'label' => $label,
            'label_after' => false,
            'required' => !empty($aItem['req']),
            'error' => null,
            'frozen' => false,
            'prefix' => null,
            'suffix' => $disabled ? $this->padlock() : null,
            'decorators' => null,
            'row_attributes' => [],
            'wrap_attributes' => [],
            'html' => '',
        ];

        $attributes = ['name' => $name, 'id' => $name];
        if ($disabled) {
            $attributes['disabled'] = 'disabled';
        } elseif (!empty($aItem['depends'])) {
            $attributes['data-rv-enabled-when'] = json_encode($this->conditions((string) $aItem['depends']));
        }

        switch ($type) {
            case 'checkbox':
                $text = $label;
                if (isset($aItem['desc'])) {
                    $text .= '<span class="mt-0.5 block text-[13px] text-base-content/60">' . $aItem['desc'] . '</span>';
                }
                $attributes += ['type' => 'checkbox', 'value' => 'true', 'class' => 'checkbox checkbox-sm'];
                if (!empty($aItem['value'])) {
                    $attributes['checked'] = 'checked';
                }
                $view['kind'] = 'choice';
                $view['label'] = '';
                $view['text'] = $text;
                $view['hidden_inputs'] = '';
                $view['attributes'] = $this->clean($attributes);
                if (!empty($aItem['indent']) || !empty($aItem['ident'])) {
                    $view['row_attributes'] = ['class' => '[&_.checkbox]:ms-6'];
                }
                $this->addRules($aItem, $label);
                break;

            case 'text':
            case 'password':
            case 'url':
                if ('text' === $type && !empty($aItem['freeze'])) {
                    $view['kind'] = 'static';
                    $view['html'] = '<strong>' . htmlspecialchars($this->string($aItem['value'] ?? '')) . '</strong>';
                    break;
                }
                $attributes += [
                    'type' => 'password' === $type ? 'password' : 'text',
                    'value' => $this->string($aItem['value'] ?? ''),
                    'class' => 'input ' . $this->width((int) ($aItem['size'] ?? 25)),
                    'dir' => 'url' === $type ? 'ltr' : null,
                    'maxlength' => ($aItem['maxlength'] ?? 0) > 0 ? (string) $aItem['maxlength'] : null,
                    'autocomplete' => $aItem['autocomplete'] ?? null,
                    'inputmode' => 'wholeNumber' === ($aItem['check'] ?? null) ? 'numeric' : null,
                ];
                if ('url' === $type) {
                    // The legacy "urln" (http://), "urls" (https://) and "url" (either) fields
                    $view['prefix'] = match ($aItem['type'] ?? '') {
                        'n' => 'http://',
                        's' => 'https://',
                        default => 'http(s)://',
                    };
                }
                if ('password' === $type && !empty($aItem['strengthIndicator'])) {
                    // The meter itself is drawn under the field by form.html.twig
                    $attributes += $this->strengthAttributes($aItem, $name);
                    $this->hasStrength = true;
                }
                if (!empty($aItem['hint'])) {
                    $view['suffix'] = ($view['suffix'] ?? '') . '<span class="text-[13px] text-base-content/60">' . $aItem['hint'] . '</span>';
                }
                $view['attributes'] = $this->clean($attributes);
                $this->addRules($aItem, $label);
                break;

            case 'textarea':
                $attributes += [
                    'class' => 'textarea w-full max-w-2xl',
                    'rows' => (string) ($aItem['rows'] ?? 5),
                    'maxlength' => ($aItem['maxlength'] ?? 0) > 0 ? (string) $aItem['maxlength'] : null,
                ];
                $view['kind'] = 'textarea';
                $view['value'] = $this->string($aItem['value'] ?? '');
                $view['attributes'] = $this->clean($attributes);
                $this->addRules($aItem, $label);
                break;

            case 'select':
                if (empty($aItem['items'])) {
                    // As the legacy select.html: no choices, no row
                    return null;
                }
                $attributes['class'] = 'select w-auto max-w-full';
                $view['kind'] = 'select';
                $view['label'] = htmlspecialchars($label);
                $view['options'] = $aItem['items'];
                $view['selected'] = [$this->string($aItem['value'] ?? '')];
                $view['attributes'] = $this->clean($attributes);
                $this->addRules($aItem, $label);
                break;

            case 'plaintext':
                $view['kind'] = 'static';
                $view['suffix'] = null;
                $view['html'] = htmlspecialchars($this->string($aItem['value'] ?? ''));
                break;

            case 'statscolumns':
                if (empty($aItem['rows'])) {
                    return null;
                }
                $view['kind'] = 'custom';
                $view['label'] = '';
                $view['html'] = $this->statsColumns($aItem['rows']);
                break;

            default:
                return null;
        }

        return $view;
    }

    /**
     * The rules of max_formSetRequirements(), as rv-admin-form.js rules
     *
     * @param array<string, mixed> $aItem
     */
    private function addRules(array $aItem, string $label): void
    {
        if (!empty($aItem['disabled'])) {
            return;
        }
        $name = (string) $aItem['name'];
        $plain = trim(html_entity_decode(strip_tags($label), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        if (!empty($aItem['req'])) {
            $this->hasRequired = true;
            $this->rule($name, 'required', null, sprintf($GLOBALS['strXRequiredField'], $plain));
        }

        $check = (string) ($aItem['check'] ?? '');
        match (true) {
            '' === $check => null,
            'email' === $check => $this->rule($name, 'email', null, $GLOBALS['strEmailField']),
            'url' === $check => $this->rule($name, 'url', null, sprintf($GLOBALS['strXUrlField'], $plain)),
            'wholeNumber' === $check => $this->rule($name, 'numeric', null, sprintf($GLOBALS['strXPositiveWholeNumberField'], $plain)),
            str_starts_with($check, 'string+') => $this->rule($name, 'minlength', (int) substr($check, 7), sprintf($GLOBALS['strPasswordMinLength'], (int) substr($check, 7))),
            str_starts_with($check, 'compare:') => $this->rule($name, 'compare', null, $GLOBALS['strNotSamePasswords'], [substr($check, 8)]),
            default => null,
        };
    }

    /**
     * @param list<string>|null $dependent
     */
    private function rule(string $name, string $type, mixed $format, string $message, ?array $dependent = null): void
    {
        $this->rules[] = [
            'name' => $name,
            'type' => $type,
            'format' => $format,
            'message' => $message,
            'dependent' => $dependent,
        ];
    }

    /**
     * "a==1 && b==true" as [["a", "1"], ["b", "true"]]: only "==" and "&&"
     * are used by the option pages.
     *
     * @return list<array{0: string, 1: string}>
     */
    private function conditions(string $depends): array
    {
        $conditions = [];
        foreach (preg_split('/\s*&&\s*/', trim($depends)) as $condition) {
            if (preg_match('/^\(?\s*([a-z0-9_-]+)\s*==\s*["\']?([a-z0-9_-]*)["\']?\s*\)?$/Di', $condition, $m)) {
                $conditions[] = [$m[1], $m[2]];
            }
        }

        return $conditions;
    }

    /**
     * @param list<string> $errors
     *
     * @return array<string, mixed>
     */
    private function sectionErrors(array $errors): array
    {
        $html = '<div class="alert alert-error alert-soft items-start" role="alert"><ul class="list-disc ps-5">';
        foreach ($errors as $error) {
            // Language strings and messages built by the pages, as the legacy template showed them
            $html .= '<li>' . $error . '</li>';
        }
        $html .= '</ul></div>';

        return [
            'kind' => 'custom',
            'html' => $html,
            'row_attributes' => [],
            'decorators' => null,
        ];
    }

    /**
     * The statistics columns of the user interface preferences: whether each
     * is shown, its custom name and rank
     *
     * @param list<array<string, mixed>> $rows
     */
    private function statsColumns(array $rows): string
    {
        $this->hasStatsColumns = true;

        foreach ($rows as $i => &$row) {
            // Preference values: "1"/"0", "t"/"f" or booleans
            $value = $row['value'] ?? '';
            $row['value'] = !empty($value) && (bool) strcasecmp((string) $value, 'f');
            $row['position'] = $i;
        }
        unset($row);

        // The shown columns first, by rank (unranked ones last), then the
        // others, each in the order the statistics fields list them
        usort($rows, static function (array $a, array $b): int {
            $rank = static fn (array $r): int => is_numeric($r['rank_value'] ?? null) ? (int) $r['rank_value'] : PHP_INT_MAX;

            return [!$a['value'], $a['value'] ? $rank($a) : 0, $a['position']]
                <=> [!$b['value'], $b['value'] ? $rank($b) : 0, $b['position']];
        });

        return (new \RV\Admin\Template('form/option-statscolumns.html.twig'))
            ->assign('rows', $rows)
            ->render();
    }

    /**
     * @param array<string, mixed> $aItem
     *
     * @return array<string, string>
     */
    private function strengthAttributes(array $aItem, string $name): array
    {
        $check = (string) ($aItem['check'] ?? '');
        $minLength = str_starts_with($check, 'string+') ? (int) substr($check, 7) : 0;

        return [
            'data-rv-password-strength' => json_encode([
                'minLength' => $minLength,
                'tooShort' => $GLOBALS['strPasswordTooShort'],
                'scores' => array_values($GLOBALS['strPasswordScore']),
            ]),
            'aria-describedby' => $name . '-strength',
        ];
    }

    private function padlock(): string
    {
        return '<span title="' . htmlspecialchars($GLOBALS['strLocked'] ?? '') . '">' . self::PADLOCK . '</span>';
    }

    /** Widths for the legacy "size" (in characters) */
    private function width(int $size): string
    {
        return match (true) {
            $size <= 4 => 'w-20',
            $size <= 12 => 'w-36',
            default => 'w-full max-w-md',
        };
    }

    private function string(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }

    /**
     * @param array<string, mixed> $attributes
     *
     * @return array<string, string>
     */
    private function clean(array $attributes): array
    {
        return array_map(strval(...), array_filter($attributes, static fn ($v) => null !== $v && false !== $v && '' !== $v));
    }
}
