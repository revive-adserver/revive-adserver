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

require_once MAX_PATH . '/lib/max/Admin/Invocation.php';

/**
 * MAX_Admin_Invocation_Publisher class is a class for placingInvocationForm(s)
 * and generating invocation codes for publishers
 */
#[AllowDynamicProperties]
class MAX_Admin_Invocation_Publisher extends MAX_Admin_Invocation
{
    /**
     * Set default values for options used by this invocation type
     *
     * @var array Array of $key => $defaultValue
     */
    public $defaultOptionValues = ['comments' => 0];

    /**
     * The website invocation form (affiliate-invocation.php), printed.
     *
     * @param array|string $extra
     * @param bool $zone_invocation
     * @param array|null $aParams
     */
    public function placeInvocationForm($extra = '', $zone_invocation = false, $aParams = null)
    {
        echo (new \RV\Admin\Template('invocation/_website-form.html.twig'))
            ->assign('invocation', $this->presentInvocationForm($extra, $zone_invocation, $aParams))
            ->render();
    }

    /**
     * The website invocation form's data: the tag types to choose from and
     * the options of the chosen one. Its code is shown by
     * affiliate-preview.php, in a window of its own.
     *
     * @param array|string $extra
     * @param bool $zone_invocation
     * @param array|null $aParams
     *
     * @return array<string, mixed>
     */
    public function presentInvocationForm($extra = '', $zone_invocation = false, $aParams = null): array
    {
        $globalVariables = [
            'affiliateid', 'codetype', 'size', 'text', 'dest',
        ];

        $this->zone_invocation = $zone_invocation;
        foreach ($globalVariables as $makeMeGlobal) {
            global ${$makeMeGlobal};
            // also make this variable a class attribute
            // so plugins could have an access to these values and modify them
            $this->$makeMeGlobal = &${$makeMeGlobal};
        }

        $names = [];
        $defaultPublisherPlugin = null;
        foreach (OX_Component::getComponents('invocationTags') as $pluginKey => $invocationType) {
            if ($invocationType instanceof \RV\Extension\InvocationTags\WebsiteInvocationInterface) {
                $names[$pluginKey] = $invocationType->getName();
                if (!empty($invocationType->isWebsiteDefault())) {
                    $defaultPublisherPlugin = $pluginKey;
                }
            }
        }
        $defaultPublisherPlugin ??= array_key_first($names);

        $aForm = [
            'affiliateid' => (int) $this->affiliateid,
            'codetypes' => [],
            'codetype' => '',
            'options' => [],
            'preview_url' => MAX::constructURL(MAX_URL_ADMIN, 'affiliate-preview.php'),
        ];

        if ([] === $names) {
            return $aForm;
        }

        if (count($names) > 1) {
            foreach ($names as $pluginKey => $name) {
                $aForm['codetypes'][] = ['value' => $pluginKey, 'label' => $name];
            }
        }

        if (empty($this->codetype) || !isset($names[$this->codetype])) {
            $this->codetype = $defaultPublisherPlugin;
        }
        $aForm['codetype'] = (string) $this->codetype;

        $invocationTag = OX_Component::factoryByComponentIdentifier($this->codetype);
        if ($invocationTag === false) {
            OA::debug('Error while factory invocationTag plugin');
            exit();
        }
        $invocationTag->setInvocation($this);
        $aForm['options'] = $invocationTag->presentOptions($this);

        return $aForm;
    }

    /**
     * Override the default options since PublisherInvocation options require different defaults
     *
     * @return array An array of options to show for all invocation plugins of this type
     */
    public function getDefaultOptionsList()
    {
        return [
            'comments' => MAX_PLUGINS_INVOCATION_TAGS_STANDARD,
            'https' => MAX_PLUGINS_INVOCATION_TAGS_STANDARD,
        ];
    }
}
