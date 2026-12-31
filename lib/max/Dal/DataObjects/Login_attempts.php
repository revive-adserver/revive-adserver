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
 * Table Definition for login_attempts
 */
require_once 'DB_DataObjectCommon.php';

class DataObjects_Login_attempts extends DB_DataObjectCommon
{
    ###START_AUTOCODE
    /* the code below is auto generated do not remove the above tag */

    public $__table = 'login_attempts';                    // table name
    public $login_attempt_id;                // INT(10) => openads_int => 129
    public $username_hash;                   // VARCHAR(64) => openads_varchar => 130
    public $ip;                              // VARCHAR(45) => openads_varchar => 130
    public $success;                         // SMALLINT(1) => openads_smallint => 129
    public $attempted;                       // DATETIME() => openads_datetime => 142

    /* Static get */
    public static function staticGet($k, $v = null)
    {
        return DB_DataObject::staticGetFromClassName('DataObjects_Login_attempts', $k, $v);
    }

    public $defaultValues = [
        'username_hash' => '',
        'ip' => '',
        'success' => 0,
        'attempted' => '%DATE_TIME%',
    ];

    /* the code above is auto generated do not remove the tag below */
    ###END_AUTOCODE
}
