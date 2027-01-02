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

namespace RV\Tests\Integration\Xmlrpc\Php;

use OA_Dal;
use OA_Dll_ZoneInfo;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * The tests of the Zone webservice API, through the v2 client
 */
#[Group('api')]
#[RunTestsInSeparateProcesses]
class V2ZoneTest extends ZoneTestCase
{
    protected const API_VERSION = 2;

    public function testExtZoneType(): void
    {
        $type = 'zoneTypes:testZoneTypes:htmlOnly';
        $GLOBALS['_MAX']['CONF']['pluginPaths']['plugins'] = '/tests/data/plugins/';
        $GLOBALS['_MAX']['CONF']['pluginGroupComponents']['testZoneTypes'] = 1;

        $doAffiliates = OA_Dal::factoryDO('affiliates');
        $doAffiliates->agencyid = $this->agencyId;
        $this->assertTrue((bool) $doAffiliates->find(true));

        $oZone = new OA_Dll_ZoneInfo();
        $oZone->publisherId = (int) $doAffiliates->affiliateid;
        $oZone->zoneName = 'plugin zone';
        $oZone->extZoneType = $type;
        $zoneId = $this->oApi->addZone($oZone);
        $this->assertNotEmpty($zoneId);

        // What is read can be sent back
        $oZone = $this->oApi->getZone($zoneId);
        $this->assertSame([-1, $type], [(int) $oZone->type, $oZone->extZoneType]);
        $this->assertTrue($this->oApi->modifyZone($oZone));

        $oZone->type = 0;
        $this->assertApiFault(fn () => $this->oApi->modifyZone($oZone), 'must be -1 or omitted when');
        $oZone->type = null;
        $oZone->extZoneType = 'foo';
        $this->assertApiFault(fn () => $this->oApi->modifyZone($oZone), 'is not an available zone type: foo');

        $oZone->type = 0;
        $oZone->extZoneType = null;
        $this->assertTrue($this->oApi->modifyZone($oZone));
        $oZone = $this->oApi->getZone($zoneId);
        $this->assertSame([0, null], [(int) $oZone->type, $oZone->extZoneType]);
    }

    public function testSizes(): void
    {
        $GLOBALS['_MAX']['CONF']['pluginPaths']['plugins'] = '/tests/data/plugins/';
        $GLOBALS['_MAX']['CONF']['pluginGroupComponents']['testSizesZoneTypes'] = 1;

        $aTypes = array_column($this->oApi->getZoneTypes(), null, 'extZoneType');
        $this->assertEquals(
            ['width' => 300, 'height' => 250, 'name' => 'Medium <rectangle>'],
            $aTypes['zoneTypes:testSizesZoneTypes:sizes']['sizes'][0],
        );
    }

    public function testExtFields(): void
    {
        $GLOBALS['_MAX']['CONF']['pluginPaths']['plugins'] = '/tests/data/plugins/';
        $GLOBALS['_MAX']['CONF']['pluginGroupComponents']['testFieldsZoneTypes'] = 1;

        $aTypes = $this->oApi->getZoneTypes();
        $this->assertEquals([0, 3, 4, -1], array_column($aTypes, 'type'));

        $doAffiliates = OA_Dal::factoryDO('affiliates');
        $doAffiliates->agencyid = $this->agencyId;
        $this->assertTrue((bool) $doAffiliates->find(true));

        $oZone = new OA_Dll_ZoneInfo();
        $oZone->publisherId = (int) $doAffiliates->affiliateid;
        $oZone->extZoneType = $aTypes[3]['extZoneType'];
        $this->assertApiFault(fn () => $this->oApi->addZone($oZone), 'is required');

        $oZone->extFields = ['position' => 'top'];
        $zoneId = $this->oApi->addZone($oZone);
        $oZone = $this->oApi->getZone($zoneId);
        $this->assertSame(['position' => 'top'], $oZone->extFields);
        $this->assertTrue($this->oApi->modifyZone($oZone));
    }
}
