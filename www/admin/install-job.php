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
 * Runs one of the installer's jobs (RV\Upgrade\InstallJobs), for the jobs
 * step (rv-admin-install.js): POST {"id": "plugin:…"|"task:…"}, answered
 * with the job's result as JSON (RV\Upgrade\InstallJobRunner). Only the
 * jobs the step listed, kept in the installer's session, can be run.
 */

global $installing;
$installing = true;

require_once '../../init.php';
require_once MAX_PATH . '/lib/OA/Upgrade/Login.php';
require_once MAX_PATH . '/lib/OX/Upgrade/Util/Job.php';
require_once MAX_PATH . '/lib/OX/Admin/UI/Install/InstallUtils.php';

use RV\Upgrade\InstallJobRunner;

$respond = static function (int $code, array $result): never {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($result, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
};
$refuse = static fn (int $code, string $status, string $id = ''): never => $respond($code, [
    'id' => $id,
    'ok' => false,
    'status' => $status,
    'errors' => [$status],
]);

// No upgrade file? No installer!
if (!file_exists(MAX_PATH . '/var/UPGRADE')) {
    $refuse(404, 'No installation in progress');
}
if ('POST' !== ($_SERVER['REQUEST_METHOD'] ?? '')) {
    header('Allow: POST');
    $refuse(405, 'Method not allowed');
}

$request = json_decode((string) file_get_contents('php://input'), true);
$id = is_array($request) && is_string($request['id'] ?? null) ? $request['id'] : '';
$job = OX_Admin_UI_Install_InstallUtils::getSessionStorage()->get('aInstallJobs')[$id] ?? null;
if (null === $job) {
    $refuse(400, 'Unknown job', $id);
}

$result = ['name' => $job['name'], 'type' => $job['type'], 'status' => '', 'errors' => []];
if (!OA_Upgrade_Login::checkLogin(false)) {
    OX_Upgrade_Util_Job::logError($result, 'Permissions error');
    $result['status'] = 'Permissions error';
    OX_Upgrade_Util_Job::saveJobResult($result);
    $refuse(403, 'Permissions error', $id);
}
if (!OX_Upgrade_Util_Job::isInstallerStepCompleted('database', $result)) {
    OX_Upgrade_Util_Job::saveJobResult($result);
    $refuse(409, implode(' ', $result['errors']), $id);
}

$result = (new InstallJobRunner())->run($job);

if ('plugin' === $job['type']) {
    (new OA_Admin_Settings())->writeConfigChange();
}

// For the finish step, which lists the jobs that failed
OX_Upgrade_Util_Job::saveJobResult($result);

$respond(200, $result);
