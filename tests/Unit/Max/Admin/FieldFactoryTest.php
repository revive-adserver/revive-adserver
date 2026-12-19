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

namespace RV\Tests\Unit\Max\Admin;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use FieldFactory;
use Admin_UI_TextField;

require_once MAX_PATH . '/lib/max/Admin/UI/FieldFactory.php';
#[Group('admin')]
class FieldFactoryTest extends TestCase
{
    public function testGenerateTextField(): void
    {
        $factory = new FieldFactory();
        $field = $factory->newField('edit');
        $this->assertInstanceOf(Admin_UI_TextField::class, $field);
    }
}
