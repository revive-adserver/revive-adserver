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

namespace RV\Admin\UI;

use RV\Admin\Template;

/**
 * Page header/footer for pages built on the new Twig admin layout.
 *
 * This is the new-layout counterpart of OA_Admin_UI::showHeader()/showFooter().
 * A ported page calls:
 *
 *     Layout::showHeader($ID, $oHeaderModel);
 *     (new Template('some-page.html.twig'))->assign(...)->display();
 *     Layout::showFooter();
 *
 * Twig pages load only the new stylesheet (built from scripts/admin-css) and
 * the new scripts (assets/js/rv-admin*.js), never the legacy CSS, JavaScript
 * or Smarty templates.
 *
 * Pages that are not ported, third party plugins' ones included, still call
 * phpAds_PageHeader() and phpAds_PageFooter(): those draw this layout too,
 * through showLegacyHeader(), which prints the page head their content lacks
 * and wraps the content in an "rv-legacy" element, styled for the legacy
 * markup. Only on those pages the legacy scripts are loaded, before the
 * content, as the inline scripts of the legacy templates expect.
 *
 * The layout is rendered once by showHeader() and split at the content area:
 * the first half is printed straight away and the second half is kept for
 * showFooter(). The navigation, account switcher, messages and maintenance
 * hooks are built from the same sources the legacy layout uses.
 */
final class Layout
{
    public const LAYOUT_APP = 'layout/app.html.twig';
    public const LAYOUT_MINIMAL = 'layout/minimal.html.twig';
    public const LAYOUT_INSTALL = 'layout/install.html.twig';

    /** Page content kinds, for MAX_showPageHeader() and the MAX_displayNavigation*() helpers */
    public const CONTENT_TWIG = 'twig';

    /** Content printed by a page not ported yet, see showLegacyHeader() */
    public const CONTENT_LEGACY = 'legacy';

    private const CONTENT_MARKER = '<!--rv:layout:content-->';

    /** Where showFooter() prints the custom footer, which runs after the content */
    private const FOOTER_MARKER = '<!--rv:layout:footer-->';

    /** The main menu sections shown in the user menu (see splitUserMenuTabs()):
        the user log is "userlog" for the administrator, with the audit trail
        and the maintenance log, "userlog-index" for the other accounts */
    private const USER_MENU_SECTIONS = ['account-index', 'userlog', 'userlog-index', 'configuration'];

    /** How long the confirmations queued without a timeout are shown, in milliseconds */
    private const CONFIRMATION_TIMEOUT = 8000;

    private static ?string $footer = null;

    private static ?array $pageHead = null;

    private static bool $legacy = false;

    /**
     * Map of the legacy breadcrumb CSS classes to the layout icon names.
     */
    private const ENTITY_ICONS = [
        'iconAdvertiser' => 'advertiser',
        'iconCampaign' => 'campaign',
        'ban' => 'banner',
        'track' => 'tracker',
        'webs' => 'website',
        'zone' => 'zone',
        'chan' => 'rules',
        'agen' => 'users',
        'day' => 'calendar',
    ];

