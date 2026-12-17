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

use RV\Admin\UI\Form\TwigFormPresenter;

require_once MAX_PATH . '/lib/OA/Admin/UI/component/Form.php';

// No session request token: it needs a session
if (!defined('phpAds_installing')) {
    define('phpAds_installing', true);
}

/**
 * Tests the presenter of QuickForm forms for the Twig layout and the
 * client-side rules it passes to rv-admin-form.js.
 *
 * @package    RV_Admin
 * @subpackage TestSuite
 */
class Test_RV_Admin_UI_FormPresenter extends UnitTestCase
{
    private array $post;
    private array $request;

    public function setUp()
    {
        $this->post = $_POST;
        $this->request = $_REQUEST;
        $_POST = [];
        $_REQUEST = [];
    }

    public function tearDown()
    {
        $_POST = $this->post;
        $_REQUEST = $this->request;
    }

    public function testFormAttributesLoseTheLegacyValidatorAndClass()
    {
        $form = $this->newForm();
        $form->addElement('text', 'name', 'Name');
        $form->addRule('name', 'Name is required', 'required', null, 'client');

        $view = (new TwigFormPresenter())->present($form);

        $this->assertEqual($view['id'], 'test-form');
        $this->assertEqual($view['attributes']['action'], 'test.php');
        $this->assertFalse(isset($view['attributes']['onsubmit']));
        $this->assertFalse(isset($view['attributes']['class']));
        $this->assertTrue($view['has_required']);
        $this->assertFalse($view['has_errors']);
    }

    public function testControlsGetTheLayoutClassesWithoutEventHandlers()
    {
        $form = $this->newForm();
        $form->addElement('text', 'title', 'Title', ['class' => 'large', 'onclick' => 'legacy()', 'style' => 'width: 10em']);
        $form->addElement('text', 'code', 'Code', ['size' => 4]);
        $form->addElement('text', 'plain', 'Plain');
        $form->addElement('textarea', 'notes', 'Notes');
        $form->addElement('select', 'colour', 'Colour', ['r' => 'Red', 'g' => 'Green'], ['onchange' => 'legacy()']);
        $form->addElement('submit', 'save', 'Save', ['class' => 'flat']);

        $elements = $this->byName((new TwigFormPresenter())->present($form));

        $title = $elements['title']['attributes'];
        $this->assertEqual($elements['title']['kind'], 'input');
        $this->assertEqual($title['class'], 'input w-96 max-w-full');
        $this->assertEqual($title['id'], 'title');
        $this->assertFalse(isset($title['onclick']));
        $this->assertFalse(isset($title['style']));

        $this->assertEqual($elements['code']['attributes']['class'], 'input w-20');
        $this->assertEqual($elements['plain']['attributes']['class'], 'input w-full max-w-md');

        $this->assertEqual($elements['notes']['kind'], 'textarea');
        $this->assertEqual($elements['notes']['attributes']['wrap'], 'off');

        $this->assertEqual($elements['colour']['kind'], 'select');
        $this->assertFalse(isset($elements['colour']['attributes']['onchange']));
        $this->assertEqual($elements['colour']['options'], ['r' => 'Red', 'g' => 'Green']);

        $this->assertEqual($elements['save']['kind'], 'button');
        $this->assertEqual($elements['save']['attributes']['class'], 'btn btn-primary');
    }

    public function testFrozenTextFieldsAreReadOnlyAndNotSubmitted()
    {
        $form = $this->newForm();
        $form->addElement('text', 'name', 'Name');
        $form->addElement('select', 'type', 'Type', ['a' => 'A']);
        $form->setDefaults(['name' => 'Kept']);
        $form->freeze(['name', 'type']);

        $elements = $this->byName((new TwigFormPresenter())->present($form));

        $this->assertTrue($elements['name']['frozen']);
        $this->assertEqual($elements['name']['attributes']['readonly'], 'readonly');
        $this->assertFalse(isset($elements['name']['attributes']['name']));
        $this->assertEqual($elements['name']['attributes']['value'], 'Kept');
        $this->assertEqual($elements['type']['attributes']['disabled'], 'disabled');
    }

