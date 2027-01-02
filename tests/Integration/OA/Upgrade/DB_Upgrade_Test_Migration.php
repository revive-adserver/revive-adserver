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

namespace RV\Tests\Integration\OA\Upgrade;

use Migration;

require_once MAX_PATH . '/lib/OA/Upgrade/Migration.php';
class DB_Upgrade_Test_Migration extends Migration
{
    public function beforeAddTable__table_new()
    {
    }

    public function afterAddTable__table_new()
    {
    }

    public function beforeRemoveTable__table2()
    {
    }

    public function afterRemoveTable__table2()
    {
    }

    public function beforeRenameTable__table1_rename()
    {
    }

    public function afterRenameTable__table1_rename()
    {
    }

    public function beforeAddField__table1__c_date_field_new()
    {
    }

    public function afterAddField__table1__c_date_field_new()
    {
    }

    public function beforeAlterField__table1__a_text_field()
    {
    }

    public function afterAlterField__table1__a_text_field()
    {
    }

    public function beforeAlterField__table1__b_id_field()
    {
    }

    public function afterAlterField__table1__b_id_field()
    {
    }

    public function beforeRenameField__table1__b_id_field_renamed()
    {
    }

    public function afterRenameField__table1__b_id_field_renamed()
    {
    }

    public function beforeAddField__table2__b_id_field_pk()
    {
    }

    public function afterAddField__table2__b_id_field_pk()
    {
    }

    public function beforeRemoveField__table1__a_text_field()
    {
    }

    public function afterRemoveField__table1__a_text_field()
    {
    }

    public function beforeAddIndex__table2__table2_pkey()
    {
    }

    public function afterAddIndex__table2__table2_pkey()
    {
    }

    public function beforeAddIndex__table2__index_unique()
    {
    }

    public function afterAddIndex__table2__index_unique()
    {
    }

    public function beforeAddIndex__table2__index_new()
    {
    }

    public function afterAddIndex__table2__index_new()
    {
    }

    public function beforeRemoveIndex__table1__index2()
    {
    }

    public function afterRemoveIndex__table1__index2()
    {
    }
}