    public static function showHeader(
        int|string|null $ID = null,
        ?\OA_Admin_UI_Model_PageHeaderModel $oHeaderModel = null,
        bool $showSidebar = true,
        bool $showMainNavigation = true,
    ): void {
        $conf = $GLOBALS['_MAX']['CONF'];
        $oUI = \OA_Admin_UI::getInstance();

        $ID = \OA_Admin_UI::getID($ID);
        $oUI->setCurrentId($ID);

        if (!defined('phpAds_installing')) {
            \OX_Admin_UI_Hooks::beforePageHeader($ID, $oUI->getLinkParams(), $oHeaderModel);
        }

        // The installer (install.php) has no navigation either, nor a user
        $isInstalling = defined('phpAds_installing');
        $isStandalone = $isInstalling || in_array($ID, [phpAds_Login, phpAds_Error, phpAds_PasswordRecovery, phpAds_UIDisabled], true);
        $pageTitle = empty($conf['ui']['applicationName']) ? PRODUCT_NAME : $conf['ui']['applicationName'];
        if ($isInstalling && $oHeaderModel?->getTitle()) {
            $pageTitle .= ' - ' . $oHeaderModel->getTitle();
        }
        $oCurrentSection = null;
        $nav = ['main' => [], 'user' => [], 'left' => [], 'left_sub' => [], 'section' => []];

        if (!$isStandalone) {
            $oMenu = \OA_Admin_Menu::singleton();
            $oCurrentSection = $oMenu->get($ID);

            $oUI->redirectSectionToCorrectUrlIfOldUrlDetected($oCurrentSection);

            if (null === $oCurrentSection) {
                phpAds_Die($GLOBALS['strErrorOccurred'], 'Menu system error: <strong>' . \OA_Permission::getAccountType(true) . '::' . htmlspecialchars($ID) . '</strong> not found for the current user: you might not have sufficient permission to view this page.');
            }

            $oHeaderModel ??= new \OA_Admin_UI_Model_PageHeaderModel($oCurrentSection->getName());
            $pageTitle .= ' - ' . ($oHeaderModel->getTitle() ?: $oCurrentSection->getName());

            $oUI->_compileMainNavigationTabBar($oCurrentSection, $oMenu, $nav['main']);
            [$nav['main'], $nav['user']] = self::splitUserMenuTabs($nav['main'], $oMenu, $oUI);
            $oUI->_compileLeftMenuNavigation($oCurrentSection, $oMenu, $nav['left']);
            $oUI->_compileLeftSubMenuNavigation($oCurrentSection, $oMenu, $nav['left_sub']);
            $oUI->_compileSectionTabBar($oCurrentSection, $oMenu, $nav['section']);

            self::$pageHead = self::buildPageHead($oHeaderModel) + [
                'section_tabs' => $nav['section'],
                'tools' => self::buildTools($oUI->aTools),
                'shortcuts' => array_map(self::buildTool(...), $oUI->aShortcuts),
                // Extra markup for the head, like the banner preview (MAX_displayNavigationBanner())
                'extra' => (string) ($GLOBALS['phpAds_breadcrumbs_extra'] ?? ''),
            ];
        }

        // Messages that stay until closed (no timeout), like warnings, are shown in the
        // page head, under the tabs; the others, confirmations included, pop up and go away.
        // Standalone pages (login, password recovery, errors) show none: the queue
        // is left for the next page of the logged in layout
        $messages = $isStandalone ? ['queue' => [], 'notifications' => []] : self::popMessages($oUI);
        if (null !== self::$pageHead) {
            [$lasting, $messages['queue']] = self::splitByTimeout($messages['queue']);
            self::$pageHead['notices'] = $lasting;
        }

        $tpl = new Template($isInstalling ? self::LAYOUT_INSTALL : ($isStandalone ? self::LAYOUT_MINIMAL : self::LAYOUT_APP));
        $tpl->assign([
            'content_marker' => self::CONTENT_MARKER,
            // The files of the User Interface settings, as in OA_Admin_UI's layout, but not
            // in the installer: one that no longer works must not prevent an upgrade
            'custom_header' => $isInstalling ? '' : insert_OA_Admin_UI_CustomHeader(),
            'footer_marker' => self::FOOTER_MARKER,
            'page_title' => $pageTitle,
            'header_model' => $oHeaderModel,
            'nav' => $nav,
            'show_sidebar' => $showSidebar && !$isStandalone && [] !== $nav['left'],
            // Kept per browser, as the theme: see rv-admin.js
            'sidebar_collapsed' => 'collapsed' === ($_COOKIE['rv_sidebar'] ?? null),
            'show_main_navigation' => $showMainNavigation,
            'branding' => self::getBranding($conf['ui']),
            // The login page greets with the brand: "Welcome to" above the logo or name
            'welcome' => $isStandalone && defined('phpAds_Login') && $ID === phpAds_Login,
            'user' => self::getUser($ID, $oCurrentSection, $isStandalone),
            'messages' => $messages,
            'scripts' => self::getScripts($oUI),
        ]);

        [$header, self::$footer] = explode(self::CONTENT_MARKER, $tpl->render(), 2) + [1 => ''];

        if (!empty($conf['ui']['gzipCompression']) && !ini_get('zlib.output_compression') && function_exists('ob_gzhandler')) {
            if (false === ob_get_contents() && '' === session_id()) {
                ob_start('ob_gzhandler');
            }
        }

        global $phpAds_CharSet;
        header('Content-Type: text/html' . (empty($phpAds_CharSet) ? '' : '; charset=' . $phpAds_CharSet));

        echo $header;

        if (!defined('phpAds_installing')) {
            \OX_Admin_UI_Hooks::afterPageHeader($ID);
        }
    }

