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

namespace RV\Admin\UI\Acl;

use RV\Admin\Template;

/**
 * The delivery rules editor of banner-acl.php and channel-acl.php in the Twig
 * layout (acl/rules.html.twig).
 *
 * The form, field names and post-back actions are the legacy ones, so
 * MAX_AclAdjust(), MAX_AclSave() and the input checks are unchanged.
 *
 * The data of each rule is rendered by the template the plugin names with
 * getTemplate(): one of the shared acl/data-*.html.twig, or its own
 * @{Group}/deliveryLimitations/{Component}.html.twig (www/admin/plugins/{Group}/templates),
 * with:
 *
 * - rule: the initialised plugin (Plugins_DeliveryLimitations);
 * - name: the name of the data field, "acl[n][data]";
 * - id: a prefix for element ids, unique to the rule;
 * - data: the rule data, expanded by the plugin (_expandData());
 * - vars: the plugin's getTemplateVars().
 *
 * Plugins naming no template and keeping the default displayData() (a text
 * input) use acl/data-text.html.twig; plugins with their own displayData() and
 * no Twig template have their legacy HTML shown as it is.
 */
final class AclPresenter
{
    private const BASE_CLASS = \Plugins_DeliveryLimitations::class;

    /**
     * @param array<int, array<string, mixed>> $acls The rules, by execution order
     * @param array<string, int|string> $aParams The entity ids, kept as hidden fields
     * @param bool $adjusting Whether the rules have unsaved changes (an action was posted)
     *
     * @return array<string, mixed>
     */
    public static function present(array $acls, array $aParams, string $page, bool $adjusting): array
    {
        return [
            'action' => $page,
            'hidden' => $aParams,
            'types' => self::types($page),
            'rules' => self::rules($acls, $page),
            'messages' => self::messages($acls, $aParams, $page, $adjusting),
        ];
    }

    /**
     * The rule types allowed on the page, grouped by plugin group (Client, Geo, …)
     *
     * @return list<array{label: string, options: list<array{value: string, label: string}>}>
     */
    private static function types(string $page): array
    {
        $groups = [];
        foreach (\OX_Component::getComponents('deliveryLimitations', null, false) as $type => $plugin) {
            if (!$plugin->isAllowed($page)) {
                continue;
            }
            [$group] = self::typeParts((string) $type);
            $groups[$group][] = ['value' => (string) $type, 'label' => self::shortName($plugin->getName(), $group)];
        }

        $types = [];
        foreach ($groups as $group => $options) {
            $types[] = ['label' => $group, 'options' => $options];
        }

        return $types;
    }

    /**
     * @param array<int, array<string, mixed>> $acls
     *
     * @return list<array<string, mixed>>
     */
    private static function rules(array $acls, string $page): array
    {
        $twig = Template::getEnvironment();
        $rules = [];

        foreach ($acls as $acl) {
            $plugin = \OA_aclGetComponentFromRow($acl);
            if (!$plugin instanceof \Plugins_DeliveryLimitations) {
                continue;
            }
            $plugin->init($acl);
            $plugin->count = count($acls);
            if (!$plugin->isAllowed($page)) {
                continue;
            }

            $order = (int) $plugin->executionorder;
            [$group, $component] = self::typeParts((string) $plugin->type);
            $template = "@{$group}/deliveryLimitations/{$component}.html.twig";

            $rule = [
                'index' => $order,
                'type' => (string) $plugin->type,
                'group' => $group,
                'name' => self::shortName((string) $plugin->displayName, $group),
                'logical' => 'or' === $plugin->logical ? 'or' : 'and',
                'comparison' => (string) $plugin->comparison,
                'operations' => (array) $plugin->aOperations,
                'template' => null,
                'html' => null,
            ];

            if (null !== ($own = $plugin->getTemplate())) {
                $rule['template'] = $own;
            } elseif ($twig->getLoader()->exists($template)) {
                $rule['template'] = $template;
            } elseif (self::BASE_CLASS === (new \ReflectionMethod($plugin, 'displayData'))->getDeclaringClass()->getName()) {
                $rule['template'] = 'acl/data-text.html.twig';
            } else {
                // A plugin without a Twig template: its own markup
                ob_start();
                $plugin->displayData();
                $rule['html'] = (string) ob_get_clean();
            }

            if (null !== $rule['template']) {
                $rule['vars'] = [
                    'rule' => $plugin,
                    'name' => "acl[{$order}][data]",
                    'id' => "acl_{$order}",
                    'data' => $plugin->_expandData($plugin->data),
                    'vars' => $plugin->getTemplateVars(),
                ];
            }

            $rules[] = $rule;
        }

        return $rules;
    }

    /**
     * The messages about the rules, in order of precedence
     *
     * @param array<int, array<string, mixed>> $acls
     * @param array<string, int|string> $aParams
     *
     * @return array{unsaved: bool, db_error: bool, truncation: bool, disagree: bool, errors: list<string>}
     */
    private static function messages(array $acls, array $aParams, string $page, bool $adjusting): array
    {
        global $session;

        $messages = ['unsaved' => false, 'db_error' => false, 'truncation' => false, 'disagree' => false, 'errors' => []];

        if ($adjusting) {
            $messages['unsaved'] = true;
        } elseif (!empty($session['aclsDbError'])) {
            unset($session['aclsDbError']);
            phpAds_SessionDataStore();
            $messages['db_error'] = true;
        } elseif (!empty($session['aclsTruncation'])) {
            unset($session['aclsTruncation']);
            phpAds_SessionDataStore();
            $messages['truncation'] = true;
        } elseif (!\MAX_AclValidate($page, $aParams)) {
            $messages['disagree'] = true;
        }

        $errors = \OX_AclCheckInputsFields($acls, $page);
        if (true !== $errors) {
            $messages['errors'] = array_map(strval(...), $errors);
        }

        return $messages;
    }

    /**
     * Group and component of a rule type, "deliveryLimitations:Client:Browser"
     *
     * @return array{string, string}
     */
    private static function typeParts(string $type): array
    {
        $parts = explode(':', $type);

        return [$parts[1] ?? '', $parts[2] ?? ''];
    }

    /**
     * "Client - Browser" is shown as "Browser" under the "Client" group
     */
    private static function shortName(string $name, string $group): string
    {
        $parts = explode(' - ', $name, 2);

        return 2 === count($parts) && '' !== trim($parts[1]) ? trim($parts[1]) : $name;
    }
}
