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

namespace RV\Tests\Integration\OA\Dll;

use PHPUnit\Framework\Attributes\Group;
use DataGenerator;
use OA_Dll_Audit;
use Date_Span;
use Date;
use OA;
use OA_Dal;

require_once MAX_PATH . '/lib/max/other/lib-userlog.inc.php';
require_once MAX_PATH . '/lib/OA/Dll/Audit.php';
/**
 * A class for testing DLL Agency methods
 *
 * @package    OpenadsDll
 * @subpackage TestSuite
 */
#[Group('dll')]
class AuditTest extends DllTestCase
{
    /**
     * Errors
     *
     */
    public $unknownIdError = 'Unknown auditId Error';

    protected function setUp(): void
    {
        OA_setTimeZone('Europe/Rome');

        parent::setUp();
    }

    protected function tearDown(): void
    {
        DataGenerator::cleanUp(['audit']);
    }

    public function test_getActionName(): void
    {
        $dllAuditPartialMock = $this->createPartialMock(OA_Dll_Audit::class, []);
        $aActionName = [
            OA_AUDIT_ACTION_INSERT => $GLOBALS['strInserted'],
            OA_AUDIT_ACTION_UPDATE => $GLOBALS['strUpdated'],
            OA_AUDIT_ACTION_DELETE => $GLOBALS['strDeleted'],
        ];
        foreach ($aActionName as $key => $str) {
            $this->assertEquals($str, $dllAuditPartialMock->getActionName($key));
        }
    }

    public function test_getAuditDetail(): void
    {
        $dllAuditPartialMock = $this->createPartialMock(OA_Dll_Audit::class, []);

        $oSpanDay = new Date_Span('1-0-0-0');

        $oDate = new Date(OA::getNow());
        $oDate->toUTC();
        $oDate->subtractSpan(new Date_Span('8-0-0-0'));

        // add 1 hour to make sure that the test passes even if it takes some time
        $oDate->addSpan(new Date_Span('0-1-0-0'));

        // record 1
        $oAudit = OA_Dal::factoryDO('audit');
        $oAudit->account_id = 1;
        $oAudit->context = 'campaigns';
        $oAudit->contextid = 1;
        $oAudit->parentid = null;
        $oAudit->username = 'user1';
        $oAudit->actionid = OA_AUDIT_ACTION_UPDATE;
        $oAudit->updated = $oDate->getDate();
        $aDetails['campaignname'] = 'Campaign 1';
        $aDetails['status'] = OA_ENTITY_STATUS_EXPIRED;
        $oAudit->details = serialize($aDetails);
        $idAudit = $oAudit->insert();
        $aExpect[$idAudit] = $oAudit->toArray();
        $aExpect[$idAudit]['details'] = $aDetails;

        // record 2
        $oDate->addSpan($oSpanDay);
        $oAudit->updated = $oDate->getDate();
        $oAudit->username = 'user2';
        $aDetails['status'] = OA_ENTITY_STATUS_RUNNING;
        $oAudit->details = serialize($aDetails);
        $idAudit = $oAudit->insert();
        $aExpect[$idAudit] = $oAudit->toArray();
        $aExpect[$idAudit]['details'] = $aDetails;

        foreach ($aExpect as $i => $aExpRow) {
            $aResRow = $dllAuditPartialMock->getAuditDetail($i);

            $this->assertIsArray($aResRow);
            $this->assertEquals($aExpRow['auditid'], $aResRow['auditid']);
            $this->assertEquals($aExpRow['actionid'], $aResRow['actionid']);
            $this->assertEquals($aExpRow['context'], $aResRow['context']);
            $this->assertEquals($aExpRow['contextid'], $aResRow['contextid']);
            $this->assertEquals($aExpRow['parentid'], $aResRow['parentid']);
            $this->assertEquals($aExpRow['username'], $aResRow['username']);
            $this->assertEquals($aExpRow['details']['campaignname'], $aResRow['details']['campaignname']);
            $this->assertEquals($aExpRow['details']['status'], $aResRow['details']['status']);
        }
    }