    /**
     * The header for content that is not a Twig template: the output of a page
     * that is not ported yet, which still calls phpAds_PageHeader(), legacy
     * Smarty templates included. The page head (title, tabs, actions) is
     * printed here, as the content lacks it, and the content is wrapped in an
     * "rv-legacy" element, closed by showFooter().
     */
    public static function showLegacyHeader(
        int|string|null $ID = null,
        ?\OA_Admin_UI_Model_PageHeaderModel $oHeaderModel = null,
        bool $showSidebar = true,
        bool $showMainNavigation = true,
    ): void {
        self::$legacy = true;
        self::showHeader($ID, $oHeaderModel, $showSidebar, $showMainNavigation);

        (new Template('layout/legacy-content.html.twig'))->display();
    }

    /**
     * Whether the page is being drawn in this layout: between showHeader()
     * and showFooter(). Shared renderers (e.g. OA_Admin_Option::show())
     * use it to pick their Twig or legacy markup.
     */
    public static function isActive(): bool
    {
        return null !== self::$footer;
    }

    public static function showFooter(): void
    {
        global $session;

        if (self::$legacy && null !== self::$footer) {
            echo '</div>';
        }
        $footer = self::$footer ?? '';
        if (str_contains($footer, self::FOOTER_MARKER)) {
            $footer = str_replace(self::FOOTER_MARKER, insert_OA_Admin_UI_CustomFooter(), $footer);
        }
        echo $footer;
        self::$footer = null;
        self::$legacy = false;

        // Clean up MPE session variable, as OA_Admin_UI::showFooter() does
        if (!empty($session['RUN_MPE']) && true === $session['RUN_MPE']) {
            unset($session['RUN_MPE']);
            phpAds_SessionDataStore();
        }

        $conf = $GLOBALS['_MAX']['CONF'];
        if (!empty($conf['ui']['gzipCompression']) && !ini_get('zlib.output_compression') && function_exists('ob_gzhandler')) {
            ob_end_flush();
        }
    }

    /**
     * The page heading built by showHeader(), for content templates (see
     * partials/page_head.html.twig). Null before showHeader() or on
     * standalone pages.
     */
    public static function getPageHead(): ?array
    {
        return self::$pageHead;
    }

    /**
     * Turns the legacy page header model into plain data: title, the
     * "of advertiser X" target and the entity breadcrumbs. Each breadcrumb
     * with an entity map gets switcher links which, like the legacy
     * navigator (ox.navigator.js), reload the current page with the parent
     * ids plus the chosen one.
     */
    private static function buildPageHead(\OA_Admin_UI_Model_PageHeaderModel $oHeaderModel): array
    {
        $page = basename((string) $_SERVER['SCRIPT_NAME']);
        $crumbs = [];
        $params = [];

        foreach ($oHeaderModel->getEntityBreadcrumbs() ?? [] as $oSegment) {
            $htmlName = $oSegment->getHtmlName();
            $entities = [];

            if ($htmlName) {
                foreach ($oSegment->getEntityMap() ?? [] as $id => $aEntity) {
                    $entities[] = [
                        'id' => $id,
                        'name' => $aEntity['name'] ?? '',
                        'url' => $page . '?' . http_build_query($params + [$htmlName => $id]),
                        'current' => (string) $id === (string) $oSegment->getEntityId(),
                    ];
                }
                $params[$htmlName] = $oSegment->getEntityId();
            }

            $crumbs[] = [
                'label' => $oSegment->getEntityLabel(),
                'name' => $oSegment->getEntityName(),
                'url' => $oSegment->getUrl() ?: null,
                'icon' => self::ENTITY_ICONS[$oSegment->getCssClass()] ?? 'dot',
                'entities' => $entities,
            ];
        }

        return [
            'icon' => self::headerIcon((string) $oHeaderModel->getIconClass()),
            'problem' => $oHeaderModel->getProblem(),
            'title' => (string) $oHeaderModel->getTitle(),
            'type' => $oHeaderModel->getPageType(),
            'entity_name' => $oHeaderModel->getEntityName(),
            'crumbs' => $crumbs,
        ];
    }

