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
 * Table Definition for login_blocks
 */
require_once 'DB_DataObjectCommon.php';

class DataObjects_Login_blocks extends DB_DataObjectCommon
{
    ###START_AUTOCODE
    /* the code below is auto generated do not remove the above tag */

    public $__table = 'login_blocks';                      // table name
    public $login_block_id;                  // INT(10) => openads_int => 129
    public $block_type;                      // VARCHAR(16) => openads_varchar => 130
    public $subject;                         // VARCHAR(64) => openads_varchar => 130
    public $username;                        // VARCHAR(64) => openads_varchar => 2
    public $created;                         // DATETIME() => openads_datetime => 142
    public $expires;                         // DATETIME() => openads_datetime => 142
    public $rejected;                        // INT(10) => openads_int => 129

    /* Static get */
    public static function staticGet($k, $v = null)
    {
        return DB_DataObject::staticGetFromClassName('DataObjects_Login_blocks', $k, $v);
    }

    public $defaultValues = [
        'block_type' => '',
        'subject' => '',
        'created' => '%DATE_TIME%',
        'expires' => '%DATE_TIME%',
        'rejected' => 0,
    ];

    /* the code above is auto generated do not remove the tag below */
    ###END_AUTOCODE
}
