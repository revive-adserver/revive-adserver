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
 * @package    MaxDal
 * @subpackage TestSuite
 */

namespace RV\Tests\Integration\Max;

use Admin_DA;
use DataGenerator;
use Language_Loader;
use OA_Dal;
use OA_DB;
use PEAR;
use PEAR_Error;
use PHPUnit\Framework\Attributes\Group;
use RV\Tests\DalTestCase;
use SqlBuilder;
use TestEnv;

require_once MAX_PATH . '/lib/max/Admin_DA.php';
require_once MAX_PATH . '/lib/pear/Date.php';
require_once MAX_PATH . '/lib/OA/Dal/DataGenerator.php';
require_once MAX_PATH . '/www/admin/lib-zones.inc.php';
Language_Loader::load();
/**
 * A class for testing the Admin_DA class.
 */
#[Group('dal')]
class AdminDATest extends DalTestCase
{
    public $campaignId;
    public $agencyId;
    public $agencyId2;
    public $aIds;
    public $bannerId;
    public $bannerId2;
    public $clientId;
    public $affiliateId;
    public $affiliateId2;
    public $zoneId;
    public $zoneId2;
    public $zoneId3;

    // +---------------------------------------+
    // | Utility methods                       |
    // |                                       |
    // | for db connections and last inserted  |
    // | IDs                                   |
    // +---------------------------------------+
    public $dbh = null;

    protected function setUp(): void
    {
        $this->dbh = OA_DB::singleton();

        parent::setUp();
    }

    public function getLastRecordInserted($tableName, $tableIndexField)
    {
        $conf = $GLOBALS['_MAX']['CONF'];
        $tableName = $conf['table']['prefix'] . $tableName;
        $sql = "SELECT MAX($tableIndexField) AS max FROM " . $this->dbh->quoteIdentifier($tableName, true);
        $result = $this->dbh->getRow($sql, [], DB_FETCHMODE_ASSOC);

        return (int) $result['max'];
    }

    public function _haveStats($array)
    {
        if (!is_array($array)) {
            return false;
        }
        $stats = each($array);
        return (is_array($stats)
                && isset($stats[1])
                && isset($stats[1]['sum_requests'])
                && isset($stats[1]['sum_views'])
                && isset($stats[1]['sum_clicks'])
                && isset($stats[1]['sum_conversions'])
        );
    }


    // +---------------------------------------+
    // | Test relational/constraint-related    |
    // | private methods                       |
    // +---------------------------------------+

    public function test_getStatsColumns(): void
    {
        $entities = [
            'ad',
            'advertiser',
            'agency',
            'placement',
            'publisher',
            'zone',
        ];
        foreach ($entities as $entity) {
            $ret = SqlBuilder::_getStatsColumns($entity);
            $this->assertTrue(is_array($ret));
            $this->assertEquals(5, count($ret)); //  each hash should have 5 elements
            $lastElement = array_pop($ret);
            //   last element should be the entity_id
            $this->assertEquals($entity . '_id', $lastElement);
        }
    }

    public function test_getColumns(): void
    {
        //  load hash representing data structure
        require MAX_PATH . '/tests/data/data.entities.php';
        foreach ($entities as $entity => $hash) {
            $ret = SqlBuilder::_getColumns($entity, [], true);
            // Sort! Database column order is not relevant
            $hash = sort($hash);
            $ret = sort($ret);
            $this->assertEquals($hash, $ret);
        }
    }

    public function test_getTables(): void
    {
        require MAX_PATH . '/tests/data/data.entities.php';
        foreach ($entities as $entity => $hash) {
            $ret = SqlBuilder::_getTables($entity, []);
            $this->assertTrue(is_array($ret));
            $this->assertTrue(count($ret) == 1);
            $keys = array_keys($ret);
            $vals = array_values($ret);
            $this->assertTrue(is_string($keys[0]));
            $this->assertTrue(!is_null($vals[0]));
        }
    }

    public function test_getLimitations(): void
    {
        require MAX_PATH . '/tests/data/data.entities.php';
        foreach ($entities as $entity => $hash) {
            $ret = SqlBuilder::_getLimitations($entity, array_flip($hash));
            $this->assertTrue(is_array($ret));
        }
    }

    // +---------------------------------------+
    // | Test SQL-related private methods      |
    // |                                       |
    // +---------------------------------------+
    public function test_insert(): void
    {
        $aVariables = [
            'affiliateid' => 23,
            'zonename' => 'foo',
            'description' => 'this is the desc',
            'ad_selection' => 0,
            'chain' => 0,
            'prepend' => 0,
            'append' => 0,
            'updated' => '2007-04-03 16:41:15',
        ];
        $ret = SqlBuilder::_insert('zones', $aVariables);
        $this->assertTrue(is_int($ret));
        $this->assertTrue($ret > 0);
    }

    public function test_select(): void
    {
        $this->markTestIncomplete('Not implemented');
    }

    //    $aActiveAdvertisers = Admin_DA::_getEntities('advertiser', $aParams


    // +---------------------------------------+
    // | Test public methods                   |
    // |                                       |
    // +---------------------------------------+

    // +---------------------------------------+
    // | placementZones                        |
    // +---------------------------------------+
    public function testAddPlacementZone(): void
    {
        // starting the transaction or subtransaction
        TestEnv::startTransaction();

        $ret = Admin_DA::addPlacementZone(['zone_id' => 1, 'placement_id' => 2]);
        $this->assertTrue(is_int($ret));
        $this->assertTrue($ret > 0);

        TestEnv::rollbackTransaction();
    }

