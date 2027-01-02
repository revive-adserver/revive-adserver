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
 * Presenter for Twig templates (RV\Admin\Template), rendered by
 * lib/templates/twig/form/form.html.twig.
 *
 * It starts from the form's serialized data (the ArrayRenderer output) and
 * prepares it for the Twig layout, which shares nothing with the legacy one:
 *
 * - controls get the layout's classes and lose their inline event handlers,
 *   which call the legacy scripts: the page modules (rv-admin-*.js) bind the
 *   same behaviour by id and name;
 * - checkboxes and radios are rebuilt from QuickForm's markup, so that they
 *   can be styled;
 * - "tag" decorators, which wrap a section or element in a tag with an id
 *   and a "hide" class for the page scripts to show and hide, become the id
 *   and hidden attribute of the section, the row or a wrapper in the group;
 * - the client-side rules are passed as data, for rv-admin-form.js;
 * - custom and plugin elements are rendered with their Twig template, which
 *   must exist: Smarty templates are never used.
 */
final class TwigFormPresenter implements FormPresenter
{
    /** Width classes for the legacy size classes */
    private const SIZE_CLASSES = [
        'x-small' => 'w-20',
        'small' => 'w-36',
        'medium' => 'w-64',
        'large' => 'w-96 max-w-full',
        'x-large' => 'w-full max-w-2xl',
    ];

    /** @var array<string, mixed> */
    private array $data = [];

    public function present(\OA_Admin_UI_Component_Form $form): array
    {
        $this->data = $data = $form->serialize();

        $sections = [];
        foreach ($data['sections'] ?? [] as $section) {
            $sectionAttributes = [];
            $decorators = $this->decorators($section['decorators'] ?? null, $sectionAttributes, $sectionAttributes);
            $sections[] = [
                'type' => 'controls' === ($section['type'] ?? '') ? 'controls' : 'header',
                'name' => $section['name'] ?? '',
                'title' => $section['header'] ?? '',
                'attributes' => $sectionAttributes,
                'decorators' => $decorators['list'] ?? [],
                'elements' => $this->elements($section['elements'] ?? [], false),
            ];
        }

        return [
            'id' => $data['id'],
            'attributes' => $this->formAttributes((string) ($data['attributes'] ?? '')),
            'hidden' => $data['hidden'] ?? '',
            'frozen' => !empty($data['frozen']),
            'has_required' => !empty($data['hasRequiredFields']),
            'has_errors' => !empty($data['errors']),
            // The session token is no longer valid (see OA_Admin_UI_Component_Form):
            // QuickForm keeps the values entered, but leaves the error of the hidden
            // field out of $data['errors']
            'expired' => '' !== (string) $form->getElementError('token'),
            'rules' => $form->getClientValidationRules(),
            'elements' => $this->elements($data['elements'] ?? [], false),
            'sections' => $sections,
        ];
    }

    /**
     * The <form> attributes, without QuickForm's own onsubmit validator
     * and the legacy "flat" class.
     *
     * @return array<string, string>
     */
    private function formAttributes(string $html): array
    {
        $attributes = [];
        foreach ($this->parseTag('<form ' . $html . '></form>', 'form') as $name => $value) {
            if (str_starts_with($name, 'on') || 'class' === $name) {
                continue;
            }
            $attributes[$name] = $value;
        }

        return $attributes;
    }

    /**
     * @param list<array<string, mixed>> $elements
     *
     * @return list<array<string, mixed>>
     */
    private function elements(array $elements, bool $inGroup): array
    {
        return array_map(fn (array $el) => $this->element($el, $inGroup), $elements);
    }

