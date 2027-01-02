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

require_once MAX_PATH . '/lib/OA/Upgrade/Upgrade.php';
require_once MAX_PATH . '/lib/OX/Upgrade/Util/Job.php';

/**
 * Runs one of the installer's jobs (InstallJobs): installs, checks or
 * removes a plugin, or runs a post-upgrade task.
 *
 * The result is {id, type, name, ok, status (plain text), errors: list}.
 *
 * @phpstan-import-type Job from InstallJobs
 */
final readonly class InstallJobRunner
{
    public function __construct(
        private PluginInstaller $pluginInstaller = new PluginInstaller(),
    ) {
    }

    /**
     * @param Job $job
     *
     * @return array{id: string, type: string, name: string, ok: bool, status: string, errors: list<string>}
     */
    public function run(array $job): array
    {
        $result = match ($job['type']) {
            'plugin' => $this->runPlugin($job['name'], (string) ($job['action'] ?? PluginInstaller::ACTION_INSTALL)),
            'task' => $this->runTask($job['name']),
            default => throw new \InvalidArgumentException("Unexpected job type: {$job['type']}"),
        };

        $errors = array_values(array_map(strval(...), (array) ($result['errors'] ?? [])));
        $status = trim(strip_tags(str_replace(['<br />', '<br/>', '<br>'], ' ', (string) ($result['status'] ?? ''))));

        return [
            'id' => $job['id'],
            'type' => $job['type'],
            'name' => $job['name'],
            'ok' => [] === $errors,
            'status' => '' !== $status ? $status : ([] === $errors ? 'OK' : 'Failed'),
            'errors' => $errors,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function runPlugin(string $plugin, string $action): array
    {
        $conf = &$GLOBALS['_MAX']['CONF'];

        // Plugins older than 2.7.31 may require [pluginPaths][extensions]
        $conf['pluginPaths']['extensions'] = $conf['pluginPaths']['plugins'];
        $conf['pluginPaths']['packages'] = $conf['pluginPaths']['extensions'] . 'etc/';

        try {
            return ($this->pluginInstaller)($plugin, $action);
        } finally {
            unset($conf['pluginPaths']['extensions']);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function runTask(string $task): array
    {
        // Some post-upgrade tasks can take a long time
        @set_time_limit(0);

        $aResponse = (new \OA_Upgrade())->runPostUpgradeTask($task);

        return ['errors' => $aResponse['errors'] ?? []];
    }
}
