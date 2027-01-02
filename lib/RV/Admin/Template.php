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

namespace RV\Admin;

use Twig\Environment;

/**
 * Twig-based replacement for OA_Admin_Template, used by pages built on the
 * new admin layout (see RV\Admin\UI\Layout).
 *
 * The API mirrors OA_Admin_Template (assign() / display()) so that porting a
 * page is mostly a matter of swapping the class and the template file.
 */
class Template
{
    private array $vars = [];

    private ?array $pageView = null;

    public function __construct(
        // Public: authentication plugins read it in setTemplateVariables()
        public readonly string $templateName,
        private ?Environment $twig = null,
    ) {
    }

    public static function getEnvironment(): Environment
    {
        return \RV_getContainer()->get('twig');
    }

    /**
     * @param string|array<string, mixed> $name
     */
    public function assign(string|array $name, mixed $value = null): static
    {
        if (is_array($name)) {
            $this->vars = array_merge($this->vars, $name);
        } else {
            $this->vars[$name] = $value;
        }

        return $this;
    }

    /**
     * Assigns an HTML_QuickForm based form, prepared by the presenter for this kind of template.
     */
    public function assignForm(string $name, \OA_Admin_UI_Component_Form $form): static
    {
        return $this->assign($name, UI\Form\FormPresenterFactory::forTemplate($this)->present($form));
    }

    public function getTemplateVars(?string $name = null): mixed
    {
        return null === $name ? $this->vars : ($this->vars[$name] ?? null);
    }

    /**
     * Twig counterpart of OX_Admin_UI_ViewHooks::registerPageView(): the
     * beforePageContent/afterPageContent listeners run when the template is
     * rendered and their output is available as view_before_content and
     * view_after_content.
     */
    public function registerPageView(string $pageId, mixed $pageData = null): static
    {
        $this->pageView = [$pageId, $pageData];

        return $this;
    }

    public function render(): string
    {
        $twig = $this->twig ??= self::getEnvironment();

        $hooks = ['view_before_content' => '', 'view_after_content' => ''];
        if (null !== $this->pageView) {
            [$pageId, $pageData] = $this->pageView;
            $oTpl = $this;
            $hooks['view_before_content'] = (string) \OX_Admin_UI_Hooks::beforePageContent($pageId, $pageData, $oTpl);
            $hooks['view_after_content'] = (string) \OX_Admin_UI_Hooks::afterPageContent($pageId, $pageData, $oTpl);
        }

        return $twig->render($this->templateName, $this->getGlobals() + $hooks + $this->vars);
    }

    public function display(): void
    {
        echo $this->render();
    }

    /**
     * Values every admin template can rely on, like the ones OA_Admin_Template assigns.
     */
    private function getGlobals(): array
    {
        return [
            'text_direction' => $GLOBALS['phpAds_TextDirection'] ?? 'ltr',
            'language' => $GLOBALS['_MAX']['PREF']['language'] ?? 'en',
            'product_name' => PRODUCT_NAME,
            'version' => VERSION,
            'page_head' => UI\Layout::getPageHead(),
            // Picked in the user menu (rv-admin.js), per browser; none follows the system
            'theme' => in_array($_COOKIE['rv_theme'] ?? null, ['light', 'dark'], true) ? $_COOKIE['rv_theme'] : null,
        ];
    }
}
