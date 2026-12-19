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

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;

require_once MAX_PATH . '/lib/max/Admin/UI/FieldFactory.php';
#[Group('admin')]
class OrganisationSelectionFieldTest extends TestCase
{
    public function testAdvertiserIsAcceptedFromQueryString(): void
    {
        $query_array = [
            'example_advertiser' => 392,
        ];

        $field = new Test_OrganisationSelectionField();
        $field->setName('example');

        $field->setValueFromArray($query_array);
        $scope = $field->getValue();
        $advertiser_id = $scope->getAdvertiserId();

        $this->assertEquals(392, $advertiser_id);
    }

    public function testPublisherIsAcceptedFromQueryString(): void
    {
        $query_array = [
            'example_publisher' => 768,
        ];

        $field = new Test_OrganisationSelectionField();
        $field->setName('example');

        $field->setValueFromArray($query_array);
        $scope = $field->getValue();
        $publisher_id = $scope->getPublisherId();

        $this->assertEquals(768, $publisher_id);
    }

    public function testUnlistedAdvertiserIsRejected(): void
    {
        $field = new Test_OrganisationSelectionField('example');
        $field->setValueFromArray(['example_advertiser' => 393]);

        $this->assertFalse((bool) $field->getValue()->getAdvertiserId());
    }

    public function testUnlistedPublisherIsRejected(): void
    {
        $field = new Test_OrganisationSelectionField('example');
        $field->setValueFromArray(['example_publisher' => 769]);

        $this->assertFalse((bool) $field->getValue()->getPublisherId());
    }
}