    public function testPlacementZones(): void
    {
        TestEnv::startTransaction();

        $ret = Admin_DA::addPlacementZone(['zone_id' => random_int(1, 999), 'placement_id' => random_int(1, 999)]);
        $this->assertTrue(is_int($ret));
        $this->assertTrue($ret > 0);

        $retVar = Admin_DA::getPlacementZones(['placement_zone_assoc_id' => $ret]);

        $this->assertTrue(is_array($retVar[$ret]));
        TestEnv::rollbackTransaction();
    }

    // +---------------------------------------+
    // | limitations                           |
    // +---------------------------------------+
    public function testGetDeliveryLimitations(): void
    {
        //  FIXME: needs real data

        TestEnv::startTransaction();

        $ret = Admin_DA::getDeliveryLimitations(['zone_id' => 1, 'placement_id' => 2]);
        $this->assertTrue(is_array($ret));

        TestEnv::rollbackTransaction();
    }


    public function testGetVariables(): void
    {
        $variableId = Admin_DA::addVariable([
            'trackerid' => random_int(1, 999),
            'name' => 'foo',
            'description' => 'bar',
            'datatype' => 'string',
            'purpose' => 'basket_value',
        ]);
        $this->assertTrue(is_int($variableId));
        $retVar = Admin_DA::getVariables(['variableid' => $variableId]);
        $this->assertTrue(is_array($retVar[$variableId]));
    }


    public function testAddVariable(): void
    {
        TestEnv::startTransaction();

        $ret = Admin_DA::addVariable([
            'trackerid' => random_int(1, 999),
            'name' => 'foo',
            'description' => 'bar',
            'datatype' => 'string',
            'purpose' => 'basket_value',
        ]);
        $this->assertTrue(is_int($ret));
        $this->assertTrue($ret > 0);

        TestEnv::rollbackTransaction();
    }

    // +---------------------------------------+
    // | trackers                              |
    // +---------------------------------------+
    public function testGetTracker(): void
    {
        $id = Admin_DA::addTracker([
            'trackername' => 'foo',
            'description' => 'bar',
            'clientid' => 0,
            'appendcode' => 'a',
        ]);

        $ret = Admin_DA::getTracker($id);
        // should look like this
        /*
        Array
        (
            [advertiser_id] => 123
            [tracker_id] => 11
            [name] => sdfasdf
            [description] => desc
            [viewwindow] => 22
            [clickwindow] => 33
            [blockwindow] => 55
        )
        */
        $this->assertTrue(is_array($ret));
        $this->assertTrue((bool) count($ret));
        $this->assertTrue(array_key_exists('advertiser_id', $ret));
        $this->assertTrue(array_key_exists('tracker_id', $ret));
        $this->assertTrue(array_key_exists('name', $ret));
        $this->assertTrue(array_key_exists('description', $ret));
        $this->assertTrue(array_key_exists('viewwindow', $ret));
        $this->assertTrue(array_key_exists('clickwindow', $ret));
        $this->assertTrue(array_key_exists('blockwindow', $ret));
    }

    public function testAddTracker(): void
    {
        TestEnv::startTransaction();

        $ret = Admin_DA::addTracker([
            'trackername' => 'foo',
            'description' => 'bar',
            'clientid' => 0,
            'appendcode' => 'a',
        ]);
        $this->assertTrue(is_int($ret));
        $this->assertTrue($ret > 0);

        TestEnv::rollbackTransaction();
    }

    public function testDuplicateTracker(): void
    {
        TestEnv::startTransaction();

        $trackerId = Admin_DA::addTracker([
            'trackername' => 'foo',
            'description' => 'bar',
            'clientid' => 0,
            'appendcode' => 'a',
        ]);
        $this->assertTrue(is_int($trackerId));
        $this->assertTrue($trackerId > 0);

        $tracker1 = Admin_DA::getTracker($trackerId);

        $ret = Admin_DA::duplicateTracker($trackerId);
        $this->assertTrue(is_int($ret));
        $this->assertTrue($ret > 0);

        $tracker2 = Admin_DA::getTracker($trackerId);
        $this->assertTrue(is_array($tracker2));
        $this->assertTrue((bool) $ret);

        //  compare two trackers
        $this->assertEquals($tracker1, $tracker2);

        TestEnv::rollbackTransaction();
    }
    // +---------------------------------------+
    // | placements                            |
    // +---------------------------------------+
    public function testGetPlacement(): void
    {
        $id = Admin_DA::addPlacement([
            'campaignname' => 'foo',
            'clientid' => 0,
            'views' => random_int(1, 9999),
            'clicks' => random_int(1, 9999),
            'conversions' => random_int(1, 9999),
            'activate_time' => '2007-03-29 00:00:00',
            'expire_time' => '2007-04-10 23:59:59',
        ]);

        $ret = Admin_DA::getPlacement($id);

        // should look like this
        /*
        Array
        (
            [advertiser_id] => 123
            [placement_id] => 1
            [name] => mycampaign
            [active] => t
            [views] => -1
            [clicks] => -1
            [conversions] => -1
            [expire_time] => 2005-11-01 00:00:00
            [activate_time] =>
            [priority] => l
            [weight] => 1
            [target_impression] => 0
            [target_click] => 0
            [target_conversion] => 0
            [anonymous] => f
        )
        */
        $this->assertTrue(is_array($ret));
        $this->assertTrue((bool) count($ret));
        $this->assertTrue(array_key_exists('advertiser_id', $ret));
        $this->assertTrue(array_key_exists('placement_id', $ret));
        $this->assertTrue(array_key_exists('name', $ret));
        $this->assertTrue(array_key_exists('status', $ret));
        $this->assertTrue(array_key_exists('views', $ret));
        $this->assertTrue(array_key_exists('clicks', $ret));
        $this->assertTrue(array_key_exists('conversions', $ret));
        $this->assertTrue(array_key_exists('activate_time', $ret));
        $this->assertTrue(array_key_exists('expire_time', $ret));
        $this->assertTrue(array_key_exists('priority', $ret));
        $this->assertTrue(array_key_exists('weight', $ret));
        $this->assertTrue(array_key_exists('target_impression', $ret));
        $this->assertTrue(array_key_exists('target_click', $ret));
        $this->assertTrue(array_key_exists('target_conversion', $ret));
        $this->assertTrue(array_key_exists('anonymous', $ret));
    }

