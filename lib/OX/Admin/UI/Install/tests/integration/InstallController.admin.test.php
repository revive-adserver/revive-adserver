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

define('phpAds_installing', true);

require_once MAX_PATH . '/lib/OA/Dal/ApplicationVariables.php';
require_once MAX_PATH . '/lib/OA/Upgrade/Upgrade.php';
require_once MAX_PATH . '/lib/OX/Admin/UI/Install/InstallController.php';

Language_Loader::load('default', 'en');
Language_Loader::load('installer', 'en');

/**
 * The controller without its initialisation, which needs the upgrade file
 */
class Test_InstallController_WithoutInit extends OX_Admin_UI_Install_InstallController
{
    private $oDetectedStatus;

    public function __construct(OX_Admin_UI_Install_InstallStatus $oDetectedStatus)
    {
        $this->oDetectedStatus = $oDetectedStatus;
        $this->oTranslation = new OX_Translation();
    }

    protected function getInstallStatus()
    {
        return $this->oDetectedStatus;
    }
}

/**
 * A class for testing the OX_Admin_UI_Install_InstallController class. In its
 * own file, as it defines phpAds_installing like the installer does, whose
 * forms have no token.
 *
 * @package    OX_Admin_UI
 * @subpackage TestSuite
 */
class Test_OX_Admin_UI_Install_InstallController extends UnitTestCase
{
    public function testLoginActionTellsWhyTheLoginFailed()
    {
        // The credentials are only checked if an installation is detected
        OA_Dal_ApplicationVariables::set('oa_version', VERSION);
        $GLOBALS['_MAX']['CONF']['openads']['installed'] = 1;
        $GLOBALS['_MAX']['CONF']['security']['loginUserMaxFailures'] = 1;
        $_SERVER['REMOTE_ADDR'] = '1.1.1.1';
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST = ['_qf__adserver-login-form' => '', 'username' => 'admin', 'password' => 'wrong'];
        $_REQUEST = $_POST;

        OX_Admin_UI_Install_InstallUtils::getSessionStorage()->set('isLoginStepVisible', true);

        $this->assertIdentical($this->getLoginMessages(), ['error' => [$GLOBALS['strUsernameOrPasswordWrong']]]);
        $this->assertIdentical($this->getLoginMessages(), ['error' => [$GLOBALS['strTooManyLoginAttempts']]]);

        OA_Dal_ApplicationVariables::delete('oa_version');
        TestEnv::restoreConfig();
    }

    private function getLoginMessages()
    {
        $oController = new Test_InstallController_WithoutInit(new OX_Admin_UI_Install_InstallStatus(new OA_Upgrade()));

        // It has a warning about $panDetected, which isn't always set
        @$oController->loginAction();

        return $oController->getModelProperty('aMessages');
    }
}
