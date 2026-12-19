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
 * A class for testing the OA_Admin_Menu_Section class.
 *
 * @package    OpenXAdmin
 * @subpackage TestSuite
 */

namespace RV\Tests\Unit\OA\Admin\Menu;

use PHPUnit\Framework\Attributes\Group;
use RV;
use PEAR;
use OA_Admin_Menu_Section;

#[Group('admin')]
class MenuSectionTest extends Test_OA_Admin_MenuTestCase
{
    protected function setUp(): void
    {
        RV::disableErrorHandling();
    }

    protected function tearDown(): void
    {
        RV::enableErrorHandling();
    }


    public function testConstructor(): void
    {
        $aSectionData = $this->generateSectionData(10);

        for ($i = 0; $i < count($aSectionData); $i++) {
            $data = $aSectionData[$i];
            $section = $this->generateSectionFromData($data);
            $this->assertEquals(null, $section->getParent());
            $this->assertNotNull($section->getSections());
            if (!empty($data['accPerm'])) {
                $this->assertNotNull($section->getChecker());
            } else {
                $this->assertNull($section->getChecker());
            }
            $this->assertEquals([], $section->getSections());
            $this->checkSectionData($data, $section);
        }
    }

    public function testAddToOneParent(): void
    {
        $parent = $this->generateSection(0);
        $sections = $this->generateSections(10, 1);

        for ($i = 0; $i < count($sections); $i++) {
            $parent->add($sections[$i]);
        }

        $children = $parent->getSections();
        $this->assertEquals(count($sections), count($children));

        for ($i = 0; $i < count($sections); $i++) {
            $resultSection = &$parent->get($sections[$i]->getId());
            $this->assertNotNull($resultSection);
            $this->assertSectionsEqual($sections[$i], $resultSection);

            $this->assertSectionsEqual($parent, $sections[$i]->getParent());
            $this->assertSectionsEqual($sections[$i], $children[$i]);
        }

        //TODO test add null or string
    }

    public function testAddTwice(): void
    {
        $parent = $this->generateSection(0);
        $section1 = $this->generateSection(0);
        $fakeSection1 = $this->generateSection(0); //will generate with the
        //same data as the section above

        $this->assertNotSame($section1, $fakeSection1);

        //add once
        $parent->add($section1);
        $resultSection = &$parent->get($section1->getId());
        $this->assertNotNull($resultSection);
        $this->assertSectionsEqual($section1, $resultSection);

        //add again
        $result = $parent->add($section1);
        $this->assertTrue((bool) PEAR::isError($result));
        $this->assertNotNull($parent->get($section1->getId()));

        //add other
        $result = $parent->add($fakeSection1);
        $this->assertTrue((bool) PEAR::isError($result));
    }

    public function testAddToManyParents(): void
    {
        $parent1 = $this->generateSection(0);
        $parent2 = $this->generateSection(1);

        $sections = $this->generateSections(10, 2);

        //add to one parent
        for ($i = 0; $i < count($sections); $i++) {
            $parent1->add($sections[$i]);
        }

        //add to another parent
        for ($i = 0; $i < count($sections); $i++) {
            $parent2->add($sections[$i]);
        }

        //after such sequence parent1 will be broken, but parent2 should be fine
        $children = $parent2->getSections();
        $this->assertEquals(count($sections), count($children));

        for ($i = 0; $i < count($sections); $i++) {
            $this->assertSectionsEqual($parent2, $sections[$i]->getParent());
            $this->assertSectionsEqual($sections[$i], $children[$i]);
        }
    }

    public function testAddToHierarchy(): void
    {
        $parent = $this->generateSection(0);
        $root = $parent;
        $sections = $this->generateSections(10, 1);

        for ($i = 0; $i < count($sections); $i++) {
            $parent->add($sections[$i]);
            $parent = $sections[$i];
        }

        // Walk the hierarchy down from the root: the last section has no children
        $current = $root;
        $this->assertCount(1, $current->getSections());
        while (count($current->getSections()) != 0) {
            $children = $current->getSections();
            $this->assertEquals(1, count($children), "One child expected");
            $child = $children[0];
            $this->assertSectionsEqual($current, $child->getParent());

            //go deeper
            $current = $child;
        }
    }

