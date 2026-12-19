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

/**
 * A class for testing the RV_Sync class.
 *
 * @package    Revive Adserver
 * @subpackage TestSuite
 */

namespace RV\Tests\Unit\RV\Upgrade;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use RV\Upgrade\GeoIp2Migration;
use InvalidArgumentException;
use RV\Upgrade\Exception\DeliveryRuleDeletedException;

#[Group('util')]
class GeoIp2MigrationTest extends TestCase
{
    public function testMigrateError(): void
    {
        try {
            GeoIp2Migration::migrate([
                'foo' => 'bar',
            ]);
        } catch (InvalidArgumentException) {
            $this->assertTrue(true);
            return;
        }

        $this->fail('exception expected');
    }

    public function testMigrateAreacode(): void
    {
        try {
            GeoIp2Migration::migrate([
                'type' => 'deliveryLimitations:Geo:Areacode',
            ]);
        } catch (DeliveryRuleDeletedException) {
            $this->assertTrue(true);
            return;
        }

        $this->fail('exception expected');
    }

    public function testMigrateDma(): void
    {
        $this->assertEquals(
            [
                'type' => 'deliveryLimitations:Geo:UsMetro',
                'op' => 'x',
            ],
            GeoIp2Migration::migrate([
                'type' => 'deliveryLimitations:Geo:Dma',
                'op' => 'x',
            ]),
        );
    }

    public function testMigrateNetspeed(): void
    {
        $this->assertEquals(
            [
                'type' => 'deliveryLimitations:Geo:ConnectionType',
                'op' => 'x',
            ],
            GeoIp2Migration::migrate([
                'type' => 'deliveryLimitations:Geo:Netspeed',
                'op' => 'x',
            ]),
        );
    }

    public function testMigrateRegion(): void
    {
        // No change for US
        $this->assertEquals(
            [
                'type' => 'deliveryLimitations:Geo:Subdivision1',
                'op' => 'x',
                'data' => 'US|CA,NY',
            ],
            GeoIp2Migration::migrate([
                'type' => 'deliveryLimitations:Geo:Region',
                'op' => 'x',
                'data' => 'US|CA,NY',
            ]),
        );

        $this->assertEquals(
            [
                'type' => 'deliveryLimitations:Geo:Subdivision1',
                'op' => 'x',
                'data' => 'IT|36,77',
            ],
            GeoIp2Migration::migrate([
                'type' => 'deliveryLimitations:Geo:Region',
                'op' => 'x',
                'data' => 'IT|02,06',
            ]),
        );

        $this->assertEquals(
            [
                'type' => 'deliveryLimitations:Geo:Subdivision2',
                'op' => 'x',
                'data' => 'BE|VAN,VBR',
            ],
            GeoIp2Migration::migrate([
                'type' => 'deliveryLimitations:Geo:Region',
                'op' => 'x',
                'data' => 'BE|02,01',
            ]),
        );

        $this->assertEquals(
            [
                'type' => 'deliveryLimitations:Geo:Subdivision1',
                'op' => 'x',
                'data' => 'TW|KHH',
            ],
            GeoIp2Migration::migrate([
                'type' => 'deliveryLimitations:Geo:Region',
                'op' => 'x',
                'data' => 'TW|02',
            ]),
        );

        $this->assertEquals(
            [
                'type' => 'deliveryLimitations:Geo:Subdivision1',
                'op' => 'x',
                'data' => 'CN|FJ',
            ],
            GeoIp2Migration::migrate([
                'type' => 'deliveryLimitations:Geo:Region',
                'op' => 'x',
                'data' => 'TW|01',
            ]),
        );

        // Lose the region that has been moved to another country
        $this->assertEquals(
            [
                'type' => 'deliveryLimitations:Geo:Subdivision1',
                'op' => 'x',
                'data' => 'TW|KHH',
            ],
            GeoIp2Migration::migrate([
                'type' => 'deliveryLimitations:Geo:Region',
                'op' => 'x',
                'data' => 'TW|01,02',
            ]),
        );
    }
}