    public function testGetPlacements(): void
    {
        $id = Admin_DA::addPlacement([
            'campaignname' => 'foo',
            'clientid' => 0,
            'views' => random_int(1, 9999),
            'clicks' => random_int(1, 9999),
            'conversions' => random_int(1, 9999),
            'activate_time' => '2007-03-29 00:00:00',
            'expire_time' => '2007-04-10 23:59:59',
        ]);

        $res = Admin_DA::getPlacements(
            [
                'placement_id' => $id],
            true,
        );

        $this->assertTrue(is_array($res));
        $this->assertTrue((bool) count($res));
    }


    public function testDuplicatePlacement(): void
    {
        TestEnv::startTransaction();

        $placementId = Admin_DA::addPlacement([
            'campaignname' => 'foo',
            'clientid' => 0,
            'views' => random_int(1, 9999),
            'clicks' => random_int(1, 9999),
            'conversions' => random_int(1, 9999),
            'activate_time' => '2007-03-29 00:00:00',
            'expire_time' => '2007-04-10 23:59:59',
        ]);
        $this->assertTrue(is_int($placementId));
        $this->assertTrue($placementId > 0);

        $placement1 = Admin_DA::getPlacement($placementId);

        $ret = Admin_DA::duplicatePlacement($placementId);
        $this->assertTrue(is_int($ret));
        $this->assertTrue($ret > 0);

        $placement2 = Admin_DA::getPlacement($ret);
        $this->assertTrue(is_array($placement2));
        $this->assertTrue((bool) count($placement2));

        //  compare two placements
        unset($placement1['placement_id']);
        unset($placement2['placement_id']);
        unset($placement1['name']);
        unset($placement2['name']);
        $this->assertEquals($placement1, $placement2);

        TestEnv::rollbackTransaction();
    }
    // +---------------------------------------+
    // | agencies                              |
    // +---------------------------------------+
    public function testGetAgency(): void
    {
        TestEnv::startTransaction();

        $id = Admin_DA::addAgency([
            'name' => 'foo',
            'contact' => 'bar',
            'username' => 'user',
            'email' => 'agent@example.com',
        ]);

        $ret = Admin_DA::getAgency($id);

        // should look like this
        /*
        Array
        (
            [agency_id] => 1
            [name] => my agency
            [contact] => foo bar
            [email] => foo@example.com
            [username] => Ronald
            [password] => Reagan
            [permissions] => 33
            [language] => chinese
        )
        */
        $this->assertTrue(is_array($ret));
        $this->assertTrue((bool) count($ret));
        $this->assertTrue(array_key_exists('agency_id', $ret));
        $this->assertTrue(array_key_exists('name', $ret));
        $this->assertTrue(array_key_exists('contact', $ret));
        $this->assertTrue(array_key_exists('email', $ret));

        TestEnv::rollbackTransaction();
    }

    public function testGetAgencies(): void
    {
        TestEnv::startTransaction();

        $id = Admin_DA::addAgency([
            'name' => 'foo',
            'contact' => 'bar',
            'username' => 'user',
            'email' => 'agent@example.com',
        ]);

        $agencies = Admin_DA::getAgencies(['agency_id' => $id]);
        $this->assertTrue(count($agencies) == 1);
        $aKey = array_keys($agencies);
        $id = $aKey[0];
        $this->assertTrue(is_int($id));
        $this->assertTrue(is_array($agencies[$id]));
        $this->assertTrue(array_key_exists('agency_id', $agencies[$id]));
        $this->assertTrue(array_key_exists('name', $agencies[$id]));

        TestEnv::rollbackTransaction();
    }

    // +---------------------------------------+
    // | advertisers                           |
    // +---------------------------------------+

