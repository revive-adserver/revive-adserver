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

namespace RV\Tests;

use DB_DataObject;
use OA_Dal;

require_once MAX_PATH . '/lib/OA/Dal/DataGenerator.php';

/**
 * A base class for the tests of DataObjects and of the DALs built on them,
 * in place of the SimpleTest DalUnitTestCase in lib/max/Dal/tests/util,
 * which stays for the plugins' own tests.
 */
abstract class DalTestCase extends TestCase
{
    /**
     * Whether DataObjects are compared without their "updated" field
     */
    public bool $stripUpdated = true;

    /**
     * Asserts that two DataObjects have equal values, ignoring their private
     * fields (those starting with "_") and, see $stripUpdated, "updated".
     */
    public function assertEqualDataObjects($expected, $actual, string $message = ''): void
    {
        $this->assertEquals(
            $this->stripUpdated($this->stripPrivateFields($expected)),
            $this->stripUpdated($this->stripPrivateFields($actual)),
            $message,
        );
    }

    /**
     * Asserts that two DataObjects have different values, ignoring their
     * private fields and, see $stripUpdated, "updated".
     */
    public function assertNotEqualDataObjects($expected, $actual, string $message = ''): void
    {
        $this->assertNotEquals(
            $this->stripUpdated($this->stripPrivateFields($expected)),
            $this->stripUpdated($this->stripPrivateFields($actual)),
            $message,
        );
    }

    /**
     * Unsets the private fields (those starting with "_") of a DataObject
     */
    public function stripPrivateFields($do)
    {
        if (is_object($do)) {
            foreach (array_keys(get_object_vars($do)) as $field) {
                if (str_starts_with($field, '_')) {
                    unset($do->$field);
                }
            }
        }

        return $do;
    }

    /**
     * Unsets the primary keys of a DataObject
     */
    public function stripKeys($do)
    {
        if ($do instanceof DB_DataObject) {
            foreach ($do->keys() as $key) {
                unset($do->$key);
            }
        }

        return $do;
    }

    public function stripUpdated($do)
    {
        if ($this->stripUpdated && !empty($do->refreshUpdatedFieldIfExists)) {
            unset($do->updated);
        }

        return $do;
    }

    public function getPrefix()
    {
        return OA_Dal::getTablePrefix();
    }
}
