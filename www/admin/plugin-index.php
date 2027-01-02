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

// Require the initialisation file
require_once '../../init.php';

// Required files
require_once MAX_PATH . '/www/admin/config.php';
require_once MAX_PATH . '/lib/max/language/Loader.php';
require_once LIB_PATH . '/Admin/Redirect.php';
require_once LIB_PATH . '/Plugin/PluginManager.php';
require_once LIB_PATH . '/Plugin/ComponentGroupManager.php';

// Security check
OA_Permission::enforceAccount(OA_ACCOUNT_ADMIN);

Language_Loader::load('maintenance');

$oPluginManager = new OX_PluginManager();
$oComponentGroupManager = new OX_Plugin_ComponentGroupManager();

$pattern = '/[^a-zA-Z0-9\._-]/';
$action = preg_replace($pattern, '', (string) ($_REQUEST['action'] ?? ''));
$plugin = preg_replace($pattern, '', (string) ($_REQUEST['package'] ?? ''));
$group = preg_replace($pattern, '', (string) ($_REQUEST['group'] ?? ''));
$parent = preg_replace($pattern, '', (string) ($_REQUEST['parent'] ?? ''));

$configLocked = !OA_Admin_Settings::isConfigWritable();

/**
 * The details of a plugin or a group shown by the pages: the metadata of a
 * plugin package is not trusted, e.g. the website must be a web address.
 */
$presentInfo = static function (array $aInfo): array {
    $url = (string) ($aInfo['authorurl'] ?? '');

    return [
        'name' => (string) ($aInfo['name'] ?? ''),
        'title' => (string) (($aInfo['displayname'] ?? '') ?: ($aInfo['name'] ?? '')),
        'description' => (string) ($aInfo['description'] ?? ''),
        'version' => (string) ($aInfo['version'] ?? ''),
        'author' => (string) ($aInfo['author'] ?? ''),
        'email' => filter_var($aInfo['authoremail'] ?? '', FILTER_VALIDATE_EMAIL) ?: '',
        'url' => preg_match('#^https?://[^\s"\'<>]+$#i', $url) ? $url : '',
        // Some licenses are a link: their text is enough
        'license' => trim(strip_tags((string) ($aInfo['license'] ?? ''))),
        'creationdate' => (string) ($aInfo['creationdate'] ?? ''),
        'enabled' => !empty($aInfo['enabled']),
    ];
};

/**
 * The component groups of a list, with the plugin they belong to.
 */
$presentGroups = static function (array $aGroups, string $parent) use ($presentInfo): array {
    $aResult = [];
    foreach ($aGroups as $aGroup) {
        $aResult[] = $presentInfo($aGroup) + [
            'parent' => $parent,
            'extends' => (string) ($aGroup['extends'] ?? ''),
            'status' => empty($aGroup['installed']) ? 'not_installed' : (empty($aGroup['enabled']) ? 'disabled' : 'enabled'),
            'settings' => !empty($aGroup['settings']),
            'preferences' => !empty($aGroup['preferences']),
        ];
    }

    return $aResult;
};

/**
 * A list of plugins or groups by title, as the settings keep them in the
 * order they were installed.
 *
 * @param list<array{title: string, name: string}> $aList
 *
 * @return list<array{title: string, name: string}>
 */
$sortByTitle = static function (array $aList): array {
    usort($aList, static fn (array $a, array $b): int => strnatcasecmp($a['title'], $b['title']) ?: strnatcasecmp($a['name'], $b['name']));

    return $aList;
};

/**
 * The page of a plugin: its details, groups and read me.
 */
$packageView = static function (string $plugin) use ($oPluginManager, $presentInfo, $presentGroups): array {
    $aPackageInfo = $oPluginManager->getPackageInfo($plugin);
    if (!is_array($aPackageInfo) || empty($aPackageInfo['name'])) {
        // Plugins whose package definition is missing (the error says it)
        return [
            'template' => 'plugins/package.html.twig',
            'package' => $presentInfo(['name' => $plugin]),
            'groups' => [],
            'readme' => '',
        ];
    }

    $readme = '';
    if (!empty($aPackageInfo['readme']) && is_readable($aPackageInfo['readme'])) {
        $readme = (string) file_get_contents($aPackageInfo['readme']);
    }

    return [
        'template' => 'plugins/package.html.twig',
        'package' => ['enabled' => !empty($GLOBALS['_MAX']['CONF']['plugins'][$plugin])] + $presentInfo($aPackageInfo),
        'groups' => $presentGroups((array) ($aPackageInfo['contents'] ?? []), $plugin),
        'readme' => $readme,
    ];
};