    // +---------------------------------------+
    // | ads                                   |
    // +---------------------------------------+
    // FIMXE: do duplicate and add methods
    public function testGetAd(): void
    {
        $id = Admin_DA::addAd([
            'campaignid' => random_int(1, 999),
            'active' => 't',
            'contenttype' => 'gif',
            'pluginversion' => random_int(1, 999),
            'htmltemplate' => '<html></html>',
            'htmlcache' => '<html><body></body></html>',
            'url' => 'http://www.openx.org',
            'bannertext' => 'text',
            'compiledlimitation' => '',
            'append' => '',
            'acls_updated' => '2007-04-11',
            'status' => 1, // Added for OX-5712
        ]);

        $ret = Admin_DA::getAd($id);
        // should look like this
        /*
        Array
        (
            [ad_id] => 1
            [placement_id] => 234234
            [active] => t
            [name] => desc
            [type] => sql
            [contenttype] => gif
            [pluginversion] => 1
            [filename] => sdfasdf
            [imageurl] => http://img.com
            [htmltemplate] => foo
            [htmlcache] => bar
            [width] => 5
            [height] => 6
            [weight] => 3
            [seq] => 1
            [target] =>
            [url] => http://localhost/phpMyAdmin/
            [alt] =>
            [status] =>
            [bannertext] => asdasdfad
            [adserver] =>
            [block] => 0
            [capping] => 0
            [session_capping] => 0
            [compiledlimitation] => asdfasdf
            [append] => asdfasdf
            [bannertype] => 2
            [alt_filename] =>
            [alt_imageurl] =>
            [alt_contenttype] => gif
            [prepend] =>
        )
        */
        $this->assertTrue(is_array($ret));
        $this->assertTrue((bool) count($ret));
        $this->assertTrue(array_key_exists('ad_id', $ret));
        $this->assertTrue(array_key_exists('placement_id', $ret));
        $this->assertTrue(array_key_exists('status', $ret));
        $this->assertEquals(1, $ret['status']);
        $this->assertTrue(array_key_exists('name', $ret));
        $this->assertTrue(array_key_exists('type', $ret));
        $this->assertTrue(array_key_exists('contenttype', $ret));
        $this->assertTrue(array_key_exists('pluginversion', $ret));
        $this->assertTrue(array_key_exists('filename', $ret));
        $this->assertTrue(array_key_exists('imageurl', $ret));
        $this->assertTrue(array_key_exists('htmltemplate', $ret));
        $this->assertTrue(array_key_exists('htmlcache', $ret));
        $this->assertTrue(array_key_exists('width', $ret));
        $this->assertTrue(array_key_exists('height', $ret));
        $this->assertTrue(array_key_exists('weight', $ret));
        $this->assertTrue(array_key_exists('seq', $ret));
        $this->assertTrue(array_key_exists('target', $ret));
        $this->assertTrue(array_key_exists('url', $ret));
        $this->assertTrue(array_key_exists('alt', $ret));
        $this->assertTrue(array_key_exists('status', $ret));
        $this->assertTrue(array_key_exists('bannertext', $ret));
        $this->assertTrue(array_key_exists('adserver', $ret));
        $this->assertTrue(array_key_exists('block', $ret));
        $this->assertTrue(array_key_exists('capping', $ret));
        $this->assertTrue(array_key_exists('session_capping', $ret));
        $this->assertTrue(array_key_exists('compiledlimitation', $ret));
        $this->assertTrue(array_key_exists('prepend', $ret));
        $this->assertTrue(array_key_exists('append', $ret));
        $this->assertTrue(array_key_exists('bannertype', $ret));
        $this->assertTrue(array_key_exists('alt_filename', $ret));
        $this->assertTrue(array_key_exists('alt_imageurl', $ret));
        $this->assertTrue(array_key_exists('alt_contenttype', $ret));
    }

    // +---------------------------------------+
    // | zones                                 |
    // +---------------------------------------+


    public function newZone()
    {
        $id = Admin_DA::addZone([
            'publisher_id' => random_int(1, 999),
            'type' => phpAds_ZoneBanner,
            'name' => 'myzone',
            'ad_selection' => '',
            'chain' => '',
            'prepend' => '',
            'append' => '',
        ]);
        return $id;
    }


    public function testAddZone(): void
    {
        $ret = $this->newZone();
        $this->assertTrue(is_int($ret));
        $this->assertTrue($ret > 0);
    }

    public function testGetZone(): void
    {
        $conf = $GLOBALS['_MAX']['CONF'];
        $dbh = OA_DB::singleton();

        $id = $this->newZone();
        $this->assertTrue(is_int($id));
        $this->assertTrue($id > 0);

        // Get zone record as control element
        $query = 'SELECT * FROM ' . $dbh->quoteIdentifier($conf['table']['prefix'] . 'zones', true) . ' WHERE zoneid = ' . $id;
        $aZone1 = $dbh->getRow($query);
        $this->assertTrue(is_array($aZone1));

        // Massage results so as to be comparable with Admin_DA::getZone()
        Admin_DA::_switch($aZone1, 'affiliateid', 'publisher_id');
        Admin_DA::_switch($aZone1, 'zonename', 'name');
        Admin_DA::_switch($aZone1, 'delivery', 'type');
        Admin_DA::_switch($aZone1, 'zoneid', 'zone_id');
        unset($aZone1['zonetype']);
        unset($aZone1['updated']);
        $aZone1 = array_filter($aZone1, fn ($value): bool => (string) $value !== '');
        $aZone2 = Admin_DA::getZone($id);

        /*
        Array
        (
            [zone_id] => 80
            [publisher_id] => 508
            [name] => toufreacli
            [type] => 3
            [description] =>
            [width] => 0
            [height] => 0
            [chain] =>
            [prepend] =>
            [append] =>
            [appendtype] => 0
            [forceappend] => f
            [inventory_forecast_type] => 0
        )
        */

        $this->assertTrue(is_array($aZone2));
        $this->assertTrue(count($aZone2) > 0);
        $this->assertTrue(array_key_exists('zone_id', $aZone2));
        $this->assertTrue(array_key_exists('publisher_id', $aZone2));
        $this->assertTrue(array_key_exists('name', $aZone2));
        $this->assertTrue(array_key_exists('type', $aZone2));
        $this->assertTrue(array_key_exists('description', $aZone2));
        $this->assertTrue(array_key_exists('width', $aZone2));
        $this->assertTrue(array_key_exists('height', $aZone2));
        $this->assertTrue(array_key_exists('chain', $aZone2));
        $this->assertTrue(array_key_exists('prepend', $aZone2));
        $this->assertTrue(array_key_exists('append', $aZone2));
        $this->assertTrue(array_key_exists('appendtype', $aZone2));
        $this->assertTrue(array_key_exists('forceappend', $aZone2));
        $this->assertTrue(array_key_exists('inventory_forecast_type', $aZone2));
        $this->assertTrue(array_key_exists('comments', $aZone2));
        $this->assertTrue(array_key_exists('block', $aZone2));
        $this->assertTrue(array_key_exists('capping', $aZone2));
        $this->assertTrue(array_key_exists('session_capping', $aZone2));
        $this->assertTrue(array_key_exists('show_capped_no_cookie', $aZone2));

        $aZone2 = array_filter($aZone2, fn ($value): bool => (string) $value !== '');
        $this->assertEquals($aZone1, $aZone2);
    }