    public function test_getAuditLog(): void
    {
        $dllAuditPartialMock = $this->createPartialMock(OA_Dll_Audit::class, []);

        $oSpanDay = new Date_Span('1-0-0-0');

        $oDate = new Date(OA::getNow());
        $oDate->toUTC();
        $oDate->subtractSpan(new Date_Span('8-0-0-0'));

        // add 1 hour to make sure that the test passes even if it takes some time
        $oDate->addSpan(new Date_Span('0-1-0-0'));

        // record 1
        $oAudit = OA_Dal::factoryDO('audit');
        $oAudit->account_id = 1;
        $oAudit->context = 'campaigns';
        $oAudit->contextid = 1;
        $oAudit->parentid = null;
        $oAudit->username = 'user1';
        $oAudit->actionid = OA_AUDIT_ACTION_UPDATE;
        $oAudit->updated = $oDate->getDate();
        $aDetails['campaignname'] = 'Campaign 1';
        $aDetails['status'] = OA_ENTITY_STATUS_EXPIRED;
        $oAudit->details = serialize($aDetails);
        $idAudit = $oAudit->insert();
        $aExpect[$idAudit] = $oAudit->toArray();
        $aExpect[$idAudit]['details'] = $aDetails;

        // record 2
        $oDate->addSpan($oSpanDay);
        $oAudit->updated = $oDate->getDate();
        $oAudit->username = 'user2';
        $aDetails['status'] = OA_ENTITY_STATUS_RUNNING;
        $oAudit->details = serialize($aDetails);
        $idAudit = $oAudit->insert();
        $aExpect[$idAudit] = $oAudit->toArray();
        $aExpect[$idAudit]['details'] = $aDetails;

        // record 3
        $oDate->addSpan($oSpanDay);
        $oAudit->updated = $oDate->getDate();
        $oAudit->username = 'user3';
        $aDetails['status'] = OA_ENTITY_STATUS_PAUSED;
        $oAudit->details = serialize($aDetails);
        $idAudit = $oAudit->insert();
        $aExpect[$idAudit] = $oAudit->toArray();
        $aExpect[$idAudit]['details'] = $aDetails;

        // record 4
        $oDate->addSpan($oSpanDay);
        $oAudit->contextid = 2;
        $oAudit->updated = $oDate->getDate();
        $aDetails['campaignname'] = 'Campaign 2';
        $aDetails['status'] = OA_ENTITY_STATUS_RUNNING;
        $oAudit->details = serialize($aDetails);
        $idAudit = $oAudit->insert();
        $aExpect[$idAudit] = $oAudit->toArray();
        $aExpect[$idAudit]['details'] = $aDetails;

        // record 5
        $oDate->addSpan($oSpanDay);
        $oAudit->updated = $oDate->getDate();
        $oAudit->username = 'user2';
        $aDetails['status'] = OA_ENTITY_STATUS_EXPIRED;
        $oAudit->details = serialize($aDetails);
        $idAudit = $oAudit->insert();
        $aExpect[$idAudit] = $oAudit->toArray();
        $aExpect[$idAudit]['details'] = $aDetails;

        // record 6
        $oDate->addSpan($oSpanDay);
        $oAudit->account_id = 2;
        $oAudit->contextid = 3;
        $oAudit->username = 'user1';
        $oAudit->updated = $oDate->getDate();
        $aDetails['campaignname'] = 'Campaign 3';
        $aDetails['status'] = OA_ENTITY_STATUS_RUNNING;
        $oAudit->details = serialize($aDetails);
        $idAudit = $oAudit->insert();
        $aExpect[$idAudit] = $oAudit->toArray();
        $aExpect[$idAudit]['details'] = $aDetails;

        // record 7 - is a maintenance audit rec so should not be returned
        $oDate->addSpan($oSpanDay);
        $oAudit->username = 'Maintenance';
        $oAudit->contextid = 1;
        $oAudit->updated = $oDate->getDate();
        $aDetails['campaignname'] = 'Campaign 1';
        $aDetails['status'] = OA_ENTITY_STATUS_RUNNING;
        $oAudit->details = serialize($aDetails);
        $idAudit = $oAudit->insert();
        $aExpect[$idAudit] = $oAudit->toArray();
        $aExpect[$idAudit]['details'] = $aDetails;

        $oSpanDay = new Date_Span('1-0-0-0');

        $oSpanDate = new Date(OA::getNow());
        $oSpanDate->toUTC();
        $oSpanDate->subtractSpan(new Date_Span('8-0-0-0'));

        // add 1 hour to make sure that the test passes even if it takes some time
        $oSpanDate->addSpan(new Date_Span('0-1-0-0'));

        $startDate = $oSpanDate->getDate();
        $endDate = $oDate->getDate();
        $aParam = [
            'start_date' => $startDate,
            'end_date' => $endDate,
            'startRecord' => 0,
            'perPage' => 10];
        $aResults = $dllAuditPartialMock->getAuditLog($aParam);

        $this->assertIsArray($aResults);
        $this->assertEquals(count($aResults), count($aExpect));

        foreach ($aResults as $i => $aResRow) {
            $aExpRow = $aExpect[$aResRow['auditid']];
            $this->assertEquals($aExpRow['auditid'], $aResRow['auditid']);
            $this->assertEquals($aExpRow['actionid'], $aResRow['actionid']);
            $this->assertEquals($aExpRow['context'], $aResRow['context']);
            $this->assertEquals($aExpRow['contextid'], $aResRow['contextid']);
            $this->assertEquals($aExpRow['parentid'], $aResRow['parentid']);
            $this->assertEquals($aExpRow['username'], $aResRow['username']);
            $this->assertEquals($aExpRow['details']['campaignname'], $aResRow['details']['campaignname']);
            $this->assertEquals($aExpRow['details']['status'], $aResRow['details']['status']);
        }
    }

