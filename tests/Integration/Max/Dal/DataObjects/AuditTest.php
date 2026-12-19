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
use DataGenerator;
use OA_Dal;
use RV\Tests\DalTestCase;
use DataObjects_Banners;

require_once MAX_PATH . '/lib/OA/Dal.php';
/**
 * A class for testing non standard DataObjects_Audit methods
 *
 * @package    MaxDal
 * @subpackage TestSuite
 *
 */
#[Group('dal')]
class AuditTest extends DalTestCase
{
    protected function setUp(): void
    {
        DataGenerator::cleanUp();

        parent::setUp();
    }

    protected function tearDown(): void
    {
        DataGenerator::cleanUp();
    }

    public function testBelongsToAccount(): void
    {
        OA_Dal::factoryDO('banners');
        $doMockBanners = $this->createPartialMock(DataObjects_Banners::class, ['getOwningAccountIds']);
        $doMockBanners->init();

        $clientId = DataGenerator::generateOne('clients', true);
        $doClients = OA_Dal::staticGetDO('clients', $clientId);
        $agencyId = $doClients->agencyid;
        $accountId = $doClients->account_id;

        $doAgency = OA_Dal::staticGetDO('agency', $agencyId);
        $managerId = $doAgency->account_id;

        $dg = new DataGenerator();
        $dg->setData('campaigns', ['clientid' => [$clientId]]);
        $doMockBanners->method('getOwningAccountIds')->willReturn([
            OA_ACCOUNT_MANAGER => $managerId,
            OA_ACCOUNT_ADVERTISER => $accountId,
        ]);

        $this->enableAuditing(true);
        $bannerId = $dg->generateOne($doMockBanners, true);
        $this->enableAuditing(false);

        $doAudit = OA_Dal::factoryDO('audit');
        $doAudit->context = 'banners';
        $doAudit->contextid = $bannerId;
        $this->assertTrue((bool) $doAudit->find(true));
        $this->assertTrue((bool) $doAudit->belongsToAccount($accountId, false));

        // generate different audit on campaign
        $dg = new DataGenerator();
        $doMockBanners = $this->createPartialMock(DataObjects_Banners::class, ['getOwningAccountIds']);
        $doMockBanners->init();

        $clientId2 = DataGenerator::generateOne('clients', true);
        $doClients = OA_Dal::staticGetDO('clients', $clientId2);
        $agencyId2 = $doClients->agencyid;
        $accountId2 = $doClients->account_id;

        $doAgency = OA_Dal::staticGetDO('agency', $agencyId2);
        $managerId2 = $doAgency->account_id;

        $dg->setData('campaigns', ['clientid' => [$clientId2]]);
        $doMockBanners->method('getOwningAccountIds')->willReturn([
            OA_ACCOUNT_MANAGER => $managerId2,
            OA_ACCOUNT_ADVERTISER => $accountId2,
        ]);

        $this->enableAuditing(true);
        $bannerId2 = $dg->generateOne($doMockBanners, true);
        $this->enableAuditing(false);

        $doAudit = OA_Dal::factoryDO('audit');
        $doAudit->context = 'banners';
        $doAudit->contextid = $bannerId2;
        $this->assertTrue((bool) $doAudit->find(true));
        $this->assertTrue((bool) $doAudit->belongsToAccount($accountId2, false));
        $this->assertFalse((bool) $doAudit->belongsToAccount($accountId, false));
    }

    /**
     * Turn on/off auditing
     *
     * @param boolean $audit
     */
    public function enableAuditing($audit)
    {
        $GLOBALS['_MAX']['CONF']['audit']['enabled'] = $audit;
    }
}