    //  FIXME: why does getZones() have a v. different return type
    //  from getZone()?
    public function testGetZones(): void
    {
        $conf = $GLOBALS['_MAX']['CONF'];
        $dbh = OA_DB::singleton();

        $ret = $this->newZone();
        $this->assertTrue(is_int($ret));
        $this->assertTrue($ret > 0);

        //  get zone record as control element
        $query = 'SELECT * FROM ' . $dbh->quoteIdentifier($conf['table']['prefix'] . 'zones', true) . ' WHERE zoneid = ' . $ret;
        $aZone1 = $dbh->queryRow($query);
        $this->assertTrue(is_array($aZone1));

        //  massage results so as to be comparable with Admin_DA::getZone()
        Admin_DA::_switch($aZone1, 'affiliateid', 'publisher_id');
        Admin_DA::_switch($aZone1, 'zonename', 'name');
        Admin_DA::_switch($aZone1, 'delivery', 'type');
        Admin_DA::_switch($aZone1, 'zoneid', 'zone_id');
        unset($aZone1['zonetype']);
        unset($aZone1['appendtype']);
        unset($aZone1['forceappend']);
        unset($aZone1['inventory_forecast_type']);
        unset($aZone1['height']);
        unset($aZone1['width']);
        unset($aZone1['updated']);
        unset($aZone1['block']);
        unset($aZone1['capping']);
        unset($aZone1['session_capping']);
        unset($aZone1['rate']);
        unset($aZone1['pricing']);
        unset($aZone1['show_capped_no_cookie']);
        $aZone1 = array_filter($aZone1, fn ($value): bool => (string) $value !== '');

        $aZone1['ext_zonetype'] = null;

        $aZone2 = Admin_DA::getZones(['zone_id' => $ret]);
        /*
        Array
        (
            [80] => Array
                (
                    [zone_id] => 80
                    [publisher_id] => 508
                    [name] => toufreacli
                    [type] => 3
                )

        )
        */
        $this->assertTrue(is_array($aZone2[$ret]));
        $this->assertEquals($aZone1, $aZone2[$ret]);

        $zoneId = $this->newZone();
        $doZones = OA_Dal::staticGetDO('zones', $zoneId);
        $doZones->inventory_forecast_type = 5;
        $doZones->update();
        $aZone = Admin_DA::getZones(['zone_inventory_forecast_type' => 1]);
        $this->assertTrue((bool) $aZone); // The returned zone isn't null or false or empty.
    }

    public function testDuplicateZone(): void
    {
        $conf = $GLOBALS['_MAX']['CONF'];
        $dbh = OA_DB::singleton();
        $id = $this->newZone();
        $this->assertTrue(is_int($id));
        $this->assertTrue($id > 0);

        //  get zone record as control element
        $query = 'SELECT * FROM ' . $dbh->quoteIdentifier($conf['table']['prefix'] . 'zones', true) . ' WHERE zoneid = ' . $id;
        $aZone1 = $dbh->queryRow($query);
        $this->assertTrue(is_array($aZone1));


        $ret = Admin_DA::duplicateZone($id);
        $this->assertTrue(is_int($ret));
        $this->assertTrue($ret > 0);

        $query = 'SELECT * FROM ' . $dbh->quoteIdentifier($conf['table']['prefix'] . 'zones', true) . ' WHERE zoneid = ' . $ret;
        $aZone2 = $dbh->queryRow($query);
        $this->assertTrue(is_array($aZone2));

        //  unset zoneid and name as these are unique
        unset($aZone1['zoneid']);
        unset($aZone2['zoneid']);
        unset($aZone1['zonename']);
        unset($aZone2['zonename']);
        unset($aZone1['updated']);
        unset($aZone2['updated']);
        $this->assertEquals($aZone1, $aZone2);
    }

    public function testAddAdZone(): void
    {
        $this->_generateStats();
        $ret = Admin_DA::addAdZone(['zone_id' => $this->zoneId, 'ad_id' => $this->bannerId]);
        $this->assertTrue(is_int($ret));
        $this->assertTrue($ret > 0);
    }