    public function testCountAuditLogForSelectedZone(): void
    {
        $publisherId = DataGenerator::generateOne('affiliates');
        $zoneIds = [];
        foreach ([1, 2] as $unused) {
            $doZone = OA_Dal::factoryDO('zones');
            $doZone->affiliateid = $publisherId;
            $zoneIds[] = DataGenerator::generateOne($doZone);
        }

        $audit = new OA_Dll_Audit();
        $selectedZoneParams = ['publisher_id' => $publisherId, 'zone_id' => $zoneIds[0]];
        $publisherParams = ['publisher_id' => $publisherId];
        $selectedZoneCount = $audit->countAuditLog($selectedZoneParams);
        $publisherCount = $audit->countAuditLog($publisherParams);

        foreach ($zoneIds as $zoneId) {
            $doAudit = OA_Dal::factoryDO('audit');
            $doAudit->context = 'zones';
            $doAudit->contextid = $zoneId;
            $doAudit->parentid = OX_DATAOBJECT_NULL;
            $doAudit->actionid = OA_AUDIT_ACTION_UPDATE;
            $doAudit->details = serialize([]);
            DataGenerator::generateOne($doAudit);
        }

        $this->assertEquals($selectedZoneCount + 1, $audit->countAuditLog($selectedZoneParams));
        $this->assertEquals($publisherCount + 2, $audit->countAuditLog($publisherParams));

        DataGenerator::cleanUp(['zones', 'affiliates']);
    }

