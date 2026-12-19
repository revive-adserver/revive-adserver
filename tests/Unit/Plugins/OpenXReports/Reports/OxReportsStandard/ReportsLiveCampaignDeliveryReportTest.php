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

namespace RV\Tests\Unit\Plugins\OpenXReports\Reports\OxReportsStandard;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use OX_Component;

require_once MAX_PATH . '/lib/max/Plugin.php';
#[Group('plg')]
class ReportsLiveCampaignDeliveryReportTest extends TestCase
{
    private string $pluginsPath;

    public $oPlugin;

    protected function setUp(): void
    {
        $this->pluginsPath = $GLOBALS['_MAX']['CONF']['pluginPaths']['plugins'];
        $GLOBALS['_MAX']['CONF']['pluginPaths']['plugins'] = '/plugins_repo/openXReports/plugins/';
        $this->oPlugin = OX_Component::factory('reports', 'oxReportsStandard', 'liveCampaignDeliveryReport');
    }

    protected function tearDown(): void
    {
        $GLOBALS['_MAX']['CONF']['pluginPaths']['plugins'] = $this->pluginsPath;
    }

    public function test_calculateTodaysPercentDifferenceWithoutPriorHourImpressions(): void
    {
        $result = $this->oPlugin->_calculateTodaysPercentDifference(0, 0, 0, 1, 0, 100);
        $this->assertFalse((bool) $result);
    }

    public function test_calculateTodaysPercentDifferenceWithPriorHourImpressions(): void
    {
        $result = $this->oPlugin->_calculateTodaysPercentDifference(10, 30, 15, 2, 50, 100);
        $this->assertEqualsWithDelta(-10, $result, 0.000001);
    }
}