$aView = null;
$aMessages = [];

if (!$configLocked) {
    if (array_key_exists('install', $_POST)) {
        OA_Permission::checkSessionToken();

        if (array_key_exists('filename', $_FILES)) {
            $oPluginManager->installPackage($_FILES['filename']);
        }
    } elseif (array_key_exists('import', $_POST)) {
        OA_Permission::checkSessionToken();

        if (array_key_exists('filename', $_FILES)) {
            $oPluginManager->installPackageCodeOnly($_FILES['filename']);
        }
    } elseif (array_key_exists('upgrade', $_POST)) {
        OA_Permission::checkSessionToken();

        if (array_key_exists('filename', $_FILES)) {
            $oPluginManager->upgradePackage($_FILES['filename'], $plugin);
            $aView = $packageView($plugin);
        }
    } elseif (array_key_exists('diagnose', $_POST)) {
        OA_Permission::checkSessionToken();

        $oPluginManager->getPackageDiagnostics($plugin);
        if (!count($oPluginManager->aErrors)) {
            $aMessages[] = $GLOBALS['strPluginNoProblems'];
        }
        $aView = $packageView($plugin);
    } elseif (array_key_exists('export', $_POST)) {
        OA_Permission::checkSessionToken();

        require_once LIB_PATH . '/Plugin/PluginExport.php';
        $oExporter = new OX_PluginExport();
        if ($file = $oExporter->exportPlugin($plugin)) {
            $aMessages[] = sprintf($GLOBALS['strPluginExported'], $file);
        }
        $oPluginManager->aErrors = array_merge($oPluginManager->aErrors, (array) $oExporter->aErrors);
        $aView = $packageView($plugin);
    } elseif (array_key_exists('backup', $_POST)) {
        OA_Permission::checkSessionToken();

        require_once LIB_PATH . '/Plugin/PluginExport.php';
        $oExporter = new OX_PluginExport();
        $oExporter->init($plugin);
        $aMessages = array_merge($aMessages, (array) ($oExporter->backupTables($plugin) ?: []));
        $oPluginManager->aErrors = array_merge($oPluginManager->aErrors, (array) $oExporter->aErrors);
        $aView = $packageView($plugin);
    } elseif ('uninstall' === $action) {
        OA_Permission::checkSessionToken();

        $aPackageInfo = $oPluginManager->getPackageInfo($plugin);
        $uninstallReadme = '';
        if (!empty($aPackageInfo['uninstallReadme']) && is_readable($aPackageInfo['uninstallReadme'])) {
            $uninstallReadme = (string) file_get_contents($aPackageInfo['uninstallReadme']);
        }
        $aView = [
            'template' => 'plugins/uninstall.html.twig',
            'package' => $presentInfo(is_array($aPackageInfo) && !empty($aPackageInfo['name']) ? $aPackageInfo : ['name' => $plugin]),
            'readme' => $uninstallReadme,
        ];
    } elseif (array_key_exists('uninstallConfirmed', $_POST)) {
        OA_Permission::checkSessionToken();

        $oPluginManager->uninstallPackage($plugin);
        if (!$oPluginManager->countErrors() && !$oPluginManager->countWarnings()) {
            OX_Admin_Redirect::redirect('plugin-index.php');
        }
    } elseif ('enable' === $action) {
        OA_Permission::checkSessionToken();

        if ($plugin) {
            $oPluginManager->enablePackage($plugin);
        }
        if (!$oPluginManager->countErrors() && !$oPluginManager->countWarnings()) {
            OX_Admin_Redirect::redirect('plugin-index.php');
        }
    } elseif ('disable' === $action) {
        OA_Permission::checkSessionToken();

        if ($plugin) {
            $oPluginManager->disablePackage($plugin);
        } elseif ($group) {
            $oComponentGroupManager->disableComponentGroup($group);
        }
        if (!$oPluginManager->countErrors() && !$oPluginManager->countWarnings()) {
            OX_Admin_Redirect::redirect('plugin-index.php');
        }
    }
}

