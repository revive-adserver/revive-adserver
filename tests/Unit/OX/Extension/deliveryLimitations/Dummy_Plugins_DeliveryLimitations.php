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

namespace RV\Tests\Unit\OX\Extension\deliveryLimitations;

use Plugins_DeliveryLimitations;

require_once MAX_PATH . '/lib/OX/Extension/deliveryLimitations/DeliveryLimitations.php';
class Dummy_Plugins_DeliveryLimitations extends Plugins_DeliveryLimitations
{
    public function getName()
    {
        return 'bla';
    }
}