    /**
     * Layout icon for the legacy header icon classes (iconAdvertiserLarge, iconCampaignAddLarge, …).
     */
    private static function headerIcon(string $class): ?string
    {
        $entity = strtolower((string) preg_replace('/^icon|(Add)?Large$/', '', $class));

        return match (rtrim($entity, 's')) {
            'advertiser' => 'advertiser',
            'campaign' => 'campaign',
            'banner' => 'banner',
            'tracker' => 'tracker',
            'website' => 'website',
            'zone' => 'zone',
            'targetingchannel' => 'rules',
            'manager' => 'users',
            'statistic' => 'stats',
            default => null,
        };
    }

    /**
     * The page tools, with destructive ones (Delete) last, after a separator.
     *
     * @param list<array<string, mixed>> $aTools
     *
     * @return list<array<string, mixed>>
     */
    private static function buildTools(array $aTools): array
    {
        $aTools = array_map(self::buildTool(...), $aTools);

        return [
            ...array_filter($aTools, static fn (array $t) => !$t['danger']),
            ...array_filter($aTools, static fn (array $t) => $t['danger']),
        ];
    }

    /**
     * A page tool or shortcut (OA_Admin_UI::addPageLinkTool(), addPageFormTool(),
     * addPageShortcut()) with the layout icon matching its legacy icon class.
     *
     * @param array<string, mixed> $aTool
     *
     * @return array<string, mixed>
     */
    private static function buildTool(array $aTool): array
    {
        $class = (string) ($aTool['iconClass'] ?? '');

        $aTool['icon'] = match (true) {
            str_ends_with($class, 'Add') => 'plus',
            str_ends_with($class, 'Duplicate') => 'copy',
            str_ends_with($class, 'Move') => 'move',
            'iconDelete' === $class => 'trash',
            'iconBack' === $class => 'prev',
            'iconStatistics' === $class => 'stats',
            'iconEdit' === $class => 'edit',
            'iconZoom' === $class => 'search',
            str_starts_with($class, 'iconCampaign') => 'campaign',
            str_starts_with($class, 'iconBanner') => 'banner',
            str_starts_with($class, 'iconZone') => 'zone',
            default => 'dot',
        };
        $aTool['danger'] = 'iconDelete' === $class;

        if ('form' === ($aTool['type'] ?? null)) {
            $aTool['form'] = self::parseFormTool((string) $aTool['form']);
        }

        return $aTool;
    }

    /**
     * The "Move to" and "Apply to" page tools come as legacy form markup (a
     * select and an image button, see MAX_displayNavigation*()). The layout
     * renders its own form from their data: action, hidden fields, the select
     * and the name of the submit button, if any.
     *
     * @return array{action: string, hidden: array<string, string>, select: ?array{name: string, options: list<array{value: string, label: string}>}, submit: ?string}
     */
    private static function parseFormTool(string $html): array
    {
        $dom = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8"?><body>' . $html . '</body>', LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $form = $dom->getElementsByTagName('form')->item(0);
        $data = ['action' => $form?->getAttribute('action') ?? '', 'hidden' => [], 'select' => null, 'submit' => null];

        foreach ($dom->getElementsByTagName('input') as $input) {
            match (strtolower($input->getAttribute('type'))) {
                'hidden' => $data['hidden'][$input->getAttribute('name')] = $input->getAttribute('value'),
                'image', 'submit' => $data['submit'] = $input->getAttribute('name') ?: null,
                default => null,
            };
        }

        $select = $dom->getElementsByTagName('select')->item(0);
        if (null !== $select) {
            $options = [];
            foreach ($select->getElementsByTagName('option') as $option) {
                $options[] = ['value' => $option->getAttribute('value'), 'label' => $option->textContent];
            }
            $data['select'] = ['name' => $select->getAttribute('name'), 'options' => $options];
        }

        return $data;
    }

    /**
     * The branding of the User Interface settings, for the layouts and for
     * the standalone documents that do not use them (e.g. the website tags
     * opened in a new window).
     *
     * @return array<string, string|null>
     */
    public static function getBranding(array $uiConf): array
    {
        $logoUrl = null;
        if (!empty($uiConf['logoFilePath'])) {
            $logoUrl = count(parse_url($uiConf['logoFilePath'])) > 1
                ? $uiConf['logoFilePath']
                : \OX::assetPath('images/' . $uiConf['logoFilePath']);
        }

        return [
            'application_name' => ($uiConf['applicationName'] ?? '') ?: null,
            'logo_url' => $logoUrl,
            // Logos turn white on the dark theme, but a JPEG always has a background: it would be a white box
            'logo_opaque' => 1 === preg_match('/\.jpe?g(?:[?#]|$)/i', (string) $logoUrl),
            'product_name' => PRODUCT_NAME,
        ];
    }