    public function testAddAdZoneCrossAgency(): void
    {
        $this->_generateStats();
        $ret = Admin_DA::addAdZone(['zone_id' => $this->zoneId3, 'ad_id' => $this->bannerId]);
        $this->assertInstanceOf(PEAR_Error::class, $ret);
    }

    public function testCheckBannerType(): void
    {
        $this->_generateStats();
        $ret = Admin_DA::addAdZone(['zone_id' => $this->zoneId, 'ad_id' => $this->bannerId]);
        $this->assertTrue(is_int($ret));
        $this->assertTrue($ret > 0);

        //  attempt to add a HTML banner to a text zone which should fail
        $ret = Admin_DA::addAdZone(['zone_id' => $this->zoneId, 'ad_id' => $this->bannerId2]);
        $this->assertTrue((bool) PEAR::isError($ret));

        //  attempt to add a Text banner to a Email/Newsletter zone which should fail
        $ret = Admin_DA::addAdZone(['zone_id' => $this->zoneId2, 'ad_id' => $this->bannerId]);
        $this->assertTrue((bool) PEAR::isError($ret));
    }

    public function testCheckBannerZoneAdAssoc(): void
    {
        // sql banner with an email zone
        $aZone = [
            'type' => 4,
            'publisher_id' => 1,
            'zone_id' => 1,
            'name' => 'foo',
        ];
        $bannerType = 'sql';
        $contentType = 'gif';

        $ret = Admin_DA::_checkBannerZoneAdAssoc($aZone, $bannerType, $contentType);
        $this->assertFalse((bool) PEAR::isError($ret));

        // web banner (png) with an email zone
        $bannerType = 'web';
        $contentType = 'png';

        $ret = Admin_DA::_checkBannerZoneAdAssoc($aZone, $bannerType, $contentType);
        $this->assertFalse((bool) PEAR::isError($ret));

        // web banner (webp) with an email zone
        $bannerType = 'web';
        $contentType = 'webp';

        $ret = Admin_DA::_checkBannerZoneAdAssoc($aZone, $bannerType, $contentType);
        $this->assertFalse((bool) PEAR::isError($ret));

        // url banner (jpg) with an email zone
        $bannerType = 'url';
        $contentType = 'jpeg';

        $ret = Admin_DA::_checkBannerZoneAdAssoc($aZone, $bannerType, $contentType);
        $this->assertFalse((bool) PEAR::isError($ret));

        // html banner (swf) with an email zone
        $bannerType = 'html';

        PEAR::pushErrorHandling(null);
        $ret = Admin_DA::_checkBannerZoneAdAssoc($aZone, $bannerType);
        PEAR::popErrorHandling();
        $this->assertTrue((bool) PEAR::isError($ret));
    }

    public function testEmailZoneRestoresErrorHandling(): void
    {
        $this->_generateStats();
        $campaign = OA_Dal::staticGetDO('campaigns', $this->campaignId);
        $campaign->activate_time = null;
        $campaign->expire_time = null;
        $campaign->update();

        try {
            $this->assertEmailZoneErrorHandling(MAX_ERROR_EMAILNODATES);

            $campaign->activate_time = '2026-01-01 00:00:00';
            $campaign->expire_time = '2026-02-01 00:00:00';
            $campaign->update();
            $this->assertEmailZoneErrorHandling(null);

            $otherCampaign = OA_Dal::factoryDO('campaigns');
            $otherCampaign->clientid = $this->clientId;
            $otherCampaign->activate_time = $campaign->activate_time;
            $otherCampaign->expire_time = $campaign->expire_time;
            $otherCampaignId = DataGenerator::generateOne($otherCampaign);
            $banner = OA_Dal::factoryDO('banners');
            $banner->campaignid = $otherCampaignId;
            $bannerId = DataGenerator::generateOne($banner);
            $association = OA_Dal::factoryDO('ad_zone_assoc');
            $association->zone_id = $this->zoneId2;
            $association->ad_id = $bannerId;
            DataGenerator::generateOne($association);
            $this->assertEmailZoneErrorHandling(MAX_ERROR_EXISTINGCAMPAIGNFORDATES);
        } finally {
            DataGenerator::cleanUp();
        }
    }

    private function assertEmailZoneErrorHandling($expectedError)
    {
        $errors = 0;
        PEAR::pushErrorHandling(PEAR_ERROR_CALLBACK, static function () use (&$errors) {
            $errors++;
        });
        $stack = $GLOBALS['_PEAR_error_handler_stack'];
        try {
            $result = Admin_DA::_checkEmailZoneAdAssoc($this->zoneId2, $this->campaignId);
            if ($expectedError === null) {
                $this->assertSame(true, $result);
            } else {
                $this->assertInstanceOf(PEAR_Error::class, $result);
                $this->assertEquals($expectedError, $result->getCode());
            }
            $this->assertSame($GLOBALS['_PEAR_error_handler_stack'], $stack, 'Email zone validation must balance PEAR handlers on every return path');
            PEAR::raiseError('Error handler restoration probe');
            $this->assertEquals(1, $errors, 'The caller error handler must still receive errors');
        } finally {
            // Also restore the test environment when testing the broken implementation.
            while (count($GLOBALS['_PEAR_error_handler_stack']) > count($stack)) {
                PEAR::popErrorHandling();
            }
            PEAR::popErrorHandling();
        }
    }

