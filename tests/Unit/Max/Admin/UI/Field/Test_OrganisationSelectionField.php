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

namespace RV\Tests\Unit\Max\Admin\UI\Field;

use Admin_UI_OrganisationSelectionField;

require_once MAX_PATH . '/lib/max/Admin/UI/Field/OrganisationSelectionField.php';
class Test_OrganisationSelectionField extends Admin_UI_OrganisationSelectionField
{
    public function _getAdvertisers()
    {
        return [392 => ['advertiser_id' => 392]];
    }

    public function _getPublishers()
    {
        return [768 => ['publisher_id' => 768]];
    }
}