    /**
     * @param array<string, mixed> $el
     *
     * @return array<string, mixed>
     */
    private function element(array $el, bool $inGroup): array
    {
        $type = $el['type'] ?? 'text';
        $rowAttributes = [];
        $wrapAttributes = [];
        // Outside groups the element is a row of its own: a wrapping tag's attributes go to the row
        if ($inGroup) {
            $decorators = $this->decorators($el['decorators'] ?? null, $rowAttributes, $wrapAttributes);
        } else {
            $decorators = $this->decorators($el['decorators'] ?? null, $rowAttributes, $rowAttributes);
        }

        $view = [
            'type' => $type,
            'kind' => $this->kindOf($type),
            'name' => $el['name'] ?? '',
            'id' => $el['attributes']['id'] ?? $el['id'] ?? $el['name'] ?? null,
            'label' => $el['label'] ?? '',
            'label_after' => 'after' === ($el['labelPlacement'] ?? null),
            'required' => !empty($el['required']),
            'error' => $el['error'] ?? null,
            'frozen' => !empty($el['frozen']),
            'prefix' => $el['prefix'] ?? null,
            'suffix' => $el['suffix'] ?? null,
            'decorators' => $decorators,
            'row_attributes' => $rowAttributes,
            'wrap_attributes' => $wrapAttributes,
            'html' => $el['html'] ?? '',
        ];

        switch ($view['kind']) {
            case 'input':
            case 'textarea':
            case 'select':
            case 'button':
                $view['attributes'] = $this->attributes($el, $type, $inGroup);
                $view['id'] = $view['attributes']['id'];
                break;

            case 'choice':
                $view = $this->choice($view, $el);
                break;

            case 'group':
                $view['separator'] = $el['separator'] ?? null;
                $view['elements'] = $this->elements($el['elements'] ?? [], true);
                break;

            case 'custom':
                $view['html'] = $this->renderCustom($el);
                break;
        }

        if ('textarea' === $view['kind']) {
            $view['value'] = (string) ($el['value'] ?? '');
        }

        if ('select' === $view['kind']) {
            $view['options'] = $el['options'] ?? [];
            $view['selected'] = array_map(strval(...), (array) ($el['value'] ?? []));
        }

        return $view;
    }

