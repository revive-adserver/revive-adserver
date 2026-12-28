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

namespace RV\Tests\Integration\Max\Dal\DataObjects;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\DalTestCase;
use DataGenerator;
use OA_Dal;
use DataObjects_Banners;

require_once MAX_PATH . '/lib/OA/Dal.php';
require_once MAX_PATH . '/lib/max/Dal/DataObjects/Banners.php';
/**
 * A class for testing non standard DataObjects_Banners methods
 *
 * @package    MaxDal
 * @subpackage TestSuite
 *
 */
#[Group('dal')]
class BannersTest extends DalTestCase
{
    protected function tearDown(): void
    {
        DataGenerator::cleanUp(['ad_zone_assoc', 'images']);
    }

    public function testDuplicate(): void
    {
        $GLOBALS['strCopyOf'] = 'Copy of ';
        $filename = 'test.gif';

        $doBanners = OA_Dal::factoryDO('banners');
        $doBanners->filename = $filename;
        $doBanners->storagetype = 'sql';
        $doBanners->acls_updated = '2007-04-03 19:28:06';

        $id1 = DataGenerator::generateOne($doBanners, true);

        $doBanners = OA_Dal::staticGetDO('banners', $id1);
        $doMockBanners = $this->createPartialMock(DataObjects_Banners::class, ['_imageDuplicate']);
        $doMockBanners->init();
        $doMockBanners->setFrom($doBanners);
        $doMockBanners->bannerid = $doBanners->bannerid; // setFrom() doesn't copy primary key
        $doMockBanners->expects($this->once())->method('_imageDuplicate')->willReturn($filename);
        $id2 = $doMockBanners->duplicate();

        $this->assertNotEmpty($id2);
        $this->assertNotEquals($id1, $id2);

        $doBanners1 = OA_Dal::staticGetDO('banners', $id1);
        $doBanners2 = OA_Dal::staticGetDO('banners', $id2);
        // assert they are equal (but without comparing primary key)
        $this->assertNotEqualDataObjects($this->stripKeys($doBanners1), $this->stripKeys($doBanners2));

        // Test that the only difference is their description
        $doBanners1->description = $doBanners2->description = null;
        $this->assertEqualDataObjects($this->stripKeys($doBanners1), $this->stripKeys($doBanners2));
    }

    private function createBanner($storageType, $fileName, $campaignId = null)
    {
        $doBanners = OA_Dal::factoryDO('banners');
        $doBanners->storagetype = $storageType;
        $doBanners->filename = $fileName;
        $doBanners->acls_updated = '2007-04-03 19:28:06';
        if ($campaignId) {
            $doBanners->campaignid = $campaignId;
        }

        return DataGenerator::generateOne($doBanners, true);
    }

    private function deleteBanner($bannerId)
    {
        $doBanners = OA_Dal::factoryDO('banners');
        $doBanners->bannerid = $bannerId;
        $this->assertEquals(1, $doBanners->delete());
    }

    public function testDeleteSqlImage(): void
    {
        // The image is deleted with its banner
        $this->assertEquals('test.gif', phpAds_ImageStore('sql', 'test.gif', 'contents'));
        $bannerId = $this->createBanner('sql', 'test.gif');
        $this->deleteBanner($bannerId);
        $this->assertFalse(phpAds_ImageRetrieve('sql', 'test.gif'));

        // Banners of other types don't own the image, even if they have its name
        phpAds_ImageStore('sql', 'test.gif', 'contents');
        $bannerId = $this->createBanner('sql', 'test.gif');
        foreach (['html', 'url', 'txt', 'web'] as $storageType) {
            $this->deleteBanner($this->createBanner($storageType, 'test.gif'));
            $this->assertEquals('contents', phpAds_ImageRetrieve('sql', 'test.gif'));
        }

        // The image is only deleted with the last SQL banner that uses it
        $otherId = $this->createBanner('sql', 'test.gif');
        $this->createBanner('html', 'test.gif');
        $this->deleteBanner($bannerId);
        $this->assertEquals('contents', phpAds_ImageRetrieve('sql', 'test.gif'));
        $this->deleteBanner($otherId);
        $this->assertFalse(phpAds_ImageRetrieve('sql', 'test.gif'));
    }

    public function testDeleteSqlImageWithCampaign(): void
    {
        phpAds_ImageStore('sql', 'shared.gif', 'contents');
        phpAds_ImageStore('sql', 'kept.gif', 'contents');

        $campaignId = DataGenerator::generateOne('campaigns', true);
        $this->createBanner('sql', 'shared.gif', $campaignId);
        $this->createBanner('sql', 'shared.gif', $campaignId);
        $this->createBanner('sql', 'kept.gif', $campaignId);
        $this->createBanner('sql', 'kept.gif', DataGenerator::generateOne('campaigns', true));

        $doCampaigns = OA_Dal::factoryDO('campaigns');
        $doCampaigns->campaignid = $campaignId;
        $this->assertEquals(1, $doCampaigns->delete());

        // Both banners using the first image are gone
        $this->assertFalse(phpAds_ImageRetrieve('sql', 'shared.gif'));
        $this->assertEquals('contents', phpAds_ImageRetrieve('sql', 'kept.gif'));
    }

    public function testInsert(): void
    {
        $doBanners = OA_Dal::factoryDO('banners');
        $doBanners->acls_updated = '2007-04-03 19:28:06';
        $bannerId = DataGenerator::generateOne($doBanners, true);
        $doAdZoneAssoc = OA_Dal::factoryDO('ad_zone_assoc');
        $doAdZoneAssoc->ad_id = $bannerId;
        $doAdZoneAssoc->zone_id = 0;
        $this->assertTrue((bool) $doAdZoneAssoc->find());
        $this->assertTrue((bool) $doAdZoneAssoc->fetch());

        // Test creating a text ad. Ensure it is linked to zone 0 even though
        // zone 0 is not a text zone.
        $doBanners = OA_Dal::factoryDO('banners');
        $doBanners->acls_updated = '2007-04-03 19:28:06';
        $doBanners->contenttype = 'txt';
        $doBanners->storagetype = 'txt';
        $bannerId = DataGenerator::generateOne($doBanners, true);
        $doAdZoneAssoc = OA_Dal::factoryDO('ad_zone_assoc');
        $doAdZoneAssoc->ad_id = $bannerId;
        $doAdZoneAssoc->zone_id = 0;
        $this->assertTrue((bool) $doAdZoneAssoc->find());
        $this->assertTrue((bool) $doAdZoneAssoc->fetch());
    }
}
