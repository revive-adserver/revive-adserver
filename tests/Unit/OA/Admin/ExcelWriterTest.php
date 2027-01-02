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

namespace RV\Tests\Unit\OA\Admin;

use OA_Admin_ExcelWriter;
use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use Spreadsheet_Excel_Writer;
use Spreadsheet_Excel_Writer_Format;

require_once MAX_PATH . '/lib/OA/Admin/ExcelWriter.php';
/**
 * A class for testing the OA_Admin_ExcelWriter class.
 *
 * @package    OpenXAdmin
 * @subpackage TestSuite
 */
#[Group('admin')]
class ExcelWriterTest extends TestCase
{
    private $decimalFormatting;

    protected function setUp(): void
    {
        $this->decimalFormatting = $GLOBALS['excel_decimal_formatting'] ?? null;
        $GLOBALS['excel_decimal_formatting'] = '#,##0.00';
    }

    protected function tearDown(): void
    {
        if ($this->decimalFormatting === null) {
            unset($GLOBALS['excel_decimal_formatting']);
        } else {
            $GLOBALS['excel_decimal_formatting'] = $this->decimalFormatting;
        }
    }

    public function testUntrustedTextIsWrittenLiterally(): void
    {
        $writer = new OA_Admin_ExcelWriter();
        $workbook = new Spreadsheet_Excel_Writer();
        $workbook->setVersion(8);
        $writer->_setExcelWriter($workbook);
        $writer->createReportWorksheet('Report', '=1+1', ['@SUM(1,2)' => '=2+2'], ['=3+3']);
        $values = [
            '=CONCATENATE("Payout changed"," example.invalid")',
            '@SUM(1,2)',
            '=SUM({column0}{row})',
            'https://example.invalid/',
            'mailto:user@example.invalid',
            'internal:Sheet2!A1',
            'external:other.xls',
            '00123',
            '+1+1',
            '-1+1',
            "\t=1+1",
            '普通の名前',
        ];
        $writer->createReportSection('Report', '=4+4', ['=5+5' => 'text'], array_map(static fn ($value) => [$value], $values), 25, [1 => array_fill(0, count($values), false)]);
        [$types, $cells] = $this->readWorksheetRecords($writer->_worksheet['Report']);
        $this->assertFalse(in_array(0x0006, $types), 'No implicit formula records');
        $this->assertFalse(in_array(0x01B8, $types), 'No implicit hyperlink records');
        foreach ($cells as $cell) {
            $this->assertTrue(in_array($cell['type'], [0x00FD, 0x0201], true), 'Text and metadata must use BIFF shared strings or blank cells');
        }
        $strings = array_map(static fn ($key) => mb_convert_encoding(substr($key, 3), 'UTF-8', 'UTF-16LE'), array_keys($writer->_worksheet['Report']->_str_table));
        foreach (array_merge($values, ['=1+1', '@SUM(1,2)', '=2+2', '=3+3', '=4+4', '=5+5']) as $value) {
            $this->assertTrue(in_array($value, $strings, true), 'Preserved literal text: ' . $value);
        }
    }

    public function testExplicitFormulaAndLinkCells(): void
    {
        $writer = new OA_Admin_ExcelWriter();
        $workbook = new Spreadsheet_Excel_Writer();
        $workbook->setVersion(8);
        $writer->_setExcelWriter($workbook);
        $writer->createReportWorksheet('Report', 'Report', [], []);
        $row = $writer->_currentRow['Report'] + 2;
        $writer->createReportSection('Report', 'Mixed cells', ['Value' => 'text'], [
            [OA_Admin_ExcelWriter::formula('=SUM(B1:B2)')],
            [OA_Admin_ExcelWriter::link('https://example.invalid/', '=1+1')],
            [OA_Admin_ExcelWriter::link('https://example.invalid/')],
            ['=SUM(B1:B2)'],
            ['https://example.invalid/'],
        ]);
        [$types, $cells] = $this->readWorksheetRecords($writer->_worksheet['Report']);
        $this->assertEquals(0x0006, $cells[$row . ':1']['type'], 'Explicit formula produces a FORMULA record');
        foreach ([1, 2, 3, 4] as $offset) {
            $this->assertEquals(0x00FD, $cells[($row + $offset) . ':1']['type'], 'Link labels and ordinary text remain strings');
        }
        $this->assertEquals(1, count(array_filter($types, static fn ($type) => $type === 0x0006)));
        $this->assertEquals(2, count(array_filter($types, static fn ($type) => $type === 0x01B8)));
    }