    /**
     * Preferences and Configuration are in the user menu rather than with the
     * main tabs: the pages of their sections are in the left menu as usual
     *
     * @param list<array{id: int|string, icon: ?string, title: string, filename: string, selected: bool}> $tabs
     *
     * @return array{0: list<array{id: int|string, icon: ?string, title: string, filename: string, selected: bool}>, 1: list<array{id: int|string, icon: ?string, title: string, filename: string, selected: bool}>}
     *               The main tabs, and those for the user menu
     */
    private static function splitUserMenuTabs(array $tabs, \OA_Admin_Menu $oMenu, \OA_Admin_UI $oUI): array
    {
        $links = [];
        foreach (self::USER_MENU_SECTIONS as $id) {
            $oSection = $oMenu->get($id, false);
            if (null !== $oSection) {
                // The administrator's audit trail has the same link as the user log
                $links[$oSection->getLink($oUI->getLinkParams())] ??= $id;
            }
        }

        $main = $user = [];
        foreach ($tabs as $tab) {
            if (isset($links[$tab['filename']])) {
                $user[] = ['id' => $links[$tab['filename']]] + $tab;
            } else {
                $main[] = $tab;
            }
        }

        return [$main, $user];
    }

    private static function getUser(int|string $ID, $oCurrentSection, bool $isStandalone): ?array
    {
        if (defined('phpAds_installing') || !\OA_Auth::isLoggedIn()) {
            return null;
        }

        $appConfig = \RV::getAppConfig();

        return [
            'username' => \OA_Permission::getUsername(),
            'account_id' => \OA_Permission::getAccountId(),
            'account_name' => \OA_Permission::getAccountName(),
            'account_type' => \OA_Permission::getAccountType(),
            // The documentation page of the current page
            'help_link' => \OA_Admin_Help::getHelpLink($oCurrentSection),
            'support_link' => ($appConfig['ui']['supportLink'] ?? '') ?: 'http://www.revive-adserver.com/support/',
            'show_search' => !$isStandalone && \OA_Permission::isAccount(OA_ACCOUNT_MANAGER),
            'accounts' => $isStandalone ? null : \OA_Admin_UI_AccountSwitch::getModel(),
        ];
    }

    private static function popMessages(\OA_Admin_UI $oUI): array
    {
        global $session;

        $queue = [];
        if (!empty($session['messageQueue']) && is_array($session['messageQueue'])) {
            $queue = $session['messageQueue'];
            $session['messageQueue'] = [];
            phpAds_SessionDataStore();
        }

        return [
            'queue' => self::limitConfirmations($queue),
            'notifications' => $oUI->getNotificationManager()->getNotifications() ?: [],
        ];
    }

    /**
     * Gives a timeout to the confirmations without one: most pages, and the plugins,
     * queue them to stay until closed.
     *
     * @param list<array{type?: string, timeout?: int|string|null}> $queue
     */
    private static function limitConfirmations(array $queue): array
    {
        return array_map(static function (array $message): array {
            if ('confirm' === ($message['type'] ?? null) && (int) ($message['timeout'] ?? 0) <= 0) {
                $message['timeout'] = self::CONFIRMATION_TIMEOUT;
            }

            return $message;
        }, $queue);
    }

    /**
     * @param list<array{timeout?: int|string}> $queue
     *
     * @return array{0: list<array>, 1: list<array>} The messages without a timeout, and the others
     */
    private static function splitByTimeout(array $queue): array
    {
        $lasting = $fading = [];
        foreach ($queue as $message) {
            if ((int) ($message['timeout'] ?? 0) > 0) {
                $fading[] = $message;
            } else {
                $lasting[] = $message;
            }
        }

        return [$lasting, $fading];
    }