    public function testGetById(): void
    {
        $parent = $this->generateSection(0);
        $sections = $this->generateSections(10, 1);

        //test get by non existent id
        $child = $parent->get(null);
        $this->assertNull($child);


        $child = $parent->get('some-nonexistent-child-id');
        $this->assertNull($child);

        //test get by id
        for ($i = 0; $i < count($sections); $i++) {
            $parent->add($sections[$i]);
        }

        $this->assertEquals(count($sections), count($parent->getSections()));

        for ($i = 0; $i < count($sections); $i++) {
            $child = $parent->get($sections[$i]->getId());
            $this->assertNotNull($child);
            $this->assertSectionsEqual($child, $sections[$i]);
        }
    }

    public function testGetSections(): void
    {
        $parent = $this->generateSection(0);
        $sections = $this->generateSections(10, 1);

        $this->assertEquals([], $parent->getSections());

        for ($i = 0; $i < count($sections); $i++) {
            $parent->add($sections[$i]);
        }

        $this->assertEquals(count($sections), count($parent->getSections()));

        $children = $parent->getSections();
        for ($i = 0; $i < count($children); $i++) {
            $this->assertNotNull($children[$i]);
            $this->assertSectionsEqual($sections[$i], $children[$i]);
        }
    }

    public function testInsertBeforeIntoEmpty(): void
    {
        $parent = $this->generateSection(0);
        $dummyChild = $this->generateSection(1);
        $insertedChild = $this->generateSection(2);

        $result = $parent->insertBefore($dummyChild->getId(), $insertedChild);
        $this->assertTrue((bool) PEAR::isError($result));
        $this->assertNull($parent->get($insertedChild->getId()));
        $this->assertEquals(0, count($parent->getSections()));
    }

    public function testInsertBeforeNonExistent(): void
    {
        $parent = $this->generateSection(0);
        $dummyChild = $this->generateSection(1);
        $insertedChild = $this->generateSection(2);
        $sections = $this->generateSections(10, 3);

        for ($i = 0; $i < count($sections); $i++) {
            $parent->add($sections[$i]);
        }

        $result = $parent->insertBefore($dummyChild->getId(), $insertedChild);
        $this->assertTrue((bool) PEAR::isError($result));
        $this->assertNull($parent->get($insertedChild->getId()));
        $this->assertEquals(count($sections), count($parent->getSections()));
    }

    public function testInsertBeforeTwice(): void
    {
        $parent = $this->generateSection(0);
        $existingChild = $this->generateSection(1);
        $insertedChild = $this->generateSection(2);

        $parent->add($existingChild);
        $result = $parent->insertBefore($existingChild->getId(), $insertedChild);
        $this->assertFalse((bool) PEAR::isError($result));

        $result = $parent->insertBefore($existingChild->getId(), $insertedChild);
        $this->assertTrue((bool) PEAR::isError($result));
        $this->assertNotNull($parent->get($insertedChild->getId()));
    }

    public function testInsertBeforeFirst(): void
    {
        $parent = $this->generateSection(0);
        $existingChild = $this->generateSection(1);
        $insertedChild = $this->generateSection(2);

        $parent->add($existingChild);
        $result = $parent->insertBefore($existingChild->getId(), $insertedChild);
        $this->assertFalse((bool) PEAR::isError($result));

        $children = $parent->getSections();

        $this->assertEquals(2, count($children));
        $this->assertSectionsEqual($insertedChild, $children[0]);
        $this->assertSectionsEqual($existingChild, $children[1]);
    }

    public function testInsertBeforeNth(): void
    {
        $parent = $this->generateSection(0);
        $insertedChild = $this->generateSection(1);
        $sections = $this->generateSections(10, 2);

        for ($i = 0; $i < count($sections); $i++) {
            $parent->add($sections[$i]);
        }

        $existingChild = $sections[5];
        $id = $existingChild->getId();
        $result = $parent->insertBefore($id, $insertedChild);
        $this->assertFalse((bool) PEAR::isError($result));

        $children = $parent->getSections();
        $this->assertEquals(count($sections) + 1, count($children));
        $this->assertSectionsEqual($insertedChild, $children[5]);
        $this->assertSectionsEqual($existingChild, $children[6]);
    }

    public function testInsertBeforeLast(): void
    {
        $parent = $this->generateSection(0);
        $insertedChild = $this->generateSection(1);
        $sections = $this->generateSections(10, 2);

        for ($i = 0; $i < count($sections); $i++) {
            $parent->add($sections[$i]);
        }
        $existingChild = $sections[9];
        $id = $existingChild->getId();
        $result = $parent->insertBefore($id, $insertedChild);
        $this->assertFalse((bool) PEAR::isError($result));

        $children = $parent->getSections();
        $this->assertEquals(count($sections) + 1, count($children));
        $this->assertSectionsEqual($insertedChild, $children[9]);
        $this->assertSectionsEqual($existingChild, $children[10]);
    }

