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

namespace RV\Tests\Unit\Max\Admin\UI\Field;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use Language_Loader;
use FieldFactory;
use OA_Admin_UI_Audit_DaySpanField;
use Admin_UI_DaySpanField;

require_once MAX_PATH . '/lib/max/Admin/UI/FieldFactory.php';
require_once MAX_PATH . '/lib/OA/Admin/UI/Field/AuditDaySpanField.php';
require_once MAX_PATH . '/lib/max/other/lib-userlog.inc.php';
#[Group('admin')]
class DaySpanFieldTest extends TestCase
{
    private $preferences;

    protected function setUp(): void
    {
        Language_Loader::load();
        Language_Loader::load('userlog');
        $this->preferences = $GLOBALS['pref'] ?? null;
        $GLOBALS['pref'] = ['ui_week_start_day' => 0];
    }

    protected function tearDown(): void
    {
        if (null === $this->preferences) {
            unset($GLOBALS['pref']);
        } else {
            $GLOBALS['pref'] = $this->preferences;
        }
    }

    public function testDisplayPreservesNormalPreset(): void
    {
        $field = (new FieldFactory())->newField('date-month');
        $field->_name = 'period';
        $field->setValue('last_month');

        $html = $this->renderField($field);

        $this->assertTrue(str_contains($html, "<option value='last_month' selected='selected'>"));
        $this->assertPresetIsScriptData($html, 'last_month');
    }

    public function testDisplayTreatsSavedPresetAsScriptData(): void
    {
        foreach ($this->getPayloads() as $preset) {
            $field = (new FieldFactory())->newField('date-month');
            $field->_name = 'period';
            $field->_fieldSelectionValue = $preset;

            $this->assertPresetIsScriptData($this->renderField($field), $preset);
        }
    }

    public function testAuditDisplayPreservesNormalPreset(): void
    {
        $field = new OA_Admin_UI_Audit_DaySpanField('period', 'last_month');
        $field->_fieldSelectionValue = 'all_events';

        $html = $this->renderField($field);

        $this->assertTrue(str_contains($html, "<option value='all_events' selected='selected'>"));
        $this->assertPresetIsScriptData($html, 'all_events');
    }

    public function testAuditDisplayTreatsSavedPresetAsScriptData(): void
    {
        foreach ($this->getPayloads() as $preset) {
            $field = new OA_Admin_UI_Audit_DaySpanField('period', 'last_month');
            $field->_fieldSelectionValue = $preset;

            $this->assertPresetIsScriptData($this->renderField($field), $preset);
        }
    }

    private function getPayloads(): array
    {
        return [
            "';}document.documentElement.dataset.triageReport='XSS';function dummy(){var x='",
            '</script><script>document.documentElement.dataset.triageReport="XSS"</script>',
            "quotes'\" & backslash\\ newline\n",
        ];
    }

    private function renderField(Admin_UI_DaySpanField $field): string
    {
        $field->_tabIndex = 1;
        ob_start();
        try {
            $field->display();
            return ob_get_contents();
        } finally {
            ob_end_clean();
        }
    }

    private function assertPresetIsScriptData(string $html, string $preset): void
    {
        $matched = preg_match("/document\\.getElementById\\('period_preset'\\)\\.value = ([^\\r\\n]+);/", $html, $matches);
        $this->assertEquals(1, $matched);
        if ($matched) {
            $decoded = json_decode($matches[1], true);
            $this->assertEquals(JSON_ERROR_NONE, json_last_error());
            $this->assertSame($decoded, $preset);
        }
        $this->assertEquals(1, substr_count($html, '<script'));
        $this->assertEquals(1, substr_count($html, '</script>'));
    }
}
