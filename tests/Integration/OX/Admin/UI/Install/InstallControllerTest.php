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

namespace RV\Tests\Integration\OX\Admin\UI\Install;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use RV\Tests\TestCase;
use Language_Loader;
use OA_Dal_ApplicationVariables;
use OA_Upgrade;
use OX_Admin_UI_Install_InstallController;
use OX_Admin_UI_Install_InstallStatus;
use OX_Admin_UI_Install_InstallUtils;
use OX_Translation;

require_once MAX_PATH . '/lib/OX/Admin/UI/Install/InstallController.php';
/**
 * A class for testing the OX_Admin_UI_Install_InstallController class
 *
 * @package    OX_Admin_UI
 * @subpackage TestSuite
 */
#[Group('admin')]
class InstallControllerTest extends TestCase
{
    /**
     * In a separate process, as it defines phpAds_installing like the
     * installer does, whose forms have no token
     */
    #[RunInSeparateProcess]
    public function testLoginActionTellsWhyTheLoginFailed(): void
    {
        define('phpAds_installing', true);
        Language_Loader::load('default', 'en');
        Language_Loader::load('installer', 'en');

        // The credentials are only checked if an installation is detected
        OA_Dal_ApplicationVariables::set('oa_version', VERSION);
        $GLOBALS['_MAX']['CONF']['openads']['installed'] = 1;
        $GLOBALS['_MAX']['CONF']['security']['loginUserMaxFailures'] = 1;
        $_SERVER['REMOTE_ADDR'] = '1.1.1.1';
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST = ['_qf__adserver-login-form' => '', 'username' => 'admin', 'password' => 'wrong'];
        $_REQUEST = $_POST;

        OX_Admin_UI_Install_InstallUtils::getSessionStorage()->set('isLoginStepVisible', true);

        $oController = $this->getController();
        $oController->loginAction();
        $this->assertSame(['error' => [$GLOBALS['strUsernameOrPasswordWrong']]], $oController->getModelProperty('aMessages'));

        $oController = $this->getController();
        $oController->loginAction();
        $this->assertSame(['error' => [$GLOBALS['strTooManyLoginAttempts']]], $oController->getModelProperty('aMessages'));
    }

    /**
     * The controller without its initialisation, which needs the upgrade file
     */
    private function getController(): OX_Admin_UI_Install_InstallController
    {
        return new class (new OX_Admin_UI_Install_InstallStatus(new OA_Upgrade())) extends OX_Admin_UI_Install_InstallController {
            public function __construct(private readonly OX_Admin_UI_Install_InstallStatus $oDetectedStatus)
            {
                $this->oTranslation = new OX_Translation();
            }

            protected function getInstallStatus()
            {
                return $this->oDetectedStatus;
            }
        };
    }
}
