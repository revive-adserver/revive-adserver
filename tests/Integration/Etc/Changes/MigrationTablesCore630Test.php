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

namespace RV\Tests\Integration\Etc\Changes;

use PEAR;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests that migration 630 adds the zone types of plugins, and sets those of the video zones
 */
#[Group('mig')]
class MigrationTablesCore630Test extends MigrationTestCase
{
    public function testAddExtZoneType(): void
    {
        $this->assertTrue($this->initDatabase(629, ['zones']));
        $table = $this->oDbh->quoteIdentifier($this->getPrefix() . 'zones', true);
        foreach ([1 => 0, 2 => 2, 3 => 6, 4 => 7] as $zoneId => $delivery) {
            $result = $this->oDbh->exec("INSERT INTO {$table} (zoneid, zonename, description, delivery, ad_selection, chain, prepend, append, updated, what) VALUES ({$zoneId}, 'Zone', '', {$delivery}, '', '', '', '', '2026-12-28 00:00:00', '')");
            $this->assertFalse(PEAR::isError($result));
        }

        $this->upgradeToVersion(630);

        $this->assertSame([
            null,
            null,
            'zoneTypes:vastInlineBannerTypeHtml:inline',
            'zoneTypes:vastOverlayBannerTypeHtml:overlay',
        ], $this->oDbh->queryCol("SELECT ext_zonetype FROM {$table} ORDER BY zoneid"));
        $this->assertEquals([0, 2, 6, 7], $this->oDbh->queryCol("SELECT delivery FROM {$table} ORDER BY zoneid"));
    }
}
