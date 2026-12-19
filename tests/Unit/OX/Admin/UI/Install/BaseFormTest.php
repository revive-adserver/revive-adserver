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

namespace RV\Tests\Unit\OX\Admin\UI\Install;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use OX_Admin_UI_Install_BaseForm;
use RV\Manager\PasswordManager;
use OA_Admin_UI_Component_Form;

require_once MAX_PATH . '/lib/OX/Admin/UI/Install/BaseForm.php';
if (!defined('phpAds_installing')) {
    define('phpAds_installing', true);
}
#[Group('admin')]
class BaseFormTest extends TestCase
{
    public function testPasswordWhitespaceIsPreserved(): void
    {
        $post = $_POST;
        $get = $_GET;
        $request = $_REQUEST;
        $_GET = [];
        $_REQUEST = ['_qf__password-whitespace' => 1];
        $_POST = [
            'adminPassword' => ' administrator password ',
            'adminPassword2' => ' administrator password ',
            'dbPassword' => "\t database password \t",
            'password' => ' login password ',
            'username' => ' administrator ',
            'dbHost' => ' localhost ',
        ];

        try {
            $form = new OX_Admin_UI_Install_BaseForm('password-whitespace');
            foreach (['adminPassword', 'adminPassword2', 'dbPassword', 'password'] as $field) {
                $form->addElement('password', $field);
            }
            $form->addElement('text', 'username');
            $form->addElement('text', 'dbHost');
            $values = $form->exportValues();

            foreach (['adminPassword', 'adminPassword2', 'dbPassword', 'password'] as $field) {
                $this->assertEquals($values[$field], $_POST[$field]);
            }
            $this->assertEquals('administrator', $values['username']);
            $this->assertEquals('localhost', $values['dbHost']);

            $hash = PasswordManager::getPasswordHash($values['adminPassword']);
            $this->assertTrue(PasswordManager::verifyPassword($_POST['adminPassword'], $hash));
            $this->assertFalse(PasswordManager::verifyPassword(trim($_POST['adminPassword']), $hash));
        } finally {
            $_POST = $post;
            $_GET = $get;
            $_REQUEST = $request;
        }
    }

    public function testOrdinaryFormsStillTrimSubmittedValues(): void
    {
        $post = $_POST;
        $request = $_REQUEST;
        $_POST = ['name' => ' campaign '];
        $_REQUEST = ['_qf__ordinary-form' => 1];

        try {
            $form = new OA_Admin_UI_Component_Form('ordinary-form');
            $form->addElement('text', 'name');
            $this->assertEquals('campaign', $form->exportValue('name'));
        } finally {
            $_POST = $post;
            $_REQUEST = $request;
        }
    }
}