    public function test_getParentContextData(): void
    {
        $dllAuditPartialMock = $this->createPartialMock(OA_Dll_Audit::class, []);

        $aExpect = [
            [  //  Banner
                'parentcontext' => $GLOBALS['strCampaign'],
                'parentcontextid' => 1,
            ],
            [  //  Campaign
                'parentcontext' => $GLOBALS['strClient'],
                'parentcontextid' => 2,
            ],
            [  //  Channel
                'parentcontext' => $GLOBALS['strAffiliate'],
                'parentcontextid' => 3,
            ],
            [  //  Zone
                'parentcontext' => $GLOBALS['strAffiliate'],
                'parentcontextid' => 4,
            ],
        ];

        $aContext = [
            ['context' => 'banners',    'details' => ['campaignid' => 1]],
            ['context' => 'campaigns',  'details' => ['clientid' => 2]],
            ['context' => 'channel',   'details' => ['affiliateid' => 3]],
            ['context' => 'zones',      'details' => ['affiliateid' => 4]],
        ];

        for ($i = 0; $i < 4; $i++) {
            $result = $dllAuditPartialMock->getParentContextData($aContext[$i]);
            $this->assertTrue((bool) $result);
            $this->assertEquals($aExpect[$i]['parentcontext'], $aContext[$i]['parentcontext']);
            $this->assertEquals($aExpect[$i]['parentcontextid'], $aContext[$i]['parentcontextid']);
        }

        $aContext = ['context' => 'Client'];
        $result = $dllAuditPartialMock->getParentContextData($aContext);
        $this->assertFalse((bool) $result);
        $this->assertTrue(empty($aContext['parentcontext']));
        $this->assertTrue(empty($aContext['parentcontextid']));
    }

    public function test_getChildren(): void
    {
        $dllAuditPartialMock = $this->createPartialMock(OA_Dll_Audit::class, []);

        $oSpanDay = new Date_Span('1-0-0-0');

        $oDate = new Date(OA::getNow());
        $oDate->toUTC();
        $oDate->subtractSpan(new Date_Span('8-0-0-0'));

        // add 1 hour to make sure that the test passes even if it takes some time
        $oDate->addSpan(new Date_Span('0-1-0-0'));

        // record 1
        $oAudit = OA_Dal::factoryDO('audit');
        $oAudit->account_id = 1;
        $oAudit->context = 'campaigns';
        $oAudit->contextid = 1;
        $oAudit->parentid = null;
        $oAudit->username = 'Maintenance';
        $oAudit->actionid = OA_AUDIT_ACTION_UPDATE;
        $oAudit->updated = $oDate->getDate();
        $aDetails['campaignname'] = 'Campaign 1';
        $aDetails['status'] = OA_ENTITY_STATUS_EXPIRED;
        $oAudit->details = serialize($aDetails);
        $idAuditParent1 = $oAudit->insert();
        $aAudit = $oAudit->toArray();

        // child 1 record of record 1
        $oAudit = OA_Dal::factoryDO('audit');
        $oAudit->account_id = 1;
        $oAudit->context = 'campaigns';
        $oAudit->contextid = 1;
        $oAudit->parentid = $aAudit['auditid'];
        $oAudit->username = 'Maintenance';
        $oAudit->actionid = OA_AUDIT_ACTION_UPDATE;
        $oAudit->updated = $oDate->getDate();
        $oAudit->details = serialize($aDetails);
        $idAuditChild1 = $oAudit->insert();

        // child 2 record of record 1
        $oAudit = OA_Dal::factoryDO('audit');
        $oAudit->account_id = 1;
        $oAudit->context = 'campaigns';
        $oAudit->contextid = 1;
        $oAudit->parentid = $aAudit['auditid'];
        $oAudit->username = 'Maintenance';
        $oAudit->actionid = OA_AUDIT_ACTION_UPDATE;
        $oAudit->updated = $oDate->getDate();
        $oAudit->details = serialize($aDetails);
        $idAuditChild2 = $oAudit->insert();

        // record 2 - has no children
        $oAudit = OA_Dal::factoryDO('audit');
        $oAudit->account_id = 1;
        $oAudit->context = 'campaigns';
        $oAudit->contextid = 1;
        $oAudit->parentid = null;
        $oAudit->username = 'Maintenance';
        $oAudit->actionid = OA_AUDIT_ACTION_UPDATE;
        $oAudit->updated = $oDate->getDate();
        $oAudit->details = serialize($aDetails);
        $idAuditParent2 = $oAudit->insert();

        $aParam = [
            'perPage' => 10,
            'startRecord' => 0,
        ];
        $aResult = $dllAuditPartialMock->getAuditLog($aParam);
        $this->assertEquals(2, count($aResult));

        $aChildren1 = $dllAuditPartialMock->getChildren($idAuditParent1, 'Campaign');
        $this->assertTrue(!empty($aChildren1));
        $this->assertEquals(2, count($aChildren1));

        $aChildren2 = $dllAuditPartialMock->getChildren($idAuditChild1, 'Campaign');
        $this->assertFalse((bool) $aChildren2);

        $aChildren3 = $dllAuditPartialMock->getChildren($idAuditChild2, 'Campaign');
        $this->assertFalse((bool) $aChildren3);

        $aChildren3 = $dllAuditPartialMock->getChildren($idAuditParent2, 'Campaign');
        $this->assertFalse((bool) $aChildren3);
    }

