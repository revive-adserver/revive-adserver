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

namespace RV\Tests\Unit\OA\Maintenance\Priority\DeliveryLimitation;

use Date;
use OA_Maintenance_Priority_DeliveryLimitation_Common;
use PEAR;
use PEAR_Error;
use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;

require_once MAX_PATH . '/lib/OA/Maintenance/Priority/DeliveryLimitation/Common.php';
require_once MAX_PATH . '/lib/pear/Date.php';
/**
 * A class for testing the Maintenance_Priority_DeliveryLimitation_Common class.
 *
 * @package    OpenXMaintenance
 * @subpackage TestSuite
 */
#[Group('mtp')]
class CommonTest extends TestCase
{
    /**
     * A method to test the deliveryBlocked() method.
     *
     * Tests that the method in the class returns a PEAR::Error, as method is abstract.
     */
    public function testDeliveryBlocked(): void
    {
        $oCommon = new OA_Maintenance_Priority_DeliveryLimitation_Common([
            'logical' => null,
            'type' => null,
            'comparison' => null,
            'data' => null,
            'executionorder' => null,
        ]);

        PEAR::pushErrorHandling(null);
        $this->assertTrue($oCommon->deliveryBlocked(new Date()) instanceof PEAR_Error);
        PEAR::popErrorHandling();
    }
}
