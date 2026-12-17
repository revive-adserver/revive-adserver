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

use RV\Admin\UI\Form\OptionFormPresenter;

require_once MAX_PATH . '/lib/max/language/Loader.php';

Language_Loader::load('default');

/**
 * Tests the presenter of the settings and preferences forms for the Twig
 * layout: the legacy "req", "check" and "depends" options become data for
 * rv-admin-form.js and rv-admin-options.js.
 *
 * @package    RV_Admin
 * @subpackage TestSuite
 */
class Test_RV_Admin_UI_OptionFormPresenter extends UnitTestCase
{
    public function testSectionsAndTheSaveButton()
    {
        $view = (new OptionFormPresenter())->present([
            ['startsection.html' => ['name' => 'General']],
            ['text.html' => ['name' => 'site_name', 'text' => 'Site name', 'value' => 'Example', 'size' => 35]],
            ['endsection.html' => []],
            ['startsection.html' => ['name' => 'Other', 'error' => ['', 'Something went <b>wrong</b>']]],
            ['endsection.html' => []],
        ], 'settings.php');

        $this->assertEqual($view['attributes']['action'], 'settings.php');
        $this->assertEqual(array_column($view['sections'], 'title'), ['General', 'Other', '']);
        $this->assertEqual($view['sections'][2]['type'], 'controls');
        $this->assertEqual($view['sections'][2]['elements'][0]['attributes']['value'], $GLOBALS['strSaveChanges']);

        $site = $view['sections'][0]['elements'][0];
        $this->assertEqual($site['attributes'], ['name' => 'site_name', 'id' => 'site_name', 'type' => 'text', 'value' => 'Example', 'class' => 'input w-full max-w-md']);

        // The empty error is left out
        $this->assertTrue($view['has_errors']);
        $this->assertEqual($view['sections'][1]['elements'][0]['kind'], 'custom');
        $this->assertPattern('#<li>Something went <b>wrong</b></li></ul>#', $view['sections'][1]['elements'][0]['html']);
        $this->assertNoPattern('#<li></li>#', $view['sections'][1]['elements'][0]['html']);
    }

    public function testFrozenFormsHaveNoSaveButton()
    {
        $parts = [['startsection.html' => ['name' => 'Database']], ['endsection.html' => []]];

        $this->assertEqual(count((new OptionFormPresenter())->present($parts, 'x.php', true)['sections']), 1);
        $this->assertEqual(count((new OptionFormPresenter())->present($parts, 'x.php', false, true)['sections']), 1);
    }

    public function testLegacyChecksBecomeClientRules()
    {
        $view = $this->present([
            ['text.html' => ['name' => 'name', 'text' => 'Your <b>name</b>', 'req' => true]],
            ['text.html' => ['name' => 'email', 'text' => 'Email', 'check' => 'email']],
            ['url.html' => ['name' => 'home', 'text' => 'Home page', 'check' => 'url']],
            ['text.html' => ['name' => 'limit', 'text' => 'Limit', 'check' => 'wholeNumber']],
            ['password.html' => ['name' => 'pwd', 'text' => 'Password', 'check' => 'string+12']],
            ['password.html' => ['name' => 'pwd2', 'text' => 'Repeat', 'check' => 'compare:pwd']],
            ['text.html' => ['name' => 'locked', 'text' => 'Locked', 'req' => true, 'disabled' => true]],
        ]);

        $this->assertTrue($view['has_required']);
        $this->assertEqual($view['rules'], [
            // The label's markup is left out
            ['name' => 'name', 'type' => 'required', 'format' => null, 'message' => sprintf($GLOBALS['strXRequiredField'], 'Your name'), 'dependent' => null],
            ['name' => 'email', 'type' => 'email', 'format' => null, 'message' => $GLOBALS['strEmailField'], 'dependent' => null],
            ['name' => 'home', 'type' => 'url', 'format' => null, 'message' => sprintf($GLOBALS['strXUrlField'], 'Home page'), 'dependent' => null],
            ['name' => 'limit', 'type' => 'numeric', 'format' => null, 'message' => sprintf($GLOBALS['strXPositiveWholeNumberField'], 'Limit'), 'dependent' => null],
            ['name' => 'pwd', 'type' => 'minlength', 'format' => 12, 'message' => sprintf($GLOBALS['strPasswordMinLength'], 12), 'dependent' => null],
            ['name' => 'pwd2', 'type' => 'compare', 'format' => null, 'message' => $GLOBALS['strNotSamePasswords'], 'dependent' => ['pwd']],
        ]);

        $elements = $this->byName($view);
        $this->assertEqual($elements['limit']['attributes']['inputmode'], 'numeric');
        $this->assertEqual($elements['home']['prefix'], 'http(s)://');
        $this->assertEqual($elements['home']['attributes']['dir'], 'ltr');
        // Disabled options keep their value and show the padlock
        $this->assertEqual($elements['locked']['attributes']['disabled'], 'disabled');
        $this->assertTrue(str_contains($elements['locked']['suffix'], 'title="' . htmlspecialchars($GLOBALS['strLocked']) . '"'));
    }

