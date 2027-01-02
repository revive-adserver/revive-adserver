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

namespace RV\Upgrade;

require_once MAX_PATH . '/lib/OX/Admin/UI/Install/InstallUtils.php';
require_once LIB_PATH . '/Plugin/PluginManager.php';

/**
 * The jobs of the installer's "jobs" step: the plugins to install, check
 * (migrate) or remove, then the post-upgrade tasks. InstallJobRunner runs
 * them, through install-job.php or the CLI installer.
 *
 * A job is {id, type (plugin or task), name, label, action (plugins only:
 * a PluginInstaller::ACTION_* value)}.
 *
 * @phpstan-type Job array{id: string, type: 'plugin'|'task', name: string, label: string, action?: string}
 */
final class InstallJobs
{
    /** Plugins that are removed by an upgrade */
    private const DEPRECATED_PLUGINS = [
        'openXMarket',
        'openXWorkflow',
        'openXMaxMindGeoIP',
        'openXMaxMindModGeoIP',
        'openX3rdPartyServers',
    ];

    /**
     * @return list<Job>
     */
    public static function all(?\OA_Upgrade $oUpgrade = null): array
    {
        return [...self::plugins(), ...self::postUpgradeTasks($oUpgrade ?? new \OA_Upgrade())];
    }

    /**
     * The plugins: on an upgrade, the installed ones (checked and migrated,
     * or removed when deprecated); then the bundled plugins not installed
     * yet, in their order; then any other package in etc/plugins, installed
     * disabled.
     *
     * @return list<Job>
     */
    public static function plugins(): array
    {
        $jobs = [];

        $packages = [];
        foreach (glob(MAX_PATH . '/etc/plugins/*.zip') ?: [] as $file) {
            $name = basename($file, '.zip');
            if (!str_starts_with($name, '.')) {
                $packages[$name] = self::plugin($name, PluginInstaller::ACTION_INSTALL, $GLOBALS['strPluginTaskChecking']);
            }
        }

        $installed = $GLOBALS['_MAX']['CONF']['plugins'] ?? [];

        $oStatus = \OX_Admin_UI_Install_InstallUtils::getSessionStorage()->get('installStatus');
        if (isset($oStatus) && $oStatus->isUpgrade()) {
            $oPluginManager = new \OX_PluginManager();
            foreach (array_keys($installed) as $name) {
                $aPackageInfo = $oPluginManager->getPackageInfo($name);
                $jobs[] = self::plugin(
                    $name,
                    in_array($name, self::DEPRECATED_PLUGINS, true) ? PluginInstaller::ACTION_REMOVE : PluginInstaller::ACTION_CHECK,
                    $GLOBALS['strPluginTaskChecking'],
                    $aPackageInfo['displayname'] ?? '',
                );
                unset($packages[$name]);
            }
        }

        $aDefaultPlugins = [];
        include MAX_PATH . '/etc/default_plugins.php';
        foreach ($aDefaultPlugins as $aPlugin) {
            if (!array_key_exists($aPlugin['name'], $installed)) {
                $jobs[] = self::plugin($aPlugin['name'], PluginInstaller::ACTION_INSTALL, $GLOBALS['strPluginTaskInstalling']);
                unset($packages[$aPlugin['name']]);
            }
        }

        return [...$jobs, ...array_values($packages)];
    }

    /**
     * @return list<Job>
     */
    public static function postUpgradeTasks(\OA_Upgrade $oUpgrade): array
    {
        return array_map(static fn (string $task): array => [
            'id' => 'task:' . $task,
            'type' => 'task',
            'name' => $task,
            'label' => $GLOBALS['strPostInstallTaskRunning'] . ': ' . $task,
        ], array_values($oUpgrade->getPostUpgradeTasks()));
    }

    /**
     * The name shown for a plugin that still has its OpenX package name.
     */
    public static function displayName(string $pluginName): string
    {
        return match ($pluginName) {
            'openXBannerTypes' => 'Banner Types Plugin',
            'openXDeliveryLimitations' => 'Delivery Rules Plugin',
            'openX3rdPartyServers' => '3rd Party Servers Plugin',
            'openXReports' => 'Reports Plugin',
            'openXDeliveryCacheStore' => 'Banner Delivery Cache Store Plugin',
            'openXInvocationTags' => 'Invocation Tags Plugin',
            'openXDeliveryLog' => 'Banner Delivery Logging Plugin',
            'openXVideoAds' => 'IAB VAST Plugin',
            'reviveMaxMindGeoIP2' => 'MaxMind GeoIP2 Plugin',
            default => $pluginName,
        };
    }

    /**
     * @return Job
     */
    private static function plugin(string $name, string $action, string $verb, string $displayName = ''): array
    {
        return [
            'id' => 'plugin:' . $name,
            'type' => 'plugin',
            'name' => $name,
            'label' => $verb . ': ' . self::displayName($displayName ?: $name),
            'action' => $action,
        ];
    }
}