    /**
     * Checkboxes and radios: QuickForm's markup is a hidden input (for
     * advcheckbox), the control and a <label>. The control is rebuilt with
     * the layout's classes; a frozen one keeps QuickForm's markup.
     *
     * @param array<string, mixed> $view
     * @param array<string, mixed> $el
     *
     * @return array<string, mixed>
     */
    private function choice(array $view, array $el): array
    {
        $doc = $this->loadHtml((string) ($el['html'] ?? ''));
        $control = null;
        $hidden = '';
        foreach ($doc->getElementsByTagName('input') as $input) {
            $inputType = strtolower($input->getAttribute('type'));
            if ('hidden' === $inputType) {
                $hidden .= $doc->saveHTML($input);
            } elseif (null === $control && in_array($inputType, ['checkbox', 'radio'], true)) {
                $control = $input;
            }
        }

        if (null === $control || !empty($el['frozen'])) {
            $view['kind'] = 'raw';

            return $view;
        }

        $attributes = [];
        foreach ($control->attributes as $attribute) {
            if (!str_starts_with($attribute->name, 'on')) {
                $attributes[$attribute->name] = $attribute->value;
            }
        }
        $isRadio = 'radio' === strtolower($control->getAttribute('type'));
        $attributes['id'] = ($attributes['id'] ?? '') ?: (string) ($el['id'] ?? $view['name']);
        $attributes['class'] = trim(($attributes['class'] ?? '') . ($isRadio ? ' radio radio-sm' : ' checkbox checkbox-sm'));

        $text = '';
        foreach ($doc->getElementsByTagName('label') as $label) {
            foreach ($label->childNodes as $child) {
                // The legacy type icons (<img src=".../icon-*.gif">) belong to the old look
                if (XML_ELEMENT_NODE === $child->nodeType && 'img' === strtolower($child->nodeName)) {
                    continue;
                }
                $text .= $doc->saveHTML($child);
            }
            break;
        }
        $plain = trim(str_replace("\u{a0}", ' ', html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8')));

        $view['id'] = $attributes['id'];
        $view['attributes'] = $attributes;
        $view['text'] = '' === $plain ? '' : trim(preg_replace('/^(\s|&nbsp;|\x{a0})+/u', '', $text));
        $view['hidden_inputs'] = $hidden;

        return $view;
    }

    /**
     * Decorators: "process" decorators that add attributes to the legacy
     * table rows and "tag" decorators that wrap the element both become
     * attributes, the first of the row, the second of the row or of a
     * wrapper (see element()); any other stays in the list, for the
     * form_decorate filter.
     *
     * @param array{prepend?: string, append?: string, list?: list<\OA_Admin_UI_Decorator>}|null $decorators
     * @param array<string, string> $rowAttributes
     * @param array<string, string> $wrapAttributes
     *
     * @return array{list?: list<\OA_Admin_UI_Decorator>}|null
     */
    private function decorators(?array $decorators, array &$rowAttributes, array &$wrapAttributes): ?array
    {
        $list = [];
        foreach ($decorators['list'] ?? [] as $decorator) {
            if ($decorator instanceof \OA_Admin_UI_ProcessingDecorator && 'tr' === $decorator->getTagName() && empty($decorator->getRegexp())) {
                $attributes = $decorator->getAddAttributes();
                array_walk($attributes, static function (&$value) {
                    $value = str_replace('{numCall}', '1', (string) $value);
                });
                $rowAttributes = $this->mergeAttributes($rowAttributes, $attributes);
            } elseif ($decorator instanceof \OA_Admin_UI_HTMLTagDecorator) {
                $wrapAttributes = $this->mergeAttributes($wrapAttributes, $decorator->getAttributes());
            } else {
                $list[] = $decorator;
            }
        }

        return $list !== [] ? ['list' => $list] : null;
    }

    /**
     * The legacy "hide" class and "display:none" style become the hidden
     * attribute, which the page modules toggle.
     *
     * @param array<string, string> $attributes
     * @param array<string, mixed> $add
     *
     * @return array<string, string>
     */
    private function mergeAttributes(array $attributes, array $add): array
    {
        foreach ($add as $name => $value) {
            $value = trim((string) $value);
            if ('class' === $name) {
                $classes = preg_split('/\s+/', $value, -1, PREG_SPLIT_NO_EMPTY) ?: [];
                if (in_array('hide', $classes, true)) {
                    $attributes['hidden'] = 'hidden';
                }
                $value = implode(' ', array_diff($classes, ['hide']));
                if ('' !== $value) {
                    $attributes['class'] = trim(($attributes['class'] ?? '') . ' ' . $value);
                }
            } elseif ('style' === $name) {
                if (preg_match('/display\s*:\s*none/i', $value)) {
                    $attributes['hidden'] = 'hidden';
                }
            } elseif ('' !== $value) {
                $attributes[$name] = $value;
            }
        }

        return $attributes;
    }

    private function kindOf(string $type): string
    {
        return match ($type) {
            'text', 'password', 'file', 'date' => 'input',
            'textarea' => 'textarea',
            'select' => 'select',
            'submit', 'button', 'reset' => 'button',
            'checkbox', 'advcheckbox', 'radio' => 'choice',
            'group' => 'group',
            'static' => 'static',
            'html' => 'html',
            'hidden' => 'hidden',
            'break' => 'break',
            'custom', 'plugin-custom', 'script', 'plugin-script' => 'custom',
            // hierselect, autocomplete, …: QuickForm's own markup
            default => 'raw',
        };
    }

    /**
     * Same rules as OA_Admin_Template::_function_form_input_attributes(), with
     * the legacy size classes turned into widths and without the inline
     * event handlers.
     *
     * @param array<string, mixed> $el
     *
     * @return array<string, string>
     */
    private function attributes(array $el, string $type, bool $inGroup): array
    {
        $attributes = array_filter(
            $el['attributes'] ?? [],
            static fn ($name) => !str_starts_with((string) $name, 'on'),
            ARRAY_FILTER_USE_KEY,
        );
        $attributes['id'] = empty($attributes['id']) ? ($attributes['name'] ?? $el['name'] ?? '') : $attributes['id'];

        $legacyClasses = preg_split('/\s+/', trim((string) ($attributes['class'] ?? '')), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $size = current(array_intersect($legacyClasses, array_keys(self::SIZE_CLASSES))) ?: null;
        // The legacy classes style the old layout only
        $classes = array_values(array_diff($legacyClasses, array_keys(self::SIZE_CLASSES), ['flat', 'submit', 'button']));

        $kind = $this->kindOf($type);
        if ('button' === $kind) {
            $classes[] = 'submit' === $type ? 'btn btn-primary' : 'btn';
        } elseif ('file' === $type) {
            $classes[] = 'file-input w-full max-w-md';
            unset($attributes['style'], $attributes['size']);
        } else {
            $classes[] = match ($kind) {
                'select' => 'select',
                'textarea' => 'textarea',
                default => 'input',
            };
            if (null === $size && isset($attributes['size']) && 'input' === $kind) {
                $chars = (int) $attributes['size'];
                $size = $chars <= 4 ? 'x-small' : ($chars <= 12 ? 'small' : 'medium');
            }
            $classes[] = match (true) {
                null !== $size => self::SIZE_CLASSES[$size],
                'textarea' === $kind => 'w-full max-w-2xl',
                'select' === $kind => 'w-auto max-w-full',
                // Groups put several controls on one line
                $inGroup => 'w-36',
                default => 'w-full max-w-md',
            };
            // Widths come from the classes
            unset($attributes['style']);
        }

        if (!empty($el['frozen'])) {
            // Legacy forms disable frozen controls, so their value is never
            // submitted. Text fields are read-only instead, to keep the value
            // readable and copyable, and lose their name, so that they are
            // still left out of the submission.
            if ('input' === $kind || 'textarea' === $type) {
                $attributes['readonly'] = 'readonly';
                unset($attributes['name']);
            } else {
                $attributes['disabled'] = 'disabled';
            }
            $classes[] = 'bg-base-200';
        }

        if ('textarea' === $type) {
            $attributes['wrap'] = 'off';
            $attributes['dir'] = 'ltr';
            unset($attributes['value']);
        }

        if ('select' === $type || 'file' === $type) {
            unset($attributes['value']);
        }

        if (!empty($el['error'])) {
            $attributes['aria-invalid'] = 'true';
        }

        $attributes['class'] = implode(' ', array_unique($classes));

        return array_map(strval(...), array_filter($attributes, fn ($v) => null !== $v && false !== $v));
    }

    /**
     * Renders custom and plugin elements with their Twig template:
     *
     *   custom:        lib/templates/twig/form/custom-{templateId}.html.twig
     *   script:        lib/templates/twig/form/script-{name}.html.twig
     *   plugin-custom: @{plugin}/{templateId}.html.twig
     *   plugin-script: @{plugin}/{name}.html.twig
     *
     * with "elem" (the element), "form" and, for plugins, "plugin" and
     * "plugin_web_path".
     *
     * @param array<string, mixed> $el
     */
    private function renderCustom(array $el): string
    {
        $type = $el['type'];
        $plugin = (string) ($el['plugin'] ?? '');

        $name = match ($type) {
            'custom' => 'form/custom-' . $el['templateId'] . '.html.twig',
            'script' => 'form/script-' . $el['name'] . '.html.twig',
            'plugin-custom' => '@' . $plugin . '/' . $el['templateId'] . '.html.twig',
            'plugin-script' => '@' . $plugin . '/' . $el['name'] . '.html.twig',
        };

        $twig = \RV\Admin\Template::getEnvironment();
        if (!$twig->getLoader()->exists($name)) {
            throw new \RuntimeException("Form element template {$name} not found: elements of forms in the Twig layout need a Twig template");
        }

        return $twig->render($name, [
            'elem' => $el,
            'form' => $this->data,
            'plugin' => $plugin,
            'plugin_web_path' => '' === $plugin ? null : \MAX::constructURL(MAX_URL_ADMIN, 'plugins/' . $plugin),
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function parseTag(string $html, string $tag): array
    {
        $element = $this->loadHtml($html)->getElementsByTagName($tag)->item(0);
        $attributes = [];
        foreach ($element?->attributes ?? [] as $attribute) {
            $attributes[$attribute->name] = $attribute->value;
        }

        return $attributes;
    }

    private function loadHtml(string $html): \DOMDocument
    {
        $doc = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"?><body>' . $html . '</body>', LIBXML_NOERROR | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return $doc;
    }
}