    public function testPasswordStrength()
    {
        $view = $this->present([
            ['password.html' => ['name' => 'pw', 'text' => 'New password', 'check' => 'string+12', 'strengthIndicator' => true]],
            ['password.html' => ['name' => 'old', 'text' => 'Current password']],
        ]);
        $elements = $this->byName($view);

        $this->assertTrue($view['has_strength']);
        $this->assertEqual(json_decode($elements['pw']['attributes']['data-rv-password-strength'], true), [
            'minLength' => 12,
            'tooShort' => $GLOBALS['strPasswordTooShort'],
            'scores' => array_values($GLOBALS['strPasswordScore']),
        ]);
        $this->assertEqual($elements['pw']['attributes']['aria-describedby'], 'pw-strength');
        // The meter is form.html.twig's, under the field: a second one with the
        // same id, in the suffix, took rv-admin-password.js's updates
        $this->assertNoPattern('#-strength#', (string) ($elements['pw']['suffix'] ?? ''));
        $this->assertFalse(isset($elements['old']['attributes']['data-rv-password-strength']));
    }

    public function testDependenciesBecomeData()
    {
        $elements = $this->byName($this->present([
            ['checkbox.html' => ['name' => 'enabled', 'text' => 'Enabled', 'value' => true]],
            ['text.html' => ['name' => 'host', 'text' => 'Host', 'depends' => 'enabled==true && mode == "smtp"']],
            ['text.html' => ['name' => 'fixed', 'text' => 'Fixed', 'depends' => 'enabled==true', 'disabled' => true]],
        ]));

        $this->assertEqual($elements['enabled']['kind'], 'choice');
        $this->assertEqual($elements['enabled']['attributes']['checked'], 'checked');
        $this->assertEqual(json_decode($elements['host']['attributes']['data-rv-enabled-when'], true), [['enabled', 'true'], ['mode', 'smtp']]);
        // Disabled whatever the other options say
        $this->assertFalse(isset($elements['fixed']['attributes']['data-rv-enabled-when']));
    }

    public function testValuesAreEscaped()
    {
        $view = $this->present([
            ['hiddencheckbox.html' => ['name' => 'a"b', 'value' => '<x>']],
            ['plaintext.html' => ['name' => 'path', 'text' => 'Path', 'value' => '<script>']],
            ['text.html' => ['name' => 'frozen', 'text' => 'Frozen', 'value' => '"quoted"', 'freeze' => true]],
        ]);
        $elements = $this->byName($view);

        $this->assertPattern('#<input type="hidden" name="a&quot;b" value="&lt;x&gt;">#', $view['hidden']);
        $this->assertEqual($elements['path']['html'], '&lt;script&gt;');
        $this->assertEqual($elements['frozen']['kind'], 'static');
        $this->assertEqual($elements['frozen']['html'], '<strong>&quot;quoted&quot;</strong>');
    }

    public function testSelectsWithoutChoicesAndUnknownTypesHaveNoRow()
    {
        $elements = $this->byName($this->present([
            ['select.html' => ['name' => 'empty', 'text' => 'Empty', 'items' => []]],
            ['select.html' => ['name' => 'lang', 'text' => 'Language', 'items' => ['en' => 'English', 'it' => 'Italiano'], 'value' => 'it']],
            ['whatever.html' => ['name' => 'unknown']],
        ]));

        $this->assertEqual(array_keys($elements), ['lang']);
        $this->assertEqual($elements['lang']['selected'], ['it']);
    }

    /**
     * @param list<array<string, array<string, mixed>>> $parts The options of one section
     */
    private function present(array $parts): array
    {
        return (new OptionFormPresenter())->present(
            array_merge([['startsection.html' => ['name' => 'Section']]], $parts, [['endsection.html' => []]]),
            'settings.php',
        );
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function byName(array $view): array
    {
        $elements = [];
        foreach ($view['sections'][0]['elements'] as $element) {
            $elements[$element['name']] = $element;
        }

        return $elements;
    }
}
