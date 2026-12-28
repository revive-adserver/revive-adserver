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

require_once MAX_PATH . '/lib/OA/Dal.php';
require_once MAX_PATH . '/lib/max/Dal/tests/util/DalUnitTestCase.php';
require_once MAX_PATH . '/lib/max/Dal/DataObjects/Banners.php';

/**
 * A class for testing non standard DataObjects_Banners methods
 *
 * @package    MaxDal
 * @subpackage TestSuite
 *
 */
class DataObjects_BannersTest extends DalUnitTestCase
{
    public function tearDown()
    {
        DataGenerator::cleanUp(['ad_zone_assoc', 'images']);
    }

    public function testDuplicate()
    {
        $GLOBALS['strCopyOf'] = 'Copy of ';
        $filename = 'test.gif';

        $doBanners = OA_Dal::factoryDO('banners');
        $doBanners->filename = $filename;
        $doBanners->storagetype = 'sql';
        $doBanners->acls_updated = '2007-04-03 19:28:06';

        $id1 = DataGenerator::generateOne($doBanners, true);

        $doBanners = OA_Dal::staticGetDO('banners', $id1);

        Mock::generatePartial(
            'DataObjects_Banners',
            $mockBanners = 'DataObjects_Banners' . rand(),
            ['_imageDuplicate'],
        );
        $doMockBanners = new $mockBanners($this);
        $doMockBanners->init();
        $doMockBanners->setFrom($doBanners);
        $doMockBanners->bannerid = $doBanners->bannerid; // setFrom() doesn't copy primary key
        $doMockBanners->setReturnValue('_imageDuplicate', $filename);
        // make sure image was duplicated as well
        $doMockBanners->expectOnce('_imageDuplicate');
        $id2 = $doMockBanners->duplicate(); // duplicate
        $doMockBanners->tally();

        $this->assertNotEmpty($id2);
        $this->assertNotEqual($id1, $id2);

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
        $this->assertTrue($doBanners->delete());
    }

    public function testDeleteSqlImage()
    {
        // The image is deleted with its banner
        $this->assertEqual(phpAds_ImageStore('sql', 'test.gif', 'contents'), 'test.gif');
        $bannerId = $this->createBanner('sql', 'test.gif');
        $this->deleteBanner($bannerId);
        $this->assertIdentical(phpAds_ImageRetrieve('sql', 'test.gif'), false);

        // Banners of other types don't own the image, even if they have its name
        phpAds_ImageStore('sql', 'test.gif', 'contents');
        $bannerId = $this->createBanner('sql', 'test.gif');
        foreach (['html', 'url', 'txt', 'web'] as $storageType) {
            $this->deleteBanner($this->createBanner($storageType, 'test.gif'));
            $this->assertEqual(phpAds_ImageRetrieve('sql', 'test.gif'), 'contents');
        }

        // The image is only deleted with the last SQL banner that uses it
        $otherId = $this->createBanner('sql', 'test.gif');
        $this->createBanner('html', 'test.gif');
        $this->deleteBanner($bannerId);
        $this->assertEqual(phpAds_ImageRetrieve('sql', 'test.gif'), 'contents');
        $this->deleteBanner($otherId);
        $this->assertIdentical(phpAds_ImageRetrieve('sql', 'test.gif'), false);
    }

    public function testDeleteSqlImageWithCampaign()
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
        $this->assertTrue($doCampaigns->delete());

        // Both banners using the first image are gone
        $this->assertIdentical(phpAds_ImageRetrieve('sql', 'shared.gif'), false);
        $this->assertEqual(phpAds_ImageRetrieve('sql', 'kept.gif'), 'contents');
    }

    public function testInsert()
    {
        $doBanners = OA_Dal::factoryDO('banners');
        $doBanners->acls_updated = '2007-04-03 19:28:06';
        $bannerId = DataGenerator::generateOne($doBanners, true);
        $doAdZoneAssoc = OA_Dal::factoryDO('ad_zone_assoc');
        $doAdZoneAssoc->ad_id = $bannerId;
        $doAdZoneAssoc->zone_id = 0;
        $this->assertTrue($doAdZoneAssoc->find());
        $this->assertTrue($doAdZoneAssoc->fetch());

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
        $this->assertTrue($doAdZoneAssoc->find());
        $this->assertTrue($doAdZoneAssoc->fetch());
    }
}