    public function testInsertAfterIntoEmpty(): void
    {
        $parent = $this->generateSection(0);
        $existingChild = $this->generateSection(1);
        $insertedChild = $this->generateSection(2);

        $result = $parent->insertAfter($existingChild->getId(), $insertedChild);
        $this->assertTrue((bool) PEAR::isError($result));
        $this->assertNull($parent->get($insertedChild->getId()));
        $this->assertEquals(0, count($parent->getSections()));
    }

    public function testInsertAfterNonExistent(): void
    {
        $parent = $this->generateSection(0);
        $dummyChild = $this->generateSection(1);
        $insertedChild = $this->generateSection(2);
        $sections = $this->generateSections(10, 3);

        for ($i = 0; $i < count($sections); $i++) {
            $parent->add($sections[$i]);
        }

        $result = $parent->insertAfter($dummyChild->getId(), $insertedChild);
        $this->assertTrue((bool) PEAR::isError($result));
        $this->assertNull($parent->get($insertedChild->getId()));
        $this->assertEquals(count($sections), count($parent->getSections()));
    }

    public function testInsertAfterTwice(): void
    {
        $parent = $this->generateSection(0);
        $existingChild = $this->generateSection(1);
        $insertedChild = $this->generateSection(2);

        $parent->add($existingChild);
        $result = $parent->insertBefore($existingChild->getId(), $insertedChild);
        $this->assertFalse((bool) PEAR::isError($result));

        $result = $parent->insertAfter($existingChild->getId(), $insertedChild);
        $this->assertTrue((bool) PEAR::isError($result));
        $this->assertNotNull($parent->get($insertedChild->getId()));
    }

    public function testInsertAfterFirst(): void
    {
        $parent = $this->generateSection(0);
        $existingChild = $this->generateSection(1);
        $insertedChild = $this->generateSection(2);

        $parent->add($existingChild);
        $result = $parent->insertAfter($existingChild->getId(), $insertedChild);
        $this->assertFalse((bool) PEAR::isError($result));

        $children = $parent->getSections();

        $this->assertEquals(2, count($children));
        $this->assertSectionsEqual($insertedChild, $children[1]);
        $this->assertSectionsEqual($existingChild, $children[0]);
    }

    public function testInsertAfterNth(): void
    {
        $parent = $this->generateSection(0);
        $insertedChild = $this->generateSection(1);
        $sections = $this->generateSections(10, 2);

        for ($i = 0; $i < count($sections); $i++) {
            $parent->add($sections[$i]);
        }
        $existingChild = $sections[5];
        $id = $existingChild->getId();
        $result = $parent->insertAfter($id, $insertedChild);
        $this->assertFalse((bool) PEAR::isError($result));

        $children = $parent->getSections();
        $this->assertEquals(count($sections) + 1, count($children));
        $this->assertSectionsEqual($insertedChild, $children[6]);
        $this->assertSectionsEqual($existingChild, $children[5]);
    }

    public function testInsertAfterLast(): void
    {
        $parent = $this->generateSection(0);
        $insertedChild = $this->generateSection(1);
        $sections = $this->generateSections(10, 2);

        for ($i = 0; $i < count($sections); $i++) {
            $parent->add($sections[$i]);
        }
        $existingChild = $sections[9];
        $id = $existingChild->getId();
        $result = $parent->insertAfter($id, $insertedChild);
        $this->assertFalse((bool) PEAR::isError($result));

        $children = $parent->getSections();
        $this->assertEquals(count($sections) + 1, count($children));
        $this->assertSectionsEqual($insertedChild, $children[10]);
        $this->assertSectionsEqual($existingChild, $children[9]);
    }


    public function testCreateChecker(): void
    {
        $this->markTestIncomplete('Not implemented');
    }


    public function testIcon(): void
    {
        $section = new OA_Admin_Menu_Section('test', 'Test', 'test.php');
        $this->assertNull($section->getIcon());

        $section->setIcon('calendar');
        $this->assertEquals('calendar', $section->getIcon());

        $section->setIcon('plugins/test/icon.svg');
        $this->assertEquals('plugins/test/icon.svg', $section->getIcon());

        // The menu cache keeps it
        $cached = unserialize(serialize($section));
        $this->assertEquals('plugins/test/icon.svg', $cached->getIcon());

        $section->setIcon('');
        $this->assertNull($section->getIcon());
    }
}
