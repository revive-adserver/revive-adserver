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

use Language_Loader;
use PHPUnit\Framework\Attributes\Group;
use RV\Tests\DalTestCase;
use DataGenerator;
use OA_Dal;

require_once MAX_PATH . '/lib/OA/Dal.php';
Language_Loader::load();
/**
 * A class for testing non standard DataObjects_Channel methods
 *
 * @package    MaxDal
 * @subpackage TestSuite
 *
 */
#[Group('dal')]
class Acls_channelTest extends DalTestCase
{
    protected function tearDown(): void
    {
        DataGenerator::cleanUp();
    }

    public function testDuplicate(): void
    {
        //  create test channel
        $doChannel = OA_Dal::factoryDO('channel');
        $doChannel->acls_updated = '2007-04-03 19:29:54';
        $channelId = DataGenerator::generateOne($doChannel, true);

        //  create test acls
        $doAcls = OA_Dal::factoryDO('acls_channel');
        $doAcls->channelid = $channelId;
        $doAcls->type = 'Client:Ip';
        $doAcls->comparison = '==';
        $doAcls->data = '127.0.0.1';
        $doAcls->executionorder = 1;
        $doAcls->insert();

        $doAcls = OA_Dal::factoryDO('acls_channel');
        $doAcls->channelid = $channelId;
        $doAcls->type = 'Client:Domain';
        $doAcls->comparison = '==';
        $doAcls->data = 'example.com';
        $doAcls->executionorder = 2;
        $doAcls->insert();

        // duplicate
        $newChannelId = OA_Dal::staticDuplicate('channel', $channelId);

        //  retrieve acls for original and duplicate channel
        $doAcls = OA_Dal::factoryDO('acls_channel');
        $doAcls->channelid = $channelId;
        $doAcls->orderBy('executionorder');
        if ($doAcls->find()) {
            while ($doAcls->fetch()) {
                $aAcls[] = clone ($doAcls);
            }
        }

        $doNewAcls = OA_Dal::factoryDO('acls_channel');
        $doNewAcls->channelid = $newChannelId;
        $doNewAcls->orderBy('executionorder');
        if ($doNewAcls->find()) {
            while ($doNewAcls->fetch()) {
                $aNewAcls[] = clone ($doNewAcls);
            }
        }

        //  iterate through acls ensuring they were properly copied
        $this->assertEquals(count($aAcls), count($aNewAcls));
        for ($x = 0; $x < count($aAcls); $x++) {
            $this->assertNotEquals($aAcls[$x]->channelid, $aNewAcls[$x]->channelid);
            $this->assertEqualDataObjects($this->stripKeys($aAcls[$x]), $this->stripKeys($aNewAcls[$x]));
        }
    }
}