    public function testCheckboxesAreRebuiltWithTheirLabel()
    {
        $form = $this->newForm();
        $form->addElement('advcheckbox', 'active', null, 'Active <em>now</em>', ['onclick' => 'legacy()']);
        $form->addElement('radio', 'mode', null, 'Fast', 'fast');

        $elements = $this->byName((new TwigFormPresenter())->present($form));

        $active = $elements['active'];
        $this->assertEqual($active['kind'], 'choice');
        $this->assertEqual($active['attributes']['type'], 'checkbox');
        $this->assertPattern('/\bcheckbox checkbox-sm\b/', $active['attributes']['class']);
        $this->assertFalse(isset($active['attributes']['onclick']));
        $this->assertEqual($active['text'], 'Active <em>now</em>');
        // advcheckbox submits its value through a hidden input
        $this->assertPattern('/<input[^>]+type="hidden"[^>]+name="active"/', $active['hidden_inputs']);

        $this->assertEqual($elements['mode']['attributes']['type'], 'radio');
        $this->assertPattern('/\bradio radio-sm\b/', $elements['mode']['attributes']['class']);
        $this->assertEqual($elements['mode']['attributes']['value'], 'fast');
    }

    public function testHiddenTagDecoratorsBecomeTheHiddenAttribute()
    {
        $form = $this->newForm();
        $form->addElement('text', 'shown', 'Shown');
        $form->addElement('text', 'note', 'Note');
        $form->addDecorator('note', 'tag', ['attributes' => ['id' => 'note-row', 'class' => 'hide extra']]);
        $form->addDecorator('shown', 'tag', ['attributes' => ['id' => 'shown-row', 'class' => '']]);

        $elements = $this->byName((new TwigFormPresenter())->present($form));

        $this->assertEqual($elements['note']['row_attributes'], ['id' => 'note-row', 'hidden' => 'hidden', 'class' => 'extra']);
        $this->assertNull($elements['note']['decorators']);
        $this->assertEqual($elements['shown']['row_attributes'], ['id' => 'shown-row']);
    }

    public function testErrorsAreMarkedOnTheControl()
    {
        $form = $this->newForm();
        $form->addElement('text', 'name', 'Name');
        $form->setElementError('name', 'Name is wrong');

        $view = (new TwigFormPresenter())->present($form);
        $elements = $this->byName($view);

        $this->assertTrue($view['has_errors']);
        $this->assertEqual($elements['name']['error'], 'Name is wrong');
        $this->assertEqual($elements['name']['attributes']['aria-invalid'], 'true');
    }

    public function testClientRulesArePassedAsData()
    {
        $form = $this->newForm();
        $form->addElement('text', 'name', 'Name');
        $form->addElement('text', 'url', 'URL');
        $form->addElement('text', 'mode', 'Mode');
        $form->addElement('text', 'server', 'Server');
        $form->addRule('name', "Name's required", 'required', null, 'client');
        $form->addRule('name', 'Too long', 'maxlength', 10, 'client');
        // Checked on the server only
        $form->addRule('url', 'URL is required', 'required');
        // No client-side counterpart
        $form->addRule('url', 'Bad URL', 'callback', 'is_string', 'client');
        $form->addClientRule('server', 'Server is required', 'required', null, 'mode', 'streaming');

        $rules = (new TwigFormPresenter())->present($form)['rules'];

        $this->assertEqual(count($rules), 3);
        $this->assertEqual($rules[0], ['name' => 'name', 'type' => 'required', 'format' => null, 'message' => "Name's required", 'dependent' => null]);
        $this->assertEqual($rules[1]['type'], 'maxlength');
        $this->assertEqual($rules[1]['format'], 10);
        $this->assertEqual($rules[2], [
            'name' => 'server',
            'type' => 'required',
            'format' => null,
            'message' => 'Server is required',
            'dependent' => null,
            'when' => ['name' => 'mode', 'value' => 'streaming'],
        ]);
    }

    public function testFrozenFieldsHaveNoClientRules()
    {
        $form = $this->newForm();
        $form->addElement('text', 'name', 'Name');
        $form->addElement('text', 'other', 'Other');
        $form->addRule('name', 'Name is required', 'required', null, 'client');
        $form->addRule('other', 'Other is required', 'required', null, 'client');
        $form->freeze(['name']);

        $rules = (new TwigFormPresenter())->present($form)['rules'];

        $this->assertEqual(array_column($rules, 'name'), ['other']);
    }

    public function testClientOnlyRulesWithoutOtherClientRules()
    {
        $form = $this->newForm();
        $form->addElement('text', 'name', 'Name');
        $form->addRule('name', 'Name is required', 'required');
        $form->addClientRule('name', 'Name is required', 'required');

        $rules = (new TwigFormPresenter())->present($form)['rules'];

        $this->assertEqual(count($rules), 1);
        $this->assertNull($rules[0]['when']);
    }

    private function newForm(): OA_Admin_UI_Component_Form
    {
        return new OA_Admin_UI_Component_Form('test-form', 'POST', 'test.php');
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function byName(array $view): array
    {
        $elements = [];
        foreach (array_merge($view['elements'], ...array_column($view['sections'], 'elements')) as $element) {
            $elements[$element['name']] = $element;
        }

        return $elements;
    }
}