    public function testNumericAndDateColumnsRemainNumeric(): void
    {
        $writer = new OA_Admin_ExcelWriter();
        $workbook = new Spreadsheet_Excel_Writer();
        $workbook->setVersion(8);
        $writer->_setExcelWriter($workbook);
        $writer->createReportWorksheet('Report', 'Report', [], []);
        $row = $writer->_currentRow['Report'] + 2;
        $headers = ['Name' => 'text', 'Count' => 'number', 'Amount' => 'decimal', 'Date' => 'datetime', 'Ratio' => 'percent0', 'Id' => 'id', 'Native number' => 'text'];
        $writer->createReportSection('Report', 'Numbers', $headers, [
            ['00123', '42', '-12.5', '45000.5', '0.25', '123', 7],
            [null, '=1+1', '@SUM(1,2)', false, '', 0, 1.5],
            ['0', '0', 0, null, '', 0, 0],
        ]);
        [$types, $cells] = $this->readWorksheetRecords($writer->_worksheet['Report']);
        $this->assertEquals(0x00FD, $cells[$row . ':1']['type'], 'Numeric-looking text retains its string type');
        foreach ([2 => 42, 3 => -12.5, 4 => 45000.5, 5 => 0.25, 6 => 123, 7 => 7] as $col => $value) {
            $this->assertEquals(0x0203, $cells[$row . ':' . $col]['type']);
            $this->assertEquals(unpack('evalue', substr($cells[$row . ':' . $col]['data'], 6))['value'], $value);
        }
        foreach ([2, 3, 4] as $col) {
            $this->assertEquals(0x00FD, $cells[($row + 1) . ':' . $col]['type'], 'Non-numeric input in numeric columns remains literal text');
        }
        foreach ([1, 5] as $col) {
            $this->assertEquals(0x0201, $cells[($row + 1) . ':' . $col]['type'], 'Null and empty strings produce BLANK records');
        }
        $this->assertEquals(0x00FD, $cells[($row + 2) . ':1']['type'], 'String zero remains text');
        foreach ([2, 3, 6, 7] as $col) {
            $this->assertEquals(0x0203, $cells[($row + 2) . ':' . $col]['type'], 'Numeric zero remains numeric');
        }
        foreach ([4 => 'datetime', 5 => 'percent0'] as $col => $format) {
            $cell = $cells[($row + 2) . ':' . $col];
            $this->assertEquals(0x0201, $cell['type']);
            $this->assertEquals(unpack('vformat', substr($cell['data'], 4, 2))['format'], $writer->getFormat([$format, 'border-bottom'])->getXfIndex(), 'Blank cells preserve column formatting');
        }
        $this->assertEquals(0x0203, $cells[($row + 1) . ':6']['type'], 'Zero remains numeric');
        $this->assertFalse(in_array(0x0006, $types), 'Numeric column formatting must not enable formulas');
    }

    private function readWorksheetRecords($worksheet): array
    {
        $data = $worksheet->getData();
        while (($chunk = $worksheet->getData()) !== '') {
            $data .= $chunk;
        }
        $types = [];
        $cells = [];
        for ($offset = 0; $offset + 4 <= strlen($data);) {
            $record = unpack('vtype/vlength', substr($data, $offset, 4));
            $payload = substr($data, $offset + 4, $record['length']);
            $types[] = $record['type'];
            if (in_array($record['type'], [0x00FD, 0x0201, 0x0203, 0x0006], true)) {
                $cell = unpack('vrow/vcol', $payload);
                $cells[$cell['row'] . ':' . $cell['col']] = ['type' => $record['type'], 'data' => $payload];
            }
            $offset += 4 + $record['length'];
        }
        return [$types, $cells];
    }

    /**
     * A method to test the getFormat() method.
     */
    public function testGetFormat(): void
    {
        $oExcelWriter = new OA_Admin_ExcelWriter();
        $workbook = new Spreadsheet_Excel_Writer();
        $oExcelWriter ->_setExcelWriter($workbook);

        // Test usual case
        $aFormat = [0 => "h1", 1 => "border-top", 2 => "border-left"];
        $result = $oExcelWriter->getFormat($aFormat);
        $this->assertInstanceOf(Spreadsheet_Excel_Writer_Format::class, $result);

        // One parameter is set to null
        $aFormat = [0 => null, 1 => "border-bottom"];
        $result = $oExcelWriter->getFormat($aFormat);
        $this->assertInstanceOf(Spreadsheet_Excel_Writer_Format::class, $result);

        // All parameters are set to null
        $aFormat = [0 => null];
        $result = $oExcelWriter->getFormat($aFormat);
        $this->assertNull($result);

        // Empty array
        $aFormat = [];
        $result = $oExcelWriter->getFormat($aFormat);
        $this->assertNull($result);

        // Not array
        $aFormat = null;
        $result = $oExcelWriter->getFormat($aFormat);
        $this->assertNull($result);
    }
}