    /**
     * The maintenance hooks of the legacy layout, run by rv-admin.js: the
     * priority engine run after inventory changes,
     * the product update check and alert, the maintenance alert and the
     * security check (legacy: ox.security.js).
     */
    private static function getScripts(\OA_Admin_UI $oUI): array
    {
        global $session;

        $conf = $GLOBALS['_MAX']['CONF'];
        $isAdmin = \OA_Auth::isLoggedIn() && !defined('phpAds_installing') && \OA_Permission::isUserLinkedToAdmin();

        return [
            'run_mpe' => empty($session['RUN_MPE']) ? null
                : \MAX::constructURL(MAX_URL_ADMIN, 'run-mpe.php') . '?mpe_token=' . urlencode(phpAds_SessionGetToken('mpe_token')),
            'product_updates_check' => \OA_Auth::isLoggedIn() && !defined('phpAds_installing')
                && \OA_Permission::isAccount(OA_ACCOUNT_ADMIN)
                && $conf['sync']['checkForUpdates'] && !isset($session['maint_update_js']),
            'maintenance_alert' => $isAdmin && \OA_Dal_Maintenance_UI::alertNeeded(),
            'security_check' => $isAdmin && $oUI->needsSecurityCheck(),
            // Milliseconds before the loading overlay shows, null without one
            'loader_delay' => defined('phpAds_installing') || ($conf['ui']['loaderDelay'] ?? -1) < 0
                ? null : (int) $conf['ui']['loaderDelay'],
            'warning_before_delete' => !empty($GLOBALS['_MAX']['PREF']['ui_novice_user']),
            'legacy' => self::$legacy ? self::getLegacyScripts($oUI) : null,
        ];
    }

    /**
     * A URL of a script or stylesheet added by a legacy page: relative ones
     * are relative to the admin directory.
     */
    private static function adminUrl(string $url): string
    {
        return preg_match('#^(?:[a-z][a-z0-9+.-]*:|/)#i', $url) ? $url : \MAX::constructURL(MAX_URL_ADMIN, $url);
    }

    /**
     * What the legacy layout loads (layout/scripts.html and styles.html) for
     * its content: the settings the legacy scripts read, their bundle, the
     * stylesheets of the legacy widgets (the calendar and the icons: the
     * legacy layout's own, which styled the whole page, are gone) and the
     * scripts and stylesheets added by the page (registerJSFile() and
     * registerStylesheetFile()).
     *
     * @return array<string, mixed>
     */
    private static function getLegacyScripts(\OA_Admin_UI $oUI): array
    {
        $conf = $GLOBALS['_MAX']['CONF'];
        $installing = defined('phpAds_installing');
        $group = $installing ? 'oxp-js-install' : 'oxp-js';
        $cssGroup = ($installing ? 'oxp-css-install-' : 'oxp-css-') . (($GLOBALS['phpAds_TextDirection'] ?? 'ltr') === 'rtl' ? 'rtl' : 'ltr');

        return [
            'validator' => [
                'strFieldContainsErrors' => html_entity_decode($GLOBALS['strFieldContainsErrors']),
                'strFieldFixBeforeContinue1' => html_entity_decode($GLOBALS['strFieldFixBeforeContinue1']),
                'strFieldFixBeforeContinue2' => html_entity_decode($GLOBALS['strFieldFixBeforeContinue2']),
                'strWarningMissing' => html_entity_decode($GLOBALS['strWarningMissing']),
                'strWarningMissingOpening' => html_entity_decode($GLOBALS['strWarningMissingOpening']),
                'strWarningMissingClosing' => html_entity_decode($GLOBALS['strWarningMissingClosing']),
                'strSubmitAnyway' => html_entity_decode($GLOBALS['strSubmitAnyway']),
                'thousandsSeperator' => $GLOBALS['phpAds_ThousandsSeperator'] ?? localeconv()['thousands_sep'] ?: ',',
            ],
            'table' => ['warningBeforeDelete' => !empty($GLOBALS['_MAX']['PREF']['ui_novice_user'])],
            'files' => empty($conf['ui']['combineAssets'])
                ? array_map(static fn (string $file): string => \OX::assetPath() . '/' . $file, $oUI->getJavascriptFiles($group))
                : [\OX::assetPath() . '/min.php?g=' . $group],
            // Relative to the admin directory, as the legacy layout's pages are
            'other_files' => array_map(self::adminUrl(...), $oUI->otherJSFiles),
            'stylesheets' => array_merge(
                empty($conf['ui']['combineAssets'])
                    ? array_map(static fn (string $file): string => \OX::assetPath() . '/' . $file, $oUI->getCssFiles($cssGroup))
                    : [\OX::assetPath() . '/min.php?g=' . $cssGroup],
                array_map(self::adminUrl(...), $oUI->otherCSSFiles),
            ),
        ];
    }
}