    public function testdeleteAdZones(): void
    {
        $this->_generateStats();
        $ret = Admin_DA::addAdZone(['zone_id' => $this->zoneId, 'ad_id' => $this->bannerId]);
        $this->assertTrue(is_int($ret));
        $this->assertTrue($ret > 0);
        Admin_DA::deleteAdZones(['zone_id' => $this->zoneId, 'ad_id' => $this->bannerId]);
    }

    // +---------------------------------------+
    // | Test helper methods                   |
    // |                                       |
    // +---------------------------------------+
    public function test_Switch(): void
    {
        $input = [
            'fooName' => 'fooValue',
            'barName' => 'barValue'];
        $name = 'fooName';
        $legacyName = 'replacedFooName';
        $output = $input;
        Admin_DA::_switch($output, $name, $legacyName);

        //  determine that the desired field name has been removed
        $this->assertTrue(!array_key_exists($name, $output));

        //  determine that the legacy name has been inserted
        $this->assertTrue(array_key_exists($legacyName, $output));

        //  make sure extra keys not altered
        $this->assertTrue(array_key_exists('barName', $output));

        //  make sure existing value has new key
        $this->assertEquals('fooValue', $output[$legacyName]);

        //  assert key swapped successfully
        $this->assertEquals($input[$name], $output[$legacyName]);
    }


    //  the 3rd arg to any DA call sets the key value of the returned array
    //  this tests that all possible  keys are set correctly
    public function testReturnByColumnType(): void
    {
        $id = Admin_DA::addPlacement([
            'campaignname' => 'foo',
            'clientid' => 0,
            'views' => random_int(1, 9999),
            'clicks' => random_int(1, 9999),
            'conversions' => random_int(1, 9999),
            'activate_time' => '2007-03-29 00:00:00',
            'expire_time' => '2007-04-10 23:59:59',
        ]);

        $ret = Admin_DA::getPlacements(
            [
                'placement_id' => $id],
            true,
        );
        $stats = each($ret);
        foreach ($stats[1] as $k => $v) {
            $tmp = Admin_DA::getPlacements(
                [
                    'placement_id' => $id],
                true,
                $k,
            );
            $resKey = each($tmp);
            $this->assertEquals($v, $resKey['key']);
        }

        $this->assertTrue(is_array($ret));
        $this->assertTrue((bool) count($ret));
    }

    public function test_getUniqueName(): void
    {
        $entities = [];
        for ($x = 0; $x < 20; $x++) {
            $entities[] = ['name' => 'foo_' . $x];
        }
        $control = ['name' => 'foo_7'];
        $orig = $control;
        Admin_DA::_getUniqueName($control, $entities, 'copy');
        $this->assertTrue(is_array($control));
        $this->assertTrue(array_key_exists('name', $control));
        $this->assertNotEquals($orig, $control);
    }

    // +---------------------------------------+
    // | Test cache methods                    |
    // |                                       |
    // +---------------------------------------+

    public function testFromCacheGetPlacements(): void
    {
        $id = Admin_DA::addPlacement([
            'campaignname' => 'foo',
            'clientid' => 0,
            'views' => random_int(1, 9999),
            'clicks' => random_int(1, 9999),
            'conversions' => random_int(1, 9999),
            'activate_time' => '2007-03-29 00:00:00',
            'expire_time' => '2007-04-10 23:59:59',
        ]);

        $ret = Admin_DA::fromCache('getPlacements', [
            'placement_id' => $id]);
        $this->assertTrue(is_array($ret));
        $this->assertTrue((bool) count($ret));

        $stats = each($ret);
        $this->assertTrue(is_array($stats));
        if (is_array($stats)) {
            $this->assertTrue(array_key_exists('advertiser_id', $stats[1]));
            $this->assertTrue(array_key_exists('placement_id', $stats[1]));
            $this->assertTrue(array_key_exists('name', $stats[1]));
            $this->assertTrue(array_key_exists('status', $stats[1]));
        }
    }

    public function testFromCacheGetPlacement(): void
    {
        $id = Admin_DA::addPlacement([
            'campaignname' => 'foo',
            'clientid' => 0,
            'views' => random_int(1, 9999),
            'clicks' => random_int(1, 9999),
            'conversions' => random_int(1, 9999),
            'activate_time' => '2007-03-29 00:00:00',
            'expire_time' => '2007-04-10 23:59:59',
        ]);

        $res = Admin_DA::fromCache('getPlacement', $id);
        $this->assertTrue(is_array($res));
        $this->assertTrue((bool) count($res));
    }

    // +---------------------------------------+
    // | Test stats methods                    |
    // |                                       |
    // +---------------------------------------+
    public function testGetPlacementsStats(): void
    {
        $this->_generateStats();
        $ret = Admin_DA::getPlacementsStats(['advertiser_id' => $this->clientId]);
        $this->assertTrue((bool) $this->_haveStats($ret));
        /*
        Array
        (
            [advertiser_id] => 1
            [placement_id] => 1
            [name] => test  campaign
            [active] => t
            [num_children] => 1
            [sum_requests] => 13009
            [sum_views] => 9439
            [sum_clicks] => 14123
            [sum_conversions] => 11575
        )
        */
    }

    public function testGetPlacementsStatsTwoParams(): void
    {
        $this->_generateStats();
        $ret = Admin_DA::getPlacementsStats(['advertiser_id' => $this->clientId, 'placement_id' => $this->campaignId]);
        $this->assertTrue((bool) $this->_haveStats($ret));
    }

