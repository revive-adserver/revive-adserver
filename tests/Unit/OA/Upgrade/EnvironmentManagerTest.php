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

namespace RV\Tests\Unit\OA\Upgrade;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use OA_Environment_Manager;
use Language_Loader;
use OX_Admin_UI_Install_SystemCheckModelBuilder;

require_once MAX_PATH . '/lib/OA/Upgrade/EnvironmentManager.php';
/**
 * A class for testing the Openads_DB_Upgrade class.
 *
 * @package    OpenX Upgrade
 * @subpackage TestSuite
 */
#[Group('up')]
class EnvironmentManagerTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        Language_Loader::load();
    }

    public function test_checkCriticalPHP(): void
    {
        // Test 1: Test PHP versions

        // Prepare a new OA_Environment_Manager class
        $oEnvironmentManager = $this->_getValidEnvironmentManagerObject();
        $this->_testValidEnvironmentManagerObject($oEnvironmentManager);
        // Set an invalid version of PHP
        $oEnvironmentManager->aInfo['PHP']['actual']['version'] = '4.3.11';
        // Test critical PHP settings
        $result = $oEnvironmentManager->_checkCriticalPHP();
        // Check the results
        $this->assertEquals(OA_ENV_ERROR_PHP_VERSION, $result);
        $this->_testValidEnvironmentManagerObject($oEnvironmentManager, [], ['version']);

        // Prepare a new OA_Environment_Manager class
        $oEnvironmentManager = $this->_getValidEnvironmentManagerObject();
        $this->_testValidEnvironmentManagerObject($oEnvironmentManager);
        // Set an invalid version of PHP
        $oEnvironmentManager->aInfo['PHP']['actual']['version'] = '5.2.8';
        // Test critical PHP settings
        $result = $oEnvironmentManager->_checkCriticalPHP();
        // Check the results
        $this->assertEquals(OA_ENV_ERROR_PHP_VERSION, $result);
        $this->_testValidEnvironmentManagerObject($oEnvironmentManager, [], ['version']);

        // Prepare a new OA_Environment_Manager class
        $oEnvironmentManager = $this->_getValidEnvironmentManagerObject();
        $this->_testValidEnvironmentManagerObject($oEnvironmentManager);
        // Set an invalid version of PHP
        $oEnvironmentManager->aInfo['PHP']['actual']['version'] = '7.1.2';
        // Test critical PHP settings
        $result = $oEnvironmentManager->_checkCriticalPHP();
        // Check the results
        $this->assertEquals(OA_ENV_ERROR_PHP_VERSION, $result);
        $this->_testValidEnvironmentManagerObject($oEnvironmentManager, [], ['version']);

        // Prepare a new OA_Environment_Manager class
        $oEnvironmentManager = $this->_getValidEnvironmentManagerObject();
        $this->_testValidEnvironmentManagerObject($oEnvironmentManager);
        // Set an invalid version of PHP
        $oEnvironmentManager->aInfo['PHP']['actual']['version'] = '8.2.34';
        // Test critical PHP settings
        $result = $oEnvironmentManager->_checkCriticalPHP();
        // Check the results
        $this->assertEquals(OA_ENV_ERROR_PHP_VERSION, $result);
        $this->_testValidEnvironmentManagerObject($oEnvironmentManager, [], ['version']);

        // Prepare a new OA_Environment_Manager class
        $oEnvironmentManager = $this->_getValidEnvironmentManagerObject();
        $this->_testValidEnvironmentManagerObject($oEnvironmentManager);
        // Set a valid version of PHP
        $oEnvironmentManager->aInfo['PHP']['actual']['version'] = '8.2.35';
        // Test critical PHP settings
        $result = $oEnvironmentManager->_checkCriticalPHP();
        // Check the results
        $this->assertEquals(OA_ENV_ERROR_PHP_NOERROR, $result);
        $this->_testValidEnvironmentManagerObject($oEnvironmentManager);

        // Prepare a new OA_Environment_Manager class
        $oEnvironmentManager = $this->_getValidEnvironmentManagerObject();
        $this->_testValidEnvironmentManagerObject($oEnvironmentManager);
        // Set a valid version of PHP
        $oEnvironmentManager->aInfo['PHP']['actual']['version'] = '8.3.0';
        // Test critical PHP settings
        $result = $oEnvironmentManager->_checkCriticalPHP();
        // Check the results
        $this->assertEquals(OA_ENV_ERROR_PHP_NOERROR, $result);
        $this->_testValidEnvironmentManagerObject($oEnvironmentManager);

        // Test 2: Test memory_limit

        // Prepare a new OA_Environment_Manager class
        $oEnvironmentManager = $this->_getValidEnvironmentManagerObject();
        $this->_testValidEnvironmentManagerObject($oEnvironmentManager);
        // Set an invalid memory_limit
        $oEnvironmentManager->aInfo['PHP']['actual']['original_memory_limit'] = '2048';
        // Test critical PHP settings
        $result = $oEnvironmentManager->_checkCriticalPHP();
        // Check the results
        $this->assertEquals(OA_ENV_ERROR_PHP_NOERROR, $result);
        $this->_testValidEnvironmentManagerObject($oEnvironmentManager, [], ['memory_limit']);

        // Prepare a new OA_Environment_Manager class
        $oEnvironmentManager = $this->_getValidEnvironmentManagerObject();
        $this->_testValidEnvironmentManagerObject($oEnvironmentManager);
        // Set a valid memory_limit
        $oEnvironmentManager->aInfo['PHP']['actual']['original_memory_limit'] = '134217728';
        // Test critical PHP settings
        $result = $oEnvironmentManager->_checkCriticalPHP();
        // Check the results
        $this->assertEquals(OA_ENV_ERROR_PHP_NOERROR, $result);
        $this->_testValidEnvironmentManagerObject($oEnvironmentManager);

        // Prepare a new OA_Environment_Manager class
        $oEnvironmentManager = $this->_getValidEnvironmentManagerObject();
        $this->_testValidEnvironmentManagerObject($oEnvironmentManager);
        // Set a valid memory_limit
        $oEnvironmentManager->aInfo['PHP']['actual']['original_memory_limit'] = '-1';
        // Test critical PHP settings
        $result = $oEnvironmentManager->_checkCriticalPHP();
        // Check the results
        $this->assertEquals(OA_ENV_ERROR_PHP_NOERROR, $result);
        $this->_testValidEnvironmentManagerObject($oEnvironmentManager);

        // Prepare a new OA_Environment_Manager class
        $oEnvironmentManager = $this->_getValidEnvironmentManagerObject();
        $this->_testValidEnvironmentManagerObject($oEnvironmentManager);
        // Set a valid memory_limit
        $oEnvironmentManager->aInfo['PHP']['actual']['original_memory_limit'] = '';
        // Test critical PHP settings
        $result = $oEnvironmentManager->_checkCriticalPHP();
        // Check the results
        $this->assertEquals(OA_ENV_ERROR_PHP_NOERROR, $result);
        $this->_testValidEnvironmentManagerObject($oEnvironmentManager);

        // Test 3: Test file_uploads

        // Prepare a new OA_Environment_Manager class
        $oEnvironmentManager = $this->_getValidEnvironmentManagerObject();
        $this->_testValidEnvironmentManagerObject($oEnvironmentManager);
        // Set an invalid file_uploads
        $oEnvironmentManager->aInfo['PHP']['actual']['file_uploads'] = '0';
        // Test critical PHP settings
        $result = $oEnvironmentManager->_checkCriticalPHP();
        // Check the results
        $this->assertEquals(OA_ENV_ERROR_PHP_NOERROR, $result);
        $this->_testValidEnvironmentManagerObject($oEnvironmentManager, ['file_uploads'], []);

        // Prepare a new OA_Environment_Manager class
        $oEnvironmentManager = $this->_getValidEnvironmentManagerObject();
        $this->_testValidEnvironmentManagerObject($oEnvironmentManager);
        // Set a valid file_uploads
        $oEnvironmentManager->aInfo['PHP']['actual']['file_uploads'] = '1';
        // Test critical PHP settings
        $result = $oEnvironmentManager->_checkCriticalPHP();
        // Check the results
        $this->assertEquals(OA_ENV_ERROR_PHP_NOERROR, $result);
        $this->_testValidEnvironmentManagerObject($oEnvironmentManager);

        // Test 4: Test file_uploads

        // Prepare a new OA_Environment_Manager class
        $oEnvironmentManager = $this->_getValidEnvironmentManagerObject();
        $this->_testValidEnvironmentManagerObject($oEnvironmentManager);
        // Set an invalid file_uploads
        $oEnvironmentManager->aInfo['PHP']['actual']['file_uploads'] = '0';
        // Test critical PHP settings
        $result = $oEnvironmentManager->_checkCriticalPHP();
        // Check the results
        $this->assertEquals(OA_ENV_ERROR_PHP_NOERROR, $result);
        $this->_testValidEnvironmentManagerObject($oEnvironmentManager, ['file_uploads'], []);

        // Prepare a new OA_Environment_Manager class
        $oEnvironmentManager = $this->_getValidEnvironmentManagerObject();
        $this->_testValidEnvironmentManagerObject($oEnvironmentManager);
        // Set a valid file_uploads
        $oEnvironmentManager->aInfo['PHP']['actual']['file_uploads'] = '1';
        // Test critical PHP settings
        $result = $oEnvironmentManager->_checkCriticalPHP();
        // Check the results
        $this->assertEquals(OA_ENV_ERROR_PHP_NOERROR, $result);
        $this->_testValidEnvironmentManagerObject($oEnvironmentManager);

        // Test 5: Test the zip extension

        // Prepare a new OA_Environment_Manager class
        $oEnvironmentManager = $this->_getValidEnvironmentManagerObject();
        $this->_testValidEnvironmentManagerObject($oEnvironmentManager);
        // Set an invalid pcre extension
        $oEnvironmentManager->aInfo['PHP']['actual']['zip'] = '0';
        // Test critical PHP settings
        $result = $oEnvironmentManager->_checkCriticalPHP();
        // Check the results
        $this->assertEquals(OA_ENV_ERROR_PHP_NOERROR, $result);
        $this->_testValidEnvironmentManagerObject($oEnvironmentManager, ['zip'], []);

        // Prepare a new OA_Environment_Manager class
        $oEnvironmentManager = $this->_getValidEnvironmentManagerObject();
        $this->_testValidEnvironmentManagerObject($oEnvironmentManager);
        // Set a valid pcre extension
        $oEnvironmentManager->aInfo['PHP']['actual']['zip'] = '1';
        // Test critical PHP settings
        $result = $oEnvironmentManager->_checkCriticalPHP();
        // Check the results
        $this->assertEquals(OA_ENV_ERROR_PHP_NOERROR, $result);
        $this->_testValidEnvironmentManagerObject($oEnvironmentManager);

        // Test 6: Test the json extension

        // Prepare a new OA_Environment_Manager class
        $oEnvironmentManager = $this->_getValidEnvironmentManagerObject();
        $this->_testValidEnvironmentManagerObject($oEnvironmentManager);
        // Set an invalid pcre extension
        $oEnvironmentManager->aInfo['PHP']['actual']['json'] = '0';
        // Test critical PHP settings
        $result = $oEnvironmentManager->_checkCriticalPHP();
        // Check the results
        $this->assertEquals(OA_ENV_ERROR_PHP_NOERROR, $result);
        $this->_testValidEnvironmentManagerObject($oEnvironmentManager, ['json'], []);

        // Prepare a new OA_Environment_Manager class
        $oEnvironmentManager = $this->_getValidEnvironmentManagerObject();
        $this->_testValidEnvironmentManagerObject($oEnvironmentManager);
        // Set a valid pcre extension
        $oEnvironmentManager->aInfo['PHP']['actual']['json'] = '1';
        // Test critical PHP settings
        $result = $oEnvironmentManager->_checkCriticalPHP();
        // Check the results
        $this->assertEquals(OA_ENV_ERROR_PHP_NOERROR, $result);
        $this->_testValidEnvironmentManagerObject($oEnvironmentManager);

        // Test 7: Test the pcre extension

        // Prepare a new OA_Environment_Manager class
        $oEnvironmentManager = $this->_getValidEnvironmentManagerObject();
        $this->_testValidEnvironmentManagerObject($oEnvironmentManager);
        // Set an invalid pcre extension
        $oEnvironmentManager->aInfo['PHP']['actual']['pcre'] = '0';
        // Test critical PHP settings
        $result = $oEnvironmentManager->_checkCriticalPHP();
        // Check the results
        $this->assertEquals(OA_ENV_ERROR_PHP_NOERROR, $result);
        $this->_testValidEnvironmentManagerObject($oEnvironmentManager, ['pcre'], []);

        // Prepare a new OA_Environment_Manager class
        $oEnvironmentManager = $this->_getValidEnvironmentManagerObject();
        $this->_testValidEnvironmentManagerObject($oEnvironmentManager);
        // Set a valid pcre extension
        $oEnvironmentManager->aInfo['PHP']['actual']['pcre'] = '1';
        // Test critical PHP settings
        $result = $oEnvironmentManager->_checkCriticalPHP();
        // Check the results
        $this->assertEquals(OA_ENV_ERROR_PHP_NOERROR, $result);
        $this->_testValidEnvironmentManagerObject($oEnvironmentManager);

        // Test 8: Test the xml extension

        // Prepare a new OA_Environment_Manager class
        $oEnvironmentManager = $this->_getValidEnvironmentManagerObject();
        $this->_testValidEnvironmentManagerObject($oEnvironmentManager);
        // Set an invalid xml extension
        $oEnvironmentManager->aInfo['PHP']['actual']['xml'] = '0';
        // Test critical PHP settings
        $result = $oEnvironmentManager->_checkCriticalPHP();
        // Check the results
        $this->assertEquals(OA_ENV_ERROR_PHP_NOERROR, $result);
        $this->_testValidEnvironmentManagerObject($oEnvironmentManager, ['xml'], []);

        // Prepare a new OA_Environment_Manager class
        $oEnvironmentManager = $this->_getValidEnvironmentManagerObject();
        $this->_testValidEnvironmentManagerObject($oEnvironmentManager);
        // Set a valid xml extension
        $oEnvironmentManager->aInfo['PHP']['actual']['xml'] = '1';
        // Test critical PHP settings
        $result = $oEnvironmentManager->_checkCriticalPHP();
        // Check the results
        $this->assertEquals(OA_ENV_ERROR_PHP_NOERROR, $result);
        $this->_testValidEnvironmentManagerObject($oEnvironmentManager);

        // Test 9: Test the zlib extension

        // Prepare a new OA_Environment_Manager class
        $oEnvironmentManager = $this->_getValidEnvironmentManagerObject();
        $this->_testValidEnvironmentManagerObject($oEnvironmentManager);
        // Set an invalid zlib extension
        $oEnvironmentManager->aInfo['PHP']['actual']['zlib'] = '0';
        // Test critical PHP settings
        $result = $oEnvironmentManager->_checkCriticalPHP();
        // Check the results
        $this->assertEquals(OA_ENV_ERROR_PHP_NOERROR, $result);
        $this->_testValidEnvironmentManagerObject($oEnvironmentManager, ['zlib'], []);

        // Prepare a new OA_Environment_Manager class
        $oEnvironmentManager = $this->_getValidEnvironmentManagerObject();
        $this->_testValidEnvironmentManagerObject($oEnvironmentManager);
        // Set a valid zlib extension
        $oEnvironmentManager->aInfo['PHP']['actual']['zlib'] = '1';
        // Test critical PHP settings
        $result = $oEnvironmentManager->_checkCriticalPHP();
        // Check the results
        $this->assertEquals(OA_ENV_ERROR_PHP_NOERROR, $result);
        $this->_testValidEnvironmentManagerObject($oEnvironmentManager);

        // Test 10: Test the mysql/pgsql extensions

        // Prepare a new OA_Environment_Manager class
        $oEnvironmentManager = $this->_getValidEnvironmentManagerObject();
        $this->_testValidEnvironmentManagerObject($oEnvironmentManager);
        // Set an invalid mysql/pgsql extension
        $oEnvironmentManager->aInfo['PHP']['actual']['mysql'] = '0';
        $oEnvironmentManager->aInfo['PHP']['actual']['pgsql'] = '0';
        // Test critical PHP settings
        $result = $oEnvironmentManager->_checkCriticalPHP();
        // Check the results
        $this->assertEquals(OA_ENV_ERROR_PHP_NOERROR, $result);
        $this->_testValidEnvironmentManagerObject($oEnvironmentManager, ['mysql'], []);

        // Prepare a new OA_Environment_Manager class
        $oEnvironmentManager = $this->_getValidEnvironmentManagerObject();
        $this->_testValidEnvironmentManagerObject($oEnvironmentManager);
        // Set a valid mysql/pgsql extension
        $oEnvironmentManager->aInfo['PHP']['actual']['mysql'] = '1';
        $oEnvironmentManager->aInfo['PHP']['actual']['pgsql'] = '0';
        // Test critical PHP settings
        $result = $oEnvironmentManager->_checkCriticalPHP();
        // Check the results
        $this->assertEquals(OA_ENV_ERROR_PHP_NOERROR, $result);
        $this->_testValidEnvironmentManagerObject($oEnvironmentManager);

        // Prepare a new OA_Environment_Manager class
        $oEnvironmentManager = $this->_getValidEnvironmentManagerObject();
        $this->_testValidEnvironmentManagerObject($oEnvironmentManager);
        // Set a valid mysql/pgsql extension
        $oEnvironmentManager->aInfo['PHP']['actual']['mysql'] = '0';
        $oEnvironmentManager->aInfo['PHP']['actual']['pgsql'] = '1';
        // Test critical PHP settings
        $result = $oEnvironmentManager->_checkCriticalPHP();
        // Check the results
        $this->assertEquals(OA_ENV_ERROR_PHP_NOERROR, $result);
        $this->_testValidEnvironmentManagerObject($oEnvironmentManager);

        // Prepare a new OA_Environment_Manager class
        $oEnvironmentManager = $this->_getValidEnvironmentManagerObject();
        $this->_testValidEnvironmentManagerObject($oEnvironmentManager);
        // Set a valid mysql/pgsql extension
        $oEnvironmentManager->aInfo['PHP']['actual']['mysql'] = '1';
        $oEnvironmentManager->aInfo['PHP']['actual']['pgsql'] = '1';
        // Test critical PHP settings
        $result = $oEnvironmentManager->_checkCriticalPHP();
        // Check the results
        $this->assertEquals(OA_ENV_ERROR_PHP_NOERROR, $result);
        $this->_testValidEnvironmentManagerObject($oEnvironmentManager);

        // Test 11: Test the timeout settings

        // Prepare a new OA_Environment_Manager class
        $oEnvironmentManager = $this->_getValidEnvironmentManagerObject();
        $this->_testValidEnvironmentManagerObject($oEnvironmentManager);
        // Set an invalid timeout setting
        $oEnvironmentManager->aInfo['PHP']['actual']['timeout'] = '1';
        // Test critical PHP settings
        $result = $oEnvironmentManager->_checkCriticalPHP();
        // Check the results
        $this->assertEquals(OA_ENV_ERROR_PHP_NOERROR, $result);
        $this->_testValidEnvironmentManagerObject($oEnvironmentManager, ['timeout'], []);

        // Prepare a new OA_Environment_Manager class
        $oEnvironmentManager = $this->_getValidEnvironmentManagerObject();
        $this->_testValidEnvironmentManagerObject($oEnvironmentManager);
        // Set a valid timeout setting
        $oEnvironmentManager->aInfo['PHP']['actual']['timeout'] = '0';
        // Test critical PHP settings
        $result = $oEnvironmentManager->_checkCriticalPHP();
        // Check the results
        $this->assertEquals(OA_ENV_ERROR_PHP_NOERROR, $result);
        $this->_testValidEnvironmentManagerObject($oEnvironmentManager);

        // Test 12: Test the spl extension

        // Prepare a new OA_Environment_Manager class
        $oEnvironmentManager = $this->_getValidEnvironmentManagerObject();
        $this->_testValidEnvironmentManagerObject($oEnvironmentManager);
        // Set an invalid pcre extension
        $oEnvironmentManager->aInfo['PHP']['actual']['spl'] = '0';
        // Test critical PHP settings
        $result = $oEnvironmentManager->_checkCriticalPHP();
        // Check the results
        $this->assertEquals(OA_ENV_ERROR_PHP_NOERROR, $result);
        $this->_testValidEnvironmentManagerObject($oEnvironmentManager, ['spl'], []);

        // Prepare a new OA_Environment_Manager class
        $oEnvironmentManager = $this->_getValidEnvironmentManagerObject();
        $this->_testValidEnvironmentManagerObject($oEnvironmentManager);
        // Set a valid pcre extension
        $oEnvironmentManager->aInfo['PHP']['actual']['spl'] = '1';
        // Test critical PHP settings
        $result = $oEnvironmentManager->_checkCriticalPHP();
        // Check the results
        $this->assertEquals(OA_ENV_ERROR_PHP_NOERROR, $result);
        $this->_testValidEnvironmentManagerObject($oEnvironmentManager);

        // Test 13: Test the tokenizer extension

        // Prepare a new OA_Environment_Manager class
        $oEnvironmentManager = $this->_getValidEnvironmentManagerObject();
        $this->_testValidEnvironmentManagerObject($oEnvironmentManager);
        // Set an invalid pcre extension
        $oEnvironmentManager->aInfo['PHP']['actual']['tokenizer'] = '0';
        // Test critical PHP settings
        $result = $oEnvironmentManager->_checkCriticalPHP();
        // Check the results
        $this->assertEquals(OA_ENV_ERROR_PHP_NOERROR, $result);
        $this->_testValidEnvironmentManagerObject($oEnvironmentManager, ['tokenizer'], []);

        // Prepare a new OA_Environment_Manager class
        $oEnvironmentManager = $this->_getValidEnvironmentManagerObject();
        $this->_testValidEnvironmentManagerObject($oEnvironmentManager);
        // Set a valid pcre extension
        $oEnvironmentManager->aInfo['PHP']['actual']['tokenizer'] = '1';
        // Test critical PHP settings
        $result = $oEnvironmentManager->_checkCriticalPHP();
        // Check the results
        $this->assertEquals(OA_ENV_ERROR_PHP_NOERROR, $result);
        $this->_testValidEnvironmentManagerObject($oEnvironmentManager);
    }

    /**
     * A private method to return an OA_Environment_Manager instance that is valid
     * for all required PHP versions/settings to install OpenX.
     *
     * @access private
     * @return OA_Environment_Manager A valid OA_Environment_Manager instance for use in the test_checkCriticalPHP() method.
     */
    public function _getValidEnvironmentManagerObject()
    {
        // Create a new OA_Environment_Manager instance
        $oEnvironmentManager = new OA_Environment_Manager();
        // Set a valid enfironment
        $oEnvironmentManager->aInfo['PHP']['actual']['version'] = '8.2.35';
        $oEnvironmentManager->aInfo['PHP']['actual']['memory_limit'] = '';
        $oEnvironmentManager->aInfo['PHP']['actual']['file_uploads'] = '1';
        $oEnvironmentManager->aInfo['PHP']['actual']['pcre'] = '1';
        $oEnvironmentManager->aInfo['PHP']['actual']['xml'] = '1';
        $oEnvironmentManager->aInfo['PHP']['actual']['zlib'] = '1';
        $oEnvironmentManager->aInfo['PHP']['actual']['mysqli'] = '1';
        $oEnvironmentManager->aInfo['PHP']['actual']['pgsql'] = '1';
        $oEnvironmentManager->aInfo['PHP']['actual']['spl'] = '1';
        $oEnvironmentManager->aInfo['PHP']['actual']['json'] = '1';
        $oEnvironmentManager->aInfo['PHP']['actual']['zip'] = '1';
        $oEnvironmentManager->aInfo['PHP']['actual']['tokenizer'] = '1';
        $oEnvironmentManager->aInfo['PHP']['actual']['intl'] = '1';
        $oEnvironmentManager->aInfo['PHP']['actual']['ftp'] = '1';
        $oEnvironmentManager->aInfo['PHP']['actual']['timeout'] = '0';
        // Return the valid OA_Environment_Manager instance
        return $oEnvironmentManager;
    }

    /**
     * A private method to test an OA_Environment_Manager instance, either with
     * no errors or warning set, or with a set of specified expected errors or warnings.
     *
     * @access private
     * @param OA_Environment_Manager $oEnvironmentManager The instance to test.
     * @param array $aErrors An array of errors that are expected to be set.
     * @param array $aWarnings An array of warnings that are expected to be set.
     * @return void
     */
    public function _testValidEnvironmentManagerObject($oEnvironmentManager, $aErrors = [], $aWarnings = [])
    {
        $this->assertEquals(isset($oEnvironmentManager->aInfo['PHP']['warning']['version']), in_array('version', $aWarnings));
        $this->assertEquals(isset($oEnvironmentManager->aInfo['PHP']['error']['memory_limit']), in_array('memory_limit', $aErrors));
        $this->assertEquals(isset($oEnvironmentManager->aInfo['PHP']['warning']['memory_limit']), in_array('memory_limit', $aWarnings));

        $this->assertEquals(isset($oEnvironmentManager->aInfo['PHP']['error']['file_uploads']), in_array('file_uploads', $aErrors));
        $this->assertEquals(isset($oEnvironmentManager->aInfo['PHP']['error']['pcre']), in_array('pcre', $aErrors));
        $this->assertEquals(isset($oEnvironmentManager->aInfo['PHP']['error']['xml']), in_array('xml', $aErrors));
        $this->assertEquals(isset($oEnvironmentManager->aInfo['PHP']['error']['zlib']), in_array('zlib', $aErrors));
        $this->assertEquals(isset($oEnvironmentManager->aInfo['PHP']['error']['mysqli']), in_array('mysqli', $aErrors));
        $this->assertEquals(isset($oEnvironmentManager->aInfo['PHP']['error']['spl']), in_array('spl', $aErrors));
        $this->assertEquals(isset($oEnvironmentManager->aInfo['PHP']['error']['json']), in_array('json', $aErrors));
        $this->assertEquals(isset($oEnvironmentManager->aInfo['PHP']['error']['zip']), in_array('zip', $aErrors));
        $this->assertEquals(isset($oEnvironmentManager->aInfo['PHP']['error']['tokenizer']), in_array('tokenizer', $aErrors));
        $this->assertEquals(isset($oEnvironmentManager->aInfo['PHP']['error']['intl']), in_array('intl', $aErrors));
        $this->assertEquals(isset($oEnvironmentManager->aInfo['PHP']['error']['ftp']), in_array('ftp', $aErrors));
        $this->assertEquals(isset($oEnvironmentManager->aInfo['PHP']['error'][OA_ENV_ERROR_PHP_TIMEOUT]), in_array('OA_ENV_ERROR_PHP_TIMEOUT', $aErrors));
    }

    public function testFtpExtensionRequirementDependsOnStorage(): void
    {
        require_once MAX_PATH . '/lib/OX/Admin/UI/Install/SystemCheckModelBuilder.php';
        Language_Loader::load('installer');

        $originalMode = $GLOBALS['_MAX']['CONF']['store']['mode'];
        try {
            foreach (['0', '1'] as $mode) {
                $GLOBALS['_MAX']['CONF']['store']['mode'] = $mode;
                foreach ([false, true] as $loaded) {
                    $manager = $this->_getValidEnvironmentManagerObject();
                    $manager->aInfo['PHP']['actual']['ftp'] = $loaded;
                    $required = '1' === $mode;
                    $this->assertEquals($manager->aInfo['PHP']['expected']['ftp'], $required);
                    $manager->_checkCriticalPHP();
                    $this->_testValidEnvironmentManagerObject($manager, $required && !$loaded ? ['ftp'] : []);
                    $this->assertEquals(!empty($manager->aInfo['PHP']['error']['badPhpConfiguration']), $required && !$loaded);

                    $manager->aInfo['COOKIES']['actual']['enabled'] = true;
                    $manager->aInfo['PERMS']['actual'] = [$manager->buildFilePermArrayItem(MAX_PATH . '/var')];
                    $model = (new OX_Admin_UI_Install_SystemCheckModelBuilder())->processEnvironmentCheck($manager->aInfo);
                    $check = $model->getSections()['php']['checks']['ftp'];
                    $this->assertEquals($check['name'], $required ? 'ftp (required)' : 'ftp (optional)');
                    $this->assertEquals($check['value'], $loaded ? 'LOADED' : 'NOT LOADED');
                    $this->assertEquals($check['hasError'], $required && !$loaded);
                    $this->assertEquals($model->hasError(), $required && !$loaded);
                }
            }
        } finally {
            $GLOBALS['_MAX']['CONF']['store']['mode'] = $originalMode;
        }
    }

    public function test_buildFilePermArrayItem(): void
    {
        $oEnvMgr = $this->_getEnvMgrObj();
        $aResult = $oEnvMgr->buildFilePermArrayItem('test.file', $recurse = false, $result = 'OK', $error = false, $string = '');
        $this->assertIsArray($aResult);
        $this->assertEquals(5, count($aResult));
        $this->assertEquals('test.file', $aResult['file']);
        $this->assertEquals('OK', $aResult['result']);
        $this->assertEquals('', $aResult['string']);
        $this->assertFalse((bool) $aResult['recurse']);
        $this->assertFalse((bool) $aResult['error']);
    }

    public function test_getFilePermissionErrors(): void
    {
        $oEnvMgr = $this->createPartialMock(OA_Environment_Manager::class, [
            'checkFilePermission',
        ]);
        $oEnvMgr->aInfo['PERMS']['expected'][] = $oEnvMgr->buildFilePermArrayItem(MAX_PATH . '/var', true);
        $oEnvMgr->aInfo['PERMS']['expected'][] = $oEnvMgr->buildFilePermArrayItem(MAX_PATH . '/var/test.conf.php', false);
        // Both files are writable the first time, the second is not then
        $oEnvMgr->expects($this->exactly(4))
            ->method('checkFilePermission')
            ->willReturnOnConsecutiveCalls(true, true, true, false);
        $aErrors = $oEnvMgr->getFilePermissionErrors();

        $this->assertIsArray($aErrors);
        $this->assertEquals(2, count($aErrors));
        $this->assertFalse((bool) $aErrors[0]['error']);
        $this->assertFalse((bool) $aErrors[1]['error']);

        $aErrors = $oEnvMgr->getFilePermissionErrors();

        $this->assertIsArray($aErrors);
        $this->assertEquals(2, count($aErrors));
        $this->assertFalse((bool) $aErrors[0]['error']);
        $this->assertTrue((bool) $aErrors[1]['error']);
    }

    public function test_checkCriticalFilePermissions(): void
    {
        $oEnvMgr = $this->_getEnvMgrObj();

        $oEnvMgr->aInfo['PERMS']['actual'][0] = [
            'file' => 'var',
            'recurse' => true,
            'result' => 'OK',
            'error' => false,
            'string' => '',
        ];

        $this->assertTrue((bool) $oEnvMgr->_checkCriticalFilePermissions(), '');

        $oEnvMgr->aInfo['PERMS']['actual'][0] = [
            'file' => 'var',
            'recurse' => true,
            'result' => 'NOT writeable',
            'error' => true,
            'string' => 'strErrorFixPermissionsRCommand',
        ];

        $this->assertFalse((bool) $oEnvMgr->_checkCriticalFilePermissions(), '');
    }

    public function test_checkCriticalFiles(): void
    {
        $oEnvMgr = $this->_getEnvMgrObj();
        $this->assertTrue((bool) $oEnvMgr->_checkCriticalFiles(), '');
    }

    public function test_getFilePermissionErrorsOnARealFile(): void
    {
        $file = '/root';
        if (is_writable($file)) {
            $this->markTestSkipped("The test needs {$file} not to be writable, it is when running as root");
        }
        $oEnvMgr = $this->_getEnvMgrObj();
        $oEnvMgr->aInfo['PERMS']['expected'] = [
            $oEnvMgr->buildFilePermArrayItem($file, false),
        ];
        $aResult = $oEnvMgr->getFilePermissionErrors();
        $this->assertCount(1, $aResult);
        $this->assertTrue($aResult[0]['error'] ?? false, "should have returned a permission error (unless {$file} is writable that is ;)");
    }

    public function test_getPHPInfo(): void
    {
        $oEnvMgr = $this->_getEnvMgrObj();
        $aResult = $oEnvMgr->getPHPInfo();
        $this->assertEquals(phpversion(), $aResult['version'], 'wrong PHP version');
        $this->assertEquals(extension_loaded('ftp'), $aResult['ftp']);
    }

    public function test_getFileIntegInfo(): void
    {
        $oEnvMgr = $this->_getEnvMgrObj();
        // Not implemented: it always returns false
        $this->assertFalse($oEnvMgr->getFileIntegInfo());
    }

    public function test_getInfo(): void
    {
        $oEnvMgr = $this->_getEnvMgrObj();
        $aResult = $oEnvMgr->getAllInfo();
        $this->assertIsArray($aResult, 'not an array');
    }

    public function _getEnvMgrObj()
    {
        $oEnvMgr = new OA_Environment_Manager();
        return $oEnvMgr;
    }
}