    public function test_hasChildren(): void
    {
        $dllAuditPartialMock = $this->createPartialMock(OA_Dll_Audit::class, []);

        $oSpanDay = new Date_Span('1-0-0-0');

        $oDate = new Date(OA::getNow());
        $oDate->toUTC();
        $oDate->subtractSpan(new Date_Span('8-0-0-0'));

        // add 1 hour to make sure that the test passes even if it takes some time
        $oDate->addSpan(new Date_Span('0-1-0-0'));

        // record 1
        $oAudit = OA_Dal::factoryDO('audit');
        $oAudit->account_id = 1;
        $oAudit->context = 'campaigns';
        $oAudit->contextid = 1;
        $oAudit->parentid = null;
        $oAudit->username = 'Maintenance';
        $oAudit->actionid = OA_AUDIT_ACTION_UPDATE;
        $oAudit->updated = $oDate->getDate();
        $aDetails['campaignname'] = 'Campaign 1';
        $aDetails['status'] = OA_ENTITY_STATUS_EXPIRED;
        $oAudit->details = serialize($aDetails);
        $idAuditParent1 = $oAudit->insert();
        $aAudit = $oAudit->toArray();

        // child 1 record of record 1
        $oAudit = OA_Dal::factoryDO('audit');
        $oAudit->account_id = 1;
        $oAudit->context = 'campaigns';
        $oAudit->contextid = 1;
        $oAudit->parentid = $aAudit['auditid'];
        $oAudit->username = 'Maintenance';
        $oAudit->actionid = OA_AUDIT_ACTION_UPDATE;
        $oAudit->updated = $oDate->getDate();
        $oAudit->details = serialize($aDetails);
        $idAuditChild1 = $oAudit->insert();

        // child 2 record of record 1
        $oAudit = OA_Dal::factoryDO('audit');
        $oAudit->account_id = 1;
        $oAudit->context = 'campaigns';
        $oAudit->contextid = 1;
        $oAudit->parentid = $aAudit['auditid'];
        $oAudit->username = 'Maintenance';
        $oAudit->actionid = OA_AUDIT_ACTION_UPDATE;
        $oAudit->updated = $oDate->getDate();
        $oAudit->details = serialize($aDetails);
        $idAuditChild2 = $oAudit->insert();

        // record 2 - has no children
        $oAudit = OA_Dal::factoryDO('audit');
        $oAudit->account_id = 1;
        $oAudit->context = 'campaigns';
        $oAudit->contextid = 1;
        $oAudit->parentid = null;
        $oAudit->username = 'Maintenance';
        $oAudit->actionid = OA_AUDIT_ACTION_UPDATE;
        $oAudit->updated = $oDate->getDate();
        $oAudit->details = serialize($aDetails);
        $idAuditParent2 = $oAudit->insert();

        $aParam = [
            'perPage' => 10,
            'startRecord' => 0,
        ];
        $aResult = $dllAuditPartialMock->getAuditLog($aParam);
        $this->assertEquals(2, count($aResult));

        $hasChildren1 = $dllAuditPartialMock->hasChildren($idAuditParent1, 'Campaign');
        $this->assertTrue((bool) $hasChildren1);

        $hasChildren2 = $dllAuditPartialMock->hasChildren($idAuditChild1, 'Campaign');
        $this->assertFalse((bool) $hasChildren2);

        $hasChildren3 = $dllAuditPartialMock->hasChildren($idAuditChild2, 'Campaign');
        $this->assertFalse((bool) $hasChildren3);

        $hasChildren4 = $dllAuditPartialMock->hasChildren($idAuditParent2, 'Campaign');
        $this->assertFalse((bool) $hasChildren4);
    }

