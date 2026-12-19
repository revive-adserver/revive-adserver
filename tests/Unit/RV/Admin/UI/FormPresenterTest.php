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

namespace RV\Tests\Unit\RV\Admin\UI;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use OA_Admin_UI_Component_Form;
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
#[Group('admin')]
class FormPresenterTest extends TestCase
{
    private array $post;
    private array $request;

    protected function setUp(): void
    {
        $this->post = $_POST;
        $this->request = $_REQUEST;
        $_POST = [];
        $_REQUEST = [];
    }

    protected function tearDown(): void
    {
        $_POST = $this->post;
        $_REQUEST = $this->request;
    }

    public function testFormAttributesLoseTheLegacyValidatorAndClass(): void
    {
        $form = $this->newForm();
        $form->addElement('text', 'name', 'Name');
        $form->addRule('name', 'Name is required', 'required', null, 'client');

        $view = (new TwigFormPresenter())->present($form);

        $this->assertEquals('test-form', $view['id']);
        $this->assertEquals('test.php', $view['attributes']['action']);
        $this->assertFalse(isset($view['attributes']['onsubmit']));
        $this->assertFalse(isset($view['attributes']['class']));
        $this->assertTrue((bool) $view['has_required']);
        $this->assertFalse((bool) $view['has_errors']);
    }

    public function testControlsGetTheLayoutClassesWithoutEventHandlers(): void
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
        $this->assertEquals('input', $elements['title']['kind']);
        $this->assertEquals('input w-96 max-w-full', $title['class']);
        $this->assertEquals('title', $title['id']);
        $this->assertFalse(isset($title['onclick']));
        $this->assertFalse(isset($title['style']));

        $this->assertEquals('input w-20', $elements['code']['attributes']['class']);
        $this->assertEquals('input w-full max-w-md', $elements['plain']['attributes']['class']);

        $this->assertEquals('textarea', $elements['notes']['kind']);
        $this->assertEquals('off', $elements['notes']['attributes']['wrap']);

        $this->assertEquals('select', $elements['colour']['kind']);
        $this->assertFalse(isset($elements['colour']['attributes']['onchange']));
        $this->assertEquals(['r' => 'Red', 'g' => 'Green'], $elements['colour']['options']);

        $this->assertEquals('button', $elements['save']['kind']);
        $this->assertEquals('btn btn-primary', $elements['save']['attributes']['class']);
    }

    public function testFrozenTextFieldsAreReadOnlyAndNotSubmitted(): void
    {
        $form = $this->newForm();
        $form->addElement('text', 'name', 'Name');
        $form->addElement('select', 'type', 'Type', ['a' => 'A']);
        $form->setDefaults(['name' => 'Kept']);
        $form->freeze(['name', 'type']);

        $elements = $this->byName((new TwigFormPresenter())->present($form));

        $this->assertTrue((bool) $elements['name']['frozen']);
        $this->assertEquals('readonly', $elements['name']['attributes']['readonly']);
        $this->assertFalse(isset($elements['name']['attributes']['name']));
        $this->assertEquals('Kept', $elements['name']['attributes']['value']);
        $this->assertEquals('disabled', $elements['type']['attributes']['disabled']);
    }

    public function testCheckboxesAreRebuiltWithTheirLabel(): void
    {
        $form = $this->newForm();
        $form->addElement('advcheckbox', 'active', null, 'Active <em>now</em>', ['onclick' => 'legacy()']);
        $form->addElement('radio', 'mode', null, 'Fast', 'fast');

        $elements = $this->byName((new TwigFormPresenter())->present($form));

        $active = $elements['active'];
        $this->assertEquals('choice', $active['kind']);
        $this->assertEquals('checkbox', $active['attributes']['type']);
        $this->assertMatchesRegularExpression('/\bcheckbox checkbox-sm\b/', $active['attributes']['class']);
        $this->assertFalse(isset($active['attributes']['onclick']));
        $this->assertEquals('Active <em>now</em>', $active['text']);
        // advcheckbox submits its value through a hidden input
        $this->assertMatchesRegularExpression('/<input[^>]+type="hidden"[^>]+name="active"/', $active['hidden_inputs']);

        $this->assertEquals('radio', $elements['mode']['attributes']['type']);
        $this->assertMatchesRegularExpression('/\bradio radio-sm\b/', $elements['mode']['attributes']['class']);
        $this->assertEquals('fast', $elements['mode']['attributes']['value']);
    }

    public function testHiddenTagDecoratorsBecomeTheHiddenAttribute(): void
    {
        $form = $this->newForm();
        $form->addElement('text', 'shown', 'Shown');
        $form->addElement('text', 'note', 'Note');
        $form->addDecorator('note', 'tag', ['attributes' => ['id' => 'note-row', 'class' => 'hide extra']]);
        $form->addDecorator('shown', 'tag', ['attributes' => ['id' => 'shown-row', 'class' => '']]);

        $elements = $this->byName((new TwigFormPresenter())->present($form));

        $this->assertEquals(['id' => 'note-row', 'hidden' => 'hidden', 'class' => 'extra'], $elements['note']['row_attributes']);
        $this->assertNull($elements['note']['decorators']);
        $this->assertEquals(['id' => 'shown-row'], $elements['shown']['row_attributes']);
    }

    public function testErrorsAreMarkedOnTheControl(): void
    {
        $form = $this->newForm();
        $form->addElement('text', 'name', 'Name');
        $form->setElementError('name', 'Name is wrong');

        $view = (new TwigFormPresenter())->present($form);
        $elements = $this->byName($view);

        $this->assertTrue((bool) $view['has_errors']);
        $this->assertEquals('Name is wrong', $elements['name']['error']);
        $this->assertEquals('true', $elements['name']['attributes']['aria-invalid']);
    }

    public function testClientRulesArePassedAsData(): void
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

        $this->assertEquals(3, count($rules));
        $this->assertEquals(['name' => 'name', 'type' => 'required', 'format' => null, 'message' => "Name's required", 'dependent' => null], $rules[0]);
        $this->assertEquals('maxlength', $rules[1]['type']);
        $this->assertEquals(10, $rules[1]['format']);
        $this->assertEquals(
            [
                'name' => 'server',
                'type' => 'required',
                'format' => null,
                'message' => 'Server is required',
                'dependent' => null,
                'when' => ['name' => 'mode', 'value' => 'streaming'],
            ],
            $rules[2],
        );
    }

    public function testFrozenFieldsHaveNoClientRules(): void
    {
        $form = $this->newForm();
        $form->addElement('text', 'name', 'Name');
        $form->addElement('text', 'other', 'Other');
        $form->addRule('name', 'Name is required', 'required', null, 'client');
        $form->addRule('other', 'Other is required', 'required', null, 'client');
        $form->freeze(['name']);

        $rules = (new TwigFormPresenter())->present($form)['rules'];

        $this->assertEquals(['other'], array_column($rules, 'name'));
    }

    public function testClientOnlyRulesWithoutOtherClientRules(): void
    {
        $form = $this->newForm();
        $form->addElement('text', 'name', 'Name');
        $form->addRule('name', 'Name is required', 'required');
        $form->addClientRule('name', 'Name is required', 'required');

        $rules = (new TwigFormPresenter())->present($form)['rules'];

        $this->assertEquals(1, count($rules));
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
