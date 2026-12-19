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

namespace RV\Tests\Unit\OX\Upgrade\Util;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use OX_Admin_UI_Install_InstallUtils;
use OX_Upgrade_Util_Job;
use OX_Admin_UI_Install_InstallStatus;
use OX_Admin_UI_Install_Wizard;
use OA_UpgradeLogger;

require_once MAX_PATH . '/lib/OX/Upgrade/Util/Job.php';
/**
 * A class for testing the OX_Upgrade_Util_Job
 *
 * @package    OpenX
 * @subpackage TestSuite
 */
#[Group('up')]
class JobTest extends TestCase
{
    public function testSaveJobResult(): void
    {
        // clear session data
        $oStorage = OX_Admin_UI_Install_InstallUtils::getSessionStorage();
        @$oStorage->set('aJobStatuses', null);

        $result = ['name' => 'test',
            'type' => 'testtype',
            'other_data' => 'testdata'];

        OX_Upgrade_Util_Job::saveJobResult($result);

        $aJobStatuses = $oStorage->get('aJobStatuses');
        $expected = [ 'testtype:test' => $result];
        $this->assertEquals($expected, $aJobStatuses);

        // clear session data
        $oStorage->set('aJobStatuses', null);
    }


    public function testIsInstallerStepCompleted(): void
    {
        $oStorage = OX_Admin_UI_Install_InstallUtils::getSessionStorage();
        $oStatus = $oStorage->set('installStatus', null);

        $aTask = ['name' => 'test', 'type' => 'testtype'];

        $result = OX_Upgrade_Util_Job::isInstallerStepCompleted('database', $aTask);
        $this->assertFalse((bool) $result);
        $this->assertEquals(['Installation process not detected'], $aTask['errors']);
        unset($aTask['errors']);
        $oInstallStatus = $this->createPartialMock(OX_Admin_UI_Install_InstallStatus::class, ['isInstall', 'isUpgrade']);
        $oInstallStatus->method('isInstall')->willReturn(true);
        $oInstallStatus->method('isUpgrade')->willReturn(false);

        $oStatus = $oStorage->set('installStatus', $oInstallStatus);

        $result = OX_Upgrade_Util_Job::isInstallerStepCompleted('database', $aTask);

        $this->assertFalse((bool) $result);
        $this->assertEquals(['Invalid installation step detected'], $aTask['errors']);
        unset($aTask['errors']);

        $oWizard = new OX_Admin_UI_Install_Wizard($oInstallStatus);
        $oWizard->markStepAsCompleted('database');

        $result = OX_Upgrade_Util_Job::isInstallerStepCompleted('database', $aTask);
        $this->assertTrue((bool) $result);
        $this->assertTrue(empty($aTask['errors']));

        $oWizard->reset();
        $oStatus = $oStorage->set('installStatus', null);
    }


    public function testLogError(): void
    {
        $oLogger = $this->createPartialMock(OA_UpgradeLogger::class, ['logError']);
        $oLogger->expects($this->once())->method('logError')->with('test(testtype): test error');

        $aTask = ['name' => 'test', 'type' => 'testtype'];
        OX_Upgrade_Util_JobMock::setLogger($oLogger);

        OX_Upgrade_Util_Job::logError($aTask, 'test error');

        $this->assertEquals(['test error'], $aTask['errors']);
    }
}