if ('info' === $action) {
    if ($plugin) {
        if (!isset($GLOBALS['_MAX']['CONF']['plugins'][$plugin])) {
            OX_Admin_Redirect::redirect('plugin-index.php');
        }
        $aView = $packageView($plugin);
    } elseif ($group) {
        $aGroupInfo = $oComponentGroupManager->getComponentGroupInfo($group);
        if (empty($aGroupInfo['name'])) {
            OX_Admin_Redirect::redirect('plugin-index.php?selection=groups');
        }
        $aParentInfo = $parent ? $oPluginManager->getPackageInfo($parent) : null;
        $aView = [
            'template' => 'plugins/group.html.twig',
            'group' => $presentGroups([$aGroupInfo], $parent)[0] + [
                'oxversion' => (string) ($aGroupInfo['oxversion'] ?? ''),
                'schema_name' => (string) ($aGroupInfo['schema_name'] ?? ''),
                'schema_version' => (string) ($aGroupInfo['schema_version'] ?? ''),
            ],
            'components' => array_map(static fn ($aComponent) => [
                'extension' => (string) ($aComponent['extension'] ?? ''),
                'group' => (string) ($aComponent['group'] ?? ''),
                'component' => (string) ($aComponent['component'] ?? ''),
            ], (array) $oComponentGroupManager->getComponentGroupObjectsInfo($aGroupInfo['extends'], $group)),
            'parent' => $parent,
            'parent_title' => (string) (($aParentInfo['displayname'] ?? '') ?: $parent),
        ];
    }
} elseif ('settings' === $action) {
    OX_Admin_Redirect::redirect("plugin-settings.php?group={$group}&parent={$parent}");
} elseif ('preferences' === $action) {
    OX_Admin_Redirect::redirect("plugin-preferences.php?group={$group}&parent={$parent}");
}

if (null === $aView) {
    if ('groups' === ($_REQUEST['selection'] ?? '')) {
        $aView = [
            'template' => 'plugins/groups.html.twig',
            'groups' => $sortByTitle($presentGroups((array) $oComponentGroupManager->getComponentGroupsList(), '')),
        ];
    } else {
        $aPackages = [];
        foreach ((array) $oPluginManager->getPackagesList() as $name => $aPackage) {
            // A locked configuration hides the plugins that can't be enabled
            if (!$configLocked || !empty($aPackage['enabled'])) {
                $aPackages[] = $presentInfo(['name' => $name] + $aPackage);
            }
        }
        $aView = [
            'template' => 'plugins/index.html.twig',
            'packages' => $sortByTitle($aPackages),
        ];
    }
}

/*-------------------------------------------------------*/
/* HTML framework                                        */
/*-------------------------------------------------------*/

// The group pages are in "Component groups", unless reached from a plugin
$sectionId = 'plugins/groups.html.twig' === $aView['template'] || ('plugins/group.html.twig' === $aView['template'] && !$parent)
    ? 'plugin-groups'
    : 'plugin-packages';
\RV\Admin\UI\Layout::showHeader($sectionId, new OA_Admin_UI_Model_PageHeaderModel($GLOBALS['strPlugins']));

$template = $aView['template'];
unset($aView['template']);

(new \RV\Admin\Template($template))
    ->assign($aView + [
        'config_locked' => $configLocked,
        'token' => phpAds_SessionGetToken(),
        'notices' => array_merge(
            array_map(static fn ($text) => ['type' => 'error', 'text' => (string) $text], array_merge(
                $oPluginManager->aErrors,
                $oPluginManager->aWarnings,
                $oComponentGroupManager->aErrors,
                $oComponentGroupManager->aWarnings,
            )),
            array_map(static fn ($text) => ['type' => 'success', 'text' => (string) $text], $aMessages),
        ),
    ])
    ->display();

\RV\Admin\UI\Layout::showFooter();