    public function test__removeParentContextId(): void
    {
        $dllAuditPartialMock = $this->createPartialMock(OA_Dll_Audit::class, []);

        $aExpect = ['bannerid', 'campaignid', 'clientid', 'affiliateid'];
        $aContext = [
            ['context' => 'images',     'details' => ['bannerid' => 1]],
            ['context' => 'banners',    'details' => ['campaignid' => 2]],
            ['context' => 'campaigns',  'details' => ['clientid' => 3]],
            ['context' => 'zones',      'details' => ['affiliateid' => 4]],
        ];

        for ($i = 0; $i < 4; $i++) {
            $result = $dllAuditPartialMock->_removeParentContextId($aContext[$i]);
            $this->assertTrue((bool) $result);
            $this->assertTrue(empty($aContext[$i]['details'][$aExpect[$i]]));
        }
    }

    public function test_getAuditLogForAuditWidget(): void
    {
        $dllAuditPartialMock = $this->createPartialMock(OA_Dll_Audit::class, []);

        $oSpanDay = new Date_Span('1-0-0-0');

        $oDate = new Date(OA::getNow());
        $oDate->toUTC();
        $oDate->subtractSpan(new Date_Span('8-0-0-0'));

        // add 1 hour to make sure that the test passes even if it takes some time
        $oDate->addSpan(new Date_Span('0-1-0-0'));

        // record 1 - more than 7 days old so should not be returned
        $oAudit = OA_Dal::factoryDO('audit');
        $oAudit->account_id = 1;
        $oAudit->context = 'campaigns';
        $oAudit->contextid = 1;
        $oAudit->parentid = null;
        $oAudit->username = 'user1';
        $oAudit->actionid = OA_AUDIT_ACTION_UPDATE;
        $oAudit->updated = $oDate->getDate();
        $aDetails['campaignname'] = 'Campaign 1';
        $aDetails['status'] = OA_ENTITY_STATUS_EXPIRED;
        $oAudit->details = serialize($aDetails);
        $oAudit->insert();

        // record 2
        $oDate->addSpan($oSpanDay);
        $oAudit->updated = $oDate->getDate();
        $oAudit->username = 'user2';
        $aDetails['status'] = OA_ENTITY_STATUS_RUNNING;
        $oAudit->details = serialize($aDetails);
        $idAudit = $oAudit->insert();
        $aExpect[$idAudit] = $oAudit->toArray();
        $aExpect[$idAudit]['details'] = $aDetails;

        // record 3
        $oDate->addSpan($oSpanDay);
        $oAudit->updated = $oDate->getDate();
        $oAudit->username = 'user3';
        $aDetails['status'] = OA_ENTITY_STATUS_PAUSED;
        $oAudit->details = serialize($aDetails);
        $idAudit = $oAudit->insert();
        $aExpect[$idAudit] = $oAudit->toArray();
        $aExpect[$idAudit]['details'] = $aDetails;

        // record 4
        $oDate->addSpan($oSpanDay);
        $oAudit->contextid = 2;
        $oAudit->updated = $oDate->getDate();
        $aDetails['campaignname'] = 'Campaign 2';
        $aDetails['status'] = OA_ENTITY_STATUS_RUNNING;
        $oAudit->details = serialize($aDetails);
        $idAudit = $oAudit->insert();
        $aExpect[$idAudit] = $oAudit->toArray();
        $aExpect[$idAudit]['details'] = $aDetails;

        // record 5
        $oDate->addSpan($oSpanDay);
        $oAudit->updated = $oDate->getDate();
        $oAudit->username = 'user2';
        $aDetails['status'] = OA_ENTITY_STATUS_EXPIRED;
        $oAudit->details = serialize($aDetails);
        $idAudit = $oAudit->insert();
        $aExpect[$idAudit] = $oAudit->toArray();
        $aExpect[$idAudit]['details'] = $aDetails;

        // record 6
        $oDate->addSpan($oSpanDay);
        $oAudit->account_id = 2;
        $oAudit->contextid = 3;
        $oAudit->username = 'user1';
        $oAudit->updated = $oDate->getDate();
        $aDetails['campaignname'] = 'Campaign 3';
        $aDetails['status'] = OA_ENTITY_STATUS_RUNNING;
        $oAudit->details = serialize($aDetails);
        $idAudit = $oAudit->insert();
        $aExpect[$idAudit] = $oAudit->toArray();
        $aExpect[$idAudit]['details'] = $aDetails;

        // record 7 - is a maintenance audit rec so should not be returned
        $oDate->addSpan($oSpanDay);
        $oAudit->username = 'Maintenance';
        $oAudit->contextid = 1;
        $oAudit->updated = $oDate->getDate();
        $aDetails['campaignname'] = 'Campaign 1';
        $aDetails['status'] = OA_ENTITY_STATUS_RUNNING;
        $oAudit->details = serialize($aDetails);
        $oAudit->insert();

        $aParams = [];
        $aResults = $dllAuditPartialMock->getAuditLogForAuditWidget($aParams);

        $this->assertIsArray($aResults);
        $this->assertEquals(5, count($aResults));

        $oNow = new Date();

        foreach ($aResults as $i => $aResRow) {
            $aExpRow = $aExpect[$aResRow['auditid']];

            $this->assertEquals($aExpRow['auditid'], $aResRow['auditid']);
            $this->assertEquals($aExpRow['actionid'], $aResRow['actionid']);
            $this->assertEquals(
                $dllAuditPartialMock->getContextDescription($aExpRow['context']),
                $aResRow['context'],
            );
            $this->assertEquals($aExpRow['contextid'], $aResRow['contextid']);
            $this->assertEquals($aExpRow['parentid'], $aResRow['parentid']);
            $this->assertEquals($aExpRow['username'], $aResRow['username']);
            $this->assertEquals($aExpRow['details']['campaignname'], $aResRow['details']['campaignname']);
            $this->assertEquals($aExpRow['details']['status'], $aResRow['details']['status']);

            $oDate = new Date($aResRow['updated']);
            $oDate->setTZ($oNow->tz);
            $oDate->toUTC();
            $this->assertEquals($aExpRow['updated'], $oDate->getDate());
        }
        // Check that the account_id filter is working
        $aParams = ['account_id' => 2];
        $aResults = $dllAuditPartialMock->getAuditLogForAuditWidget($aParams);

        $this->assertIsArray($aResults);
        $this->assertEquals(1, count($aResults));
    }

    public function testGetContext(): void
    {
        $audit = new OA_Dll_Audit();
        $context = $audit->getContextDescription($table = 'campaigns');
        $doCampaigns = OA_Dal::factoryDO($table);
        $this->assertEquals($context, $doCampaigns->_getContext());

        // test https://developer.openx.org/jira/browse/OX-3105
        // Pear Error when User Log includes records for tables that no longer exist
        $table = 'foo_123';
        $context = $audit->getContextDescription($table);
        $this->assertEquals($context, $table);
    }
}
