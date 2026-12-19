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

namespace RV\Tests\Integration\OA\Cache;

class MemcachedDeliveryCacheCommonTest extends DeliveryCacheCommonTest
{
    protected const CACHE_BACKEND = 'oxMemcached';
}
