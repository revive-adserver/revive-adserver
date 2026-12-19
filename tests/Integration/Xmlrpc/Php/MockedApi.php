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

namespace RV\Tests\Integration\Xmlrpc\Php;

use OA_Api_Xmlrpc;

/**
 * The API client, sending its messages to MockedClient. OA_Api_Xmlrpc is
 * the class of the client ApiTestCase loads, for API v1 or v2.
 */
class MockedApi extends OA_Api_Xmlrpc
{
    public function __construct($username, $password, private readonly MockedClient $oClient)
    {
        parent::__construct('foo', 'bar', $username, $password);
    }

    public function _getClient($service = null)
    {
        $this->oClient->service = $service;

        return $this->oClient;
    }
}