    public function testGetAdvertisersStats(): void
    {
        $this->_generateStats();
        $ret = Admin_DA::getAdvertisersStats(['agency_id' => $this->agencyId]);
        $this->assertTrue((bool) $this->_haveStats($ret));
    }

    public function testGetPublishersStats(): void
    {
        $this->_generateStats();
        $ret = Admin_DA::getPublishersStats(['agency_id' => $this->agencyId]);
        $this->assertTrue((bool) $this->_haveStats($ret));
    }

    public function testGetZonesStats(): void
    {
        $this->_generateStats();
        $ret = Admin_DA::getZonesStats(['publisher_id' => $this->affiliateId]);
        $this->assertTrue((bool) $this->_haveStats($ret));
    }

    public function testGetAdsStats(): void
    {
        $this->_generateStats();
        $ret = Admin_DA::getAdsStats(['placement_id' => $this->campaignId]);
        $this->assertTrue((bool) $this->_haveStats($ret));
    }

    public function testEntityStatisticsTotals(): void
    {
        $this->_generateStats();
        $doStats = OA_Dal::factoryDO('data_summary_ad_hourly');
        $table = $this->dbh->quoteIdentifier($doStats->tableName(), true);
        $expected = $this->dbh->queryRow(
            "SELECT SUM(requests) AS sum_requests, SUM(impressions) AS sum_views, SUM(clicks) AS sum_clicks, SUM(conversions) AS sum_conversions FROM $table WHERE ad_id = "
            . $this->dbh->quote($this->bannerId, 'integer') . ' AND zone_id = ' . $this->dbh->quote($this->zoneId, 'integer'),
        );

        $entities = [
            'agency' => [$this->agencyId, ['agency_id' => $this->agencyId]],
            'advertiser' => [$this->clientId, ['agency_id' => $this->agencyId]],
            'placement' => [$this->campaignId, ['advertiser_id' => $this->clientId]],
            'ad' => [$this->bannerId, ['placement_id' => $this->campaignId]],
            'publisher' => [$this->affiliateId, ['agency_id' => $this->agencyId]],
            'zone' => [$this->zoneId, ['publisher_id' => $this->affiliateId]],
        ];
        foreach ($entities as $entity => [$id, $params]) {
            $actual = Admin_DA::_getEntitiesStats($entity, $params);
            $this->assertTrue(is_array($actual), "Statistics query succeeds for $entity");
            if (!is_array($actual)) {
                continue;
            }
            $this->assertEquals([$id], array_keys($actual), "Statistics retain the $entity ID as the result key");
            foreach ($expected as $column => $value) {
                $this->assertEquals($value, $actual[$id][$column], "$entity $column contains the recorded total");
            }
        }

        $zones = Admin_DA::getZonesStats(['publisher_id' => $this->affiliateId]);
        $ads = Admin_DA::getAdsStats(['placement_id' => $this->campaignId]);
        foreach ($expected as $column => $value) {
            $this->assertEquals($zones[$this->zoneId][$column], $value, "Zone $column is not silently replaced with zero");
            $this->assertEquals($ads[$this->bannerId][$column], $value, "Banner $column is not silently replaced with zero");
        }
    }

    // +---------------------------------------+
    // | Test cache stats methods              |
    // |                                       |
    // +---------------------------------------+
    //  all stats come from data_summary_ad_hourly
    public function testFromCacheGetPlacementsStats(): void
    {
        $this->_generateStats();

        $ret = Admin_DA::fromCache('getPlacementsStats', ['advertiser_id' => $this->clientId]);
        $this->assertTrue((bool) $this->_haveStats($ret));
    }

    public function testFromCacheGetAdvertisersStats(): void
    {
        $this->_generateStats();

        $res = Admin_DA::fromCache('getAdvertisersStats', ['agency_id' => $this->agencyId]);
        $this->assertTrue(is_array($res));
        $this->assertTrue((bool) count($res));
    }

    public function testFromCacheGetPublishersStats(): void
    {
        $this->_generateStats();

        $res = Admin_DA::fromCache('getPublishersStats', ['agency_id' => $this->agencyId]);
        $this->assertTrue(is_array($res));
        $this->assertTrue((bool) count($res));
    }

    public function testFromCacheGetZonesStats(): void
    {
        $this->_generateStats();

        $res = Admin_DA::fromCache('getZonesStats', ['publisher_id' => $this->affiliateId]);
        $this->assertTrue(is_array($res));
        $this->assertTrue((bool) count($res));
    }

    public function testFromCacheGetAdsStats(): void
    {
        $this->_generateStats();

        $res = Admin_DA::fromCache('getAdsStats', ['placement_id' => $this->campaignId]);
        $this->assertTrue(is_array($res));
        $this->assertTrue((bool) count($res));
    }

    public function _generateStats()
    {
        $this->aIds = TestEnv::loadData('data_summary_ad_hourly_001');
        $this->agencyId = $this->aIds['agency'][1];
        $this->agencyId2 = $this->aIds['agency'][2];
        $this->clientId = $this->aIds['clients'][1];
        $this->campaignId = $this->aIds['campaigns'][1];
        $this->bannerId = $this->aIds['banners'][1];
        $this->bannerId2 = $this->aIds['banners'][2];
        $this->affiliateId = $this->aIds['affiliates'][1];
        $this->affiliateId2 = $this->aIds['affiliates'][2];
        $this->zoneId = $this->aIds['zones'][1];
        $this->zoneId2 = $this->aIds['zones'][2];
        $this->zoneId3 = $this->aIds['zones'][3];
    }
}
