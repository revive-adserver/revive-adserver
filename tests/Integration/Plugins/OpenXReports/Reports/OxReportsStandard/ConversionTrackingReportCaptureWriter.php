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

namespace RV\Tests\Integration\Plugins\OpenXReports\Reports\OxReportsStandard;

class ConversionTrackingReportCaptureWriter
{
    public $rows;

    public function createReportWorksheet(...$args)
    {
    }

    public function createReportSection($worksheet, $name, $headers, $rows, ...$args)
    {
        $this->rows = $rows;
    }
}
