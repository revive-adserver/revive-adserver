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

namespace RV\Tests\Integration\OA\Dal\Delivery;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use DataGenerator;
use TestEnv;
use OA_DB;
use mysqli;
use PgSql\Connection;
use OA_Dal;
use DB_DataObject_Cast;

require_once MAX_PATH . '/lib/OA/Dal/DataGenerator.php';
require_once MAX_PATH . '/lib/max/Dal/Delivery.php';
require_once MAX_PATH . '/lib/max/Delivery/cache.php';
require_once MAX_PATH . '/lib/pear/DB/DataObject/Cast.php';
require_once 'Log.php';
// pgsql execution time before refactor: 132.33s
// pgsql execution time after refactor: 20.217s
/**
 * A class for testing the Delivery Engine DAL class.
 *
 * @package    OpenXDal
 * @subpackage TestSuite
 *
 * This method combines and replaces the previously separate mysql and pgsql tests
 */
#[Group('dal')]
class DeliveryDBTest extends TestCase
{
    public $oDbh;
    public $prefix;
    public $aIds;

    private static $aFixtureIds;

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        self::$aFixtureIds = TestEnv::loadData('delivery_001', 'mdb2schema');
    }

    /** @var mixed The delivery cache expiry before the test */
    private mixed $deliveryCacheExpiry;

    protected function tearDown(): void
    {
        // Every cache entry would be expired for the next classes
        $GLOBALS['OA_Delivery_Cache']['expiry'] = $this->deliveryCacheExpiry;
    }

    protected function setUp(): void
    {
        $this->oDbh = OA_DB::singleton();
        $this->prefix = $GLOBALS['_MAX']['CONF']['table']['prefix'];
        $this->aIds = self::$aFixtureIds;

        // Disable caching
        $this->deliveryCacheExpiry = $GLOBALS['OA_Delivery_Cache']['expiry'];
        $GLOBALS['OA_Delivery_Cache']['expiry'] = -1;

        MAX_Dal_Delivery_Include();

        parent::setUp();
    }

    /**
     * A private method to close delivery connection after tests are run
     *
     */
    public function _testCloseConnection()
    {
        if ($this->oDbh->dbsyntax == 'pgsql') {
            if (!empty($GLOBALS['_MAX']['ADMIN_DB_LINK'])) {
                pg_close($GLOBALS['_MAX']['ADMIN_DB_LINK']);
                unset($GLOBALS['_MAX']['ADMIN_DB_LINK']);
            }
        }
    }

    /**
     * establish a singleton connection to the database
     *
     */
    public function test_OA_Dal_Delivery_connect(): void
    {
        $GLOBALS['_MAX']['ADMIN_DB_LINK'] = OA_Dal_Delivery_connect();
        if ($GLOBALS['_MAX']['CONF']['database']['type'] == 'mysqli') {
            $this->assertTrue($GLOBALS['_MAX']['ADMIN_DB_LINK'] instanceof mysqli);
        } else {
            // PHP 8.1+
            $this->assertTrue($GLOBALS['_MAX']['ADMIN_DB_LINK'] instanceof Connection);
        }

        // The existing connection must be reused
        $this->assertSame($GLOBALS['_MAX']['ADMIN_DB_LINK'], OA_Dal_Delivery_connect());
        $this->assertSame($GLOBALS['_MAX']['ADMIN_DB_LINK'], OA_Dal_Delivery_connect('rawDatabase'));
    }

    /**
     * The configured charset must be used, by both the server and the client library
     */
    public function test_OA_Dal_Delivery_connect_charset(): void
    {
        $aCharsetConf = $GLOBALS['_MAX']['CONF']['databaseCharset'];
        $persistent = $GLOBALS['_MAX']['CONF']['database']['persistent'];
        $aLinks = [
            'ADMIN_DB_LINK' => $GLOBALS['_MAX']['ADMIN_DB_LINK'] ?? null,
            'RAW_DB_LINK' => $GLOBALS['_MAX']['RAW_DB_LINK'] ?? null,
        ];

        $isPgsql = $this->oDbh->dbsyntax === 'pgsql';
        $aCharsets = $isPgsql
            ? ['UTF8' => 'UTF8', 'LATIN1' => 'LATIN1']
            : ['latin1' => 'latin1', 'utf8mb4' => 'utf8mb4', 'utf8mb3' => 'utf8'];

        try {
            // Persistent connections keep the charset they were last using. They can't be closed
            // though, and PostgreSQL doesn't allow cloning databases that are in use
            foreach ($isPgsql ? [false] : [false, true] as $isPersistent) {
                $GLOBALS['_MAX']['CONF']['database']['persistent'] = $isPersistent;
                foreach ($aCharsets as $charset => $expected) {
                    unset($GLOBALS['_MAX']['ADMIN_DB_LINK']);
                    $GLOBALS['_MAX']['CONF']['databaseCharset'] = ['checkComplete' => true, 'clientCharset' => $charset];

                    $dbLink = OA_Dal_Delivery_connect();
                    $res = OA_Dal_Delivery_query($isPgsql ? 'SHOW client_encoding' : 'SELECT @@character_set_client');
                    $server = current(OA_Dal_Delivery_fetchAssoc($res));

                    $this->assertEquals($expected, $isPgsql ? pg_client_encoding($dbLink) : mysqli_character_set_name($dbLink));
                    $this->assertEquals($expected, 'utf8mb3' === $server ? 'utf8' : $server);
                }
            }
        } finally {
            $GLOBALS['_MAX']['CONF']['databaseCharset'] = $aCharsetConf;
            $GLOBALS['_MAX']['CONF']['database']['persistent'] = $persistent;
            foreach ($aLinks as $name => $link) {
                $GLOBALS['_MAX'][$name] = $link;
            }
        }
    }

    /**
     * executes a sql query
     *
     */
    public function test_OA_Dal_Delivery_query(): void
    {
        $aConf = $GLOBALS['_MAX']['CONF'];
        $res = OA_Dal_Delivery_query("SELECT * FROM " . $this->_getTableName('banners') . " limit 1");
        $this->assertTrue((bool) $res);
        $row = OA_Dal_Delivery_fetchAssoc($res);
        $this->assertTrue((bool) $row);
    }

    public function _getTableName($table)
    {
        return $this->oDbh->quoteIdentifier($this->prefix . $table, true);
    }

    /**
     * returns an array of properties for a zone
     *
     */
    public function test_OA_Dal_Delivery_getZoneInfo(): void
    {
        $zoneid = $this->aIds['zones'][61];
        $aReturn = OA_Dal_Delivery_getZoneInfo($zoneid);
        //$prn        = var_export($aReturn, TRUE);
        $this->assertIsArray($aReturn);
        $this->assertEquals($zoneid, $aReturn['zone_id']);
    }

    /**
     * return an array of zone properties and arrays of linked ads for a given zone
     *
     */
    public function test_OA_Dal_Delivery_getZoneLinkedAds(): void
    {
        $zoneid = $this->aIds['zones'][61];
        $aReturn = OA_Dal_Delivery_getZoneLinkedAds($zoneid);

        $this->assertIsArray($aReturn);
        $this->assertEquals($zoneid, $aReturn['zone_id']);
        $this->assertEquals("http://www.openx.org/themes/openx/images/header_logo.png", $aReturn['default_banner_image_url']);
        $this->assertEquals("http://www.openx.org/", $aReturn['default_banner_destination_url']);
        $this->assertIsArray($aReturn['xAds']);
        $this->assertIsArray($aReturn['ads']);
        $this->assertIsArray($aReturn['lAds']);
        $this->assertIsInt($aReturn['count_active']);
        $this->assertIsBool($aReturn['zone_companion']);
        $this->assertIsArray($aReturn['priority']);
        $this->assertIsInt($aReturn['priority']['xAds']);
        $this->assertIsArray($aReturn['priority']['ads']);
        $this->assertIsInt($aReturn['priority']['lAds']);
    }

    /**
     * return an array of zone properties and arrays of linked ads for a given zone
     *
     */
    public function test_OA_Dal_Delivery_getZoneLinkedAdInfos(): void
    {
        $zoneid = $this->aIds['zones'][61];
        $aReturn = OA_Dal_Delivery_getZoneLinkedAdInfos($zoneid);

        $this->assertIsArray($aReturn);
        $this->assertIsArray($aReturn['xAds']);
        $this->assertIsArray($aReturn['ads']);
        $this->assertIsArray($aReturn['lAds']);
        $this->assertIsInt($aReturn['count_active']);
        $this->assertIsBool($aReturn['zone_companion']);

        // Test for bug #352 (pgsql regex returns 't'/'f')
        $this->assertTrue(empty($aReturn['xAds'][227]['html_ssl_unsafe']));
        $this->assertTrue(empty($aReturn['xAds'][227]['url_ssl_unsafe']));
    }

    /**
     * @todo needs more test cases
     *
     * return an array of ads that match a given search term
     *
     */
    public function test_OA_Dal_Delivery_getLinkedAds(): void
    {
        $placementid = $this->aIds['campaigns'][1];
        $search = 'campaignid:' . $placementid;
        $aReturn = OA_Dal_Delivery_getLinkedAds($search);
        //$prn        = var_export($aReturn, TRUE);
        $this->assertIsArray($aReturn);
        //$this->assertEqual($aReturn['count_active'], 2); // php/mysql 4 vs 5 issues
        foreach ($aReturn['lAds'] as $k => $v) {
            $this->assertEquals($v['placement_id'], $placementid);
        }

        $width = 468;
        $height = 60;
        $search = "{$width}x{$height}";
        $aReturn = OA_Dal_Delivery_getLinkedAds($search);
        $this->assertIsArray($aReturn);
        //$this->assertEqual($aReturn['count_active'], 122); // php/mysql 4 vs 5 issues
        foreach ($aReturn['xAds'] as $k => $v) {
            $this->assertEquals($v['width'], $width);
            $this->assertEquals($v['height'], $height);
        }
        foreach ($aReturn['lAds'] as $k => $v) {
            $this->assertEquals($v['width'], $width);
            $this->assertEquals($v['height'], $height);
        }
        foreach ($aReturn['ads'] as $kcp => $vcp) {
            foreach ($vcp as $k => $v) {
                $this->assertEquals($v['width'], $width);
                $this->assertEquals($v['height'], $height);
            }
        }

        // This test doesn't return anything because search paths are supported at adSelect level
        $search = 'foo/bar';
        $aReturn = OA_Dal_Delivery_getLinkedAds($search);
        $this->assertIsArray($aReturn);
        $this->assertEquals(0, $aReturn['count_active']);

        $search = 'foo';
        $aReturn = OA_Dal_Delivery_getLinkedAds($search);
        $this->assertIsArray($aReturn);
        $this->assertEquals(1, $aReturn['count_active']);

        $search = 'foo,+bar';
        $aReturn = OA_Dal_Delivery_getLinkedAds($search);
        $this->assertIsArray($aReturn);
        $this->assertEquals(1, $aReturn['count_active']);

        $search = 'foo,+baz';
        $aReturn = OA_Dal_Delivery_getLinkedAds($search);
        $this->assertIsArray($aReturn);
        $this->assertEquals(0, $aReturn['count_active']);

        $search = 'html';
        $aReturn = OA_Dal_Delivery_getLinkedAds($search);
        $this->assertIsArray($aReturn);
        //$this->assertEqual($aReturn['count_active'], 38); // php/mysql 4 vs 5 issues

        $search = 'textad';
        $aReturn = OA_Dal_Delivery_getLinkedAds($search);
        $this->assertIsArray($aReturn);
        $this->assertEquals(17, $aReturn['count_active']);
    }

    /**
     * get an ad array formatted for render given an ad id
     *
     */
    public function test_OA_Dal_Delivery_getAd(): void
    {
        $ad_id = $this->aIds['banners'][1];
        $aReturn = OA_Dal_Delivery_getAd($ad_id);
        $this->assertIsArray($aReturn);
        $this->assertEquals($ad_id, $aReturn['ad_id']);
    }

    /**
     * Creates a banner in a manager account of its own.
     */
    private function createAccountBanner()
    {
        $agencyId = DataGenerator::generateOne('agency');

        $doClients = OA_Dal::factoryDO('clients');
        $doClients->agencyid = $agencyId;
        $clientId = DataGenerator::generateOne($doClients);

        $doCampaigns = OA_Dal::factoryDO('campaigns');
        $doCampaigns->clientid = $clientId;
        $doCampaigns->status = OA_ENTITY_STATUS_RUNNING;
        $doCampaigns->priority = 0;
        $campaignId = DataGenerator::generateOne($doCampaigns);

        $doBanners = OA_Dal::factoryDO('banners');
        $doBanners->campaignid = $campaignId;
        $doBanners->status = OA_ENTITY_STATUS_RUNNING;
        $bannerId = DataGenerator::generateOne($doBanners);

        // Direct selection uses the banners linked to zone 0
        $doAdZone = OA_Dal::factoryDO('ad_zone_assoc');
        $doAdZone->zone_id = 0;
        $doAdZone->ad_id = $bannerId;
        if (!$doAdZone->count()) {
            $doAdZone->insert();
        }

        return [$agencyId, $campaignId, $bannerId];
    }

    private function setAccountStatus($agencyId, $status)
    {
        $doAgency = OA_Dal::staticGetDO('agency', $agencyId);
        $doAgency->status = $status;
        $doAgency->update();
    }

    public function test_accountStatus(): void
    {
        $aConf = $GLOBALS['_MAX']['CONF'];
        $GLOBALS['_MAX']['CONF']['defaultBanner']['inactiveAccountHtmlBanner'] = '<h1>Inactive</h1>';
        $GLOBALS['_MAX']['CONF']['defaultBanner']['suspendedAccountHtmlBanner'] = '<h1>Suspended</h1>';

        [$agencyId, $campaignId, $bannerId] = $this->createAccountBanner();
        [, , $otherBannerId] = $this->createAccountBanner();

        $aSelections = ["bannerid:{$bannerId}", "campaignid:{$campaignId}"];
        $both = "bannerid:{$bannerId},bannerid:{$otherBannerId}";

        $this->setAccountStatus($agencyId, OA_ENTITY_STATUS_RUNNING);
        $this->assertEquals(OA_ENTITY_STATUS_RUNNING, OA_Dal_Delivery_getAd($bannerId)['account_status']);
        foreach ($aSelections as $search) {
            $this->assertEquals(1, OA_Dal_Delivery_getLinkedAdInfos($search)['count_active']);
        }
        $this->assertEquals(2, OA_Dal_Delivery_getLinkedAdInfos($both)['count_active']);

        foreach ([
            OA_ENTITY_STATUS_INACTIVE => '<h1>Inactive</h1>',
            OA_ENTITY_STATUS_PAUSED => '<h1>Suspended</h1>',
        ] as $status => $html) {
            $this->setAccountStatus($agencyId, $status);

            $this->assertEquals($status, OA_Dal_Delivery_getAd($bannerId)['account_status']);
            foreach ($aSelections as $search) {
                $this->assertSame([
                    'default' => true,
                    'default_banner_html' => $html,
                    'skip_log_blank' => true,
                ], OA_Dal_Delivery_getLinkedAdInfos($search));
            }

            // The banners of other accounts are still delivered
            $aReturn = OA_Dal_Delivery_getLinkedAdInfos($both);
            $this->assertEquals(1, $aReturn['count_active']);
            $this->assertSame([$otherBannerId], array_keys($aReturn['lAds']));

            // No banner found
            $this->assertSame(0, OA_Dal_Delivery_getLinkedAdInfos('bannerid:999999')['count_active']);
        }

        $GLOBALS['_MAX']['CONF'] = $aConf;
    }

    /**
     * get the plugins required and compiled limitations string for a given channel id
     *
     */
    public function test_OA_Dal_Delivery_getChannelLimitations(): void
    {
        $channelid = $this->aIds['channel'][1];
        $aReturn = OA_Dal_Delivery_getChannelLimitations($channelid);
        //$prn        = var_export($aReturn, TRUE);
        $this->assertIsString($aReturn['acl_plugins']);
        $this->assertEquals('true', $aReturn['compiledlimitation']);
    }

    /**
     * get SQL-stored creative
     **/
    public function test_OA_Dal_Delivery_getCreative(): void
    {
        // The images table is empty as there are problems with
        $filename = 'adOneTwoOneID.gif';
        $contents = "foobar\001\xFF";

        $doImage = OA_Dal::factoryDO('images');
        $doImage->filename = $filename;
        $doImage->contents = DB_DataObject_Cast::blob($contents);
        $doImage->insert();

        $aReturn = OA_Dal_Delivery_getCreative($filename);

        $this->assertIsArray($aReturn);
        $this->assertEquals($contents, $aReturn['contents']);
    }

    /**
     * get tracker details
     *
     */
    public function test_OA_Dal_Delivery_getTracker(): void
    {
        $trackerid = $this->aIds['trackers'][1];
        $aReturn = OA_Dal_Delivery_getTracker($trackerid);
        $this->assertEquals(1, $aReturn['advertiser_id']);
        $this->assertEquals(1, $aReturn['tracker_id']);
        $this->assertEquals('Tracker 1', $aReturn['name']);
        $this->assertEquals('js', $aReturn['variablemethod']);
        $this->assertEquals('Tracker 1', $aReturn['description']);
        $this->assertEquals(3600, $aReturn['viewwindow']);
        $this->assertEquals(3600, $aReturn['clickwindow']);
        $this->assertEquals(3600, $aReturn['blockwindow']);
        $this->assertEquals('', $aReturn['appendcode']);
    }

    /**
     * @todo need better test case
     *
     * get tracker variables
     *
     */
    public function test_OA_Dal_Delivery_getTrackerVariables(): void
    {
        $trackerid = 1;
        $aReturn = OA_Dal_Delivery_getTrackerVariables($trackerid);
        $this->assertEquals(2, count($aReturn));
    }

    /**
     * proper low/override prioritisation with campaign weight coming first
     *
     */
    public function test_setPriorityFromWeights(): void
    {
        $aAds = [];
        $this->assertFalse((bool) _setPriorityFromWeights($aAds));

        $aAds = [
            [
                'placement_id' => 1,
                'weight' => 0,
                'campaign_weight' => 1,
            ],
        ];
        $this->assertFalse((bool) _setPriorityFromWeights($aAds));

        $aAds = [
            [
                'placement_id' => 1,
                'weight' => 1,
                'campaign_weight' => 0,
            ],
        ];
        $this->assertFalse((bool) _setPriorityFromWeights($aAds));

        $aAds = [
            [
                'placement_id' => 1,
                'weight' => 1,
                'campaign_weight' => 1,
            ],
        ];
        $this->assertTrue((bool) _setPriorityFromWeights($aAds));
        $this->assertEquals(1, $aAds[0]['priority']);

        $aAds = [
            [
                'placement_id' => 1,
                'weight' => 1,
                'campaign_weight' => 1,
            ],
            [
                'placement_id' => 1,
                'weight' => 1,
                'campaign_weight' => 1,
            ],
        ];
        $this->assertTrue((bool) _setPriorityFromWeights($aAds));
        $this->assertEquals(0.5, $aAds[0]['priority']);
        $this->assertEquals(0.5, $aAds[1]['priority']);

        $aAds = [
            [
                'placement_id' => 1,
                'weight' => 1,
                'campaign_weight' => 1,
            ],
            [
                'placement_id' => 1,
                'weight' => 1,
                'campaign_weight' => 1,
            ],
            [
                'placement_id' => 2,
                'weight' => 2,
                'campaign_weight' => 1,
            ],
        ];
        $this->assertTrue((bool) _setPriorityFromWeights($aAds));
        $this->assertEquals(0.25, $aAds[0]['priority']);
        $this->assertEquals(0.25, $aAds[1]['priority']);
        $this->assertEquals(0.5, $aAds[2]['priority']);

        $aAds = [
            [
                'placement_id' => 1,
                'weight' => 1,
                'campaign_weight' => 1,
            ],
            [
                'placement_id' => 1,
                'weight' => 4,
                'campaign_weight' => 1,
            ],
            [
                'placement_id' => 2,
                'weight' => 2,
                'campaign_weight' => 1,
            ],
        ];
        $this->assertTrue((bool) _setPriorityFromWeights($aAds));
        $this->assertEquals(0.1, $aAds[0]['priority']);
        $this->assertEquals(0.4, $aAds[1]['priority']);
        $this->assertEquals(0.5, $aAds[2]['priority']);

        $aAds = [
            [
                'placement_id' => 1,
                'weight' => 12,
                'campaign_weight' => 1,
            ],
            [
                'placement_id' => 1,
                'weight' => 13,
                'campaign_weight' => 1,
            ],
            [
                'placement_id' => 2,
                'weight' => 2,
                'campaign_weight' => 3,
            ],
        ];
        $this->assertTrue((bool) _setPriorityFromWeights($aAds));
        $this->assertEquals(0.12, $aAds[0]['priority']);
        $this->assertEquals(0.13, $aAds[1]['priority']);
        $this->assertEquals(0.75, $aAds[2]['priority']);

        $aAds = [
            [
                'placement_id' => 1,
                'weight' => 1,
                'campaign_weight' => 1,
            ],
            [
                'placement_id' => 1,
                'weight' => 0,
                'campaign_weight' => 1,
            ],
            [
                'placement_id' => 2,
                'weight' => 2,
                'campaign_weight' => 1,
            ],
        ];
        $this->assertTrue((bool) _setPriorityFromWeights($aAds));
        $this->assertEquals(0.5, $aAds[0]['priority']);
        $this->assertEquals(0, $aAds[1]['priority']);
        $this->assertEquals(0.5, $aAds[2]['priority']);

        $aAds = [
            [
                'placement_id' => 1,
                'weight' => 1,
                'campaign_weight' => 1,
            ],
            [
                'placement_id' => 1,
                'weight' => 4,
                'campaign_weight' => 1,
            ],
            [
                'placement_id' => 2,
                'weight' => 2,
                'campaign_weight' => 0,
            ],
        ];
        $this->assertTrue((bool) _setPriorityFromWeights($aAds));
        $this->assertEquals(0.2, $aAds[0]['priority']);
        $this->assertEquals(0.8, $aAds[1]['priority']);
        $this->assertEquals(0, $aAds[2]['priority']);

        $aAds = [
            [
                'placement_id' => 1,
                'weight' => 1,
                'campaign_weight' => 1,
            ],
            [
                'placement_id' => 1,
                'weight' => 4,
                'campaign_weight' => 1,
            ],
            [
                'placement_id' => 2,
                'weight' => 0,
                'campaign_weight' => 1,
            ],
        ];
        $this->assertTrue((bool) _setPriorityFromWeights($aAds));
        $this->assertEquals(0.2, $aAds[0]['priority']);
        $this->assertEquals(0.8, $aAds[1]['priority']);
        $this->assertEquals(0, $aAds[2]['priority']);
    }

    public function test_getTotalPrioritiesByCP(): void
    {
        // Test an empty array
        $aAds = [];
        $aResult = _getTotalPrioritiesByCP($aAds, true);
        $aExpected = [];
        $this->assertEquals($aExpected, $aResult);
        $aResult = _getTotalPrioritiesByCP($aAds, false);
        $aExpected = [];
        $this->assertEquals($aExpected, $aResult);

        // Test a single ad at CP 5 with 0.5 priority and pf 1
        $aAds = [
            5 => [
                ['priority' => 0.5, 'priority_factor' => 1, 'to_be_delivered' => 1],
            ],
        ];
        $aResult = _getTotalPrioritiesByCP($aAds, true);
        $aExpected = [
            5 => 0.5,
        ];
        $this->assertEquals($aExpected, $aResult);
        $aResult = _getTotalPrioritiesByCP($aAds, false);
        $aExpected = [
            5 => 1,
        ];
        $this->assertEquals($aExpected, $aResult);

        // Test two ads at CP 1/5 with 0.5 priority and pf 1
        $aAds = [
            1 => [
                ['priority' => 0.5, 'priority_factor' => 1, 'to_be_delivered' => 1],
            ],
            5 => [
                ['priority' => 0.5, 'priority_factor' => 1, 'to_be_delivered' => 1],
            ],
        ];
        $aResult = _getTotalPrioritiesByCP($aAds, true);
        $aExpected = [
            1 => 1,
            5 => 0.5,
        ];
        $this->assertEquals($aExpected, $aResult);
        $aResult = _getTotalPrioritiesByCP($aAds, false);
        $aExpected = [
            1 => 1,
            5 => 0.5,
        ];
        $this->assertEquals($aExpected, $aResult);

        // Test three ads at CP 1/5/10 with 0.5 priority and pf 1 (cp 1 not to be delivered)
        $aAds = [
            1 => [
                ['priority' => 0.5, 'priority_factor' => 1, 'to_be_delivered' => 0],
            ],
            5 => [
                ['priority' => 0.5, 'priority_factor' => 1, 'to_be_delivered' => 1],
            ],
            10 => [
                ['priority' => 0.5, 'priority_factor' => 1, 'to_be_delivered' => 1],
            ],
        ];
        $aResult = _getTotalPrioritiesByCP($aAds, true);
        $aExpected = [
            1 => 1,
            5 => 0.5 / 0.50001,
            10 => 0.5 / 1.00001,
        ];
        $this->assertEquals($aExpected, $aResult);
        $aResult = _getTotalPrioritiesByCP($aAds, false);
        $aExpected = [
            1 => 1,
            5 => 0.5 / 0.50001,
            10 => 0.5 / 1.00001,
        ];
        $this->assertEquals($aExpected, $aResult);

        // Test three ads at CP 5 with 0.3 priority and pf 1,10,100
        $aAds = [
            5 => [
                ['priority' => 0.3, 'priority_factor' => 1, 'to_be_delivered' => 1],
                ['priority' => 0.3, 'priority_factor' => 10, 'to_be_delivered' => 1],
                ['priority' => 0.3, 'priority_factor' => 100, 'to_be_delivered' => 1],
            ],
        ];
        $aResult = _getTotalPrioritiesByCP($aAds, true);
        $aExpected = [
            5 => (0.3 + 3 + 30) / (0.1 + 0.3 + 3 + 30),
        ];
        $this->assertEquals($aExpected, $aResult);
        $aResult = _getTotalPrioritiesByCP($aAds, false);
        $aExpected = [
            5 => 1,
        ];
        $this->assertEquals($aExpected, $aResult);

        // Test three ads at CP 1/5/10 with 0.5 priority and decreasing pf (cp 1 not to be delivered)
        $aAds = [
            1 => [
                ['priority' => 0.5, 'priority_factor' => 100, 'to_be_delivered' => 0],
            ],
            5 => [
                ['priority' => 0.5, 'priority_factor' => 10, 'to_be_delivered' => 1],
            ],
            10 => [
                ['priority' => 0.5, 'priority_factor' => 1, 'to_be_delivered' => 1],
            ],
        ];
        $aResult = _getTotalPrioritiesByCP($aAds, true);
        $aExpected = [
            1 => 1,
            5 => 5 / (5 + 0.00001),
            10 => 0.5 / (0.5 + 5 + 0.00001),
        ];
        $this->assertEquals($aExpected, $aResult);
        $aResult = _getTotalPrioritiesByCP($aAds, false);
        $aExpected = [
            1 => 1,
            5 => 5 / (5 + 0.00001),
            10 => 0.5 / (0.5 + 5 + 0.00001),
        ];
        $this->assertEquals($aExpected, $aResult);
    }
}
