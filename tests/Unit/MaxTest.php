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

namespace RV\Tests\Unit;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use MAX;

require_once MAX_PATH . '/lib/Max.php';
/**
 * A class for testing the common.php functions.
 *
 * @package    MaxDelivery
 * @subpackage TestSuite
 */
#[Group('lib')]
class MaxTest extends TestCase
{
    /** @var int */
    public $original_server_port;

    protected function setUp(): void
    {
        $this->original_server_port = $_SERVER['SERVER_PORT'] ?? null;
        $GLOBALS['_MAX']['CONF']['webpath']['admin']     = 'www.maxstore.net/www/admin';
        //$GLOBALS['_MAX']['CONF']['webpath']['imagesSSL']  = 'secure.maxstore.net/www/admin/images';
    }

    protected function tearDown(): void
    {
        if (null !== $this->original_server_port) {
            $_SERVER['SERVER_PORT'] = $this->original_server_port;
        }
    }

    public function test_constructURL_Includes_Nonstandard_Secure_Port_Number(): void
    {
        $http = $GLOBALS['_MAX']['HTTP'];
        $GLOBALS['_MAX']['HTTP'] = 'https://';
        $_SERVER['SERVER_PORT'] = 4430;
        $GLOBALS['_MAX']['CONF']['openads']['sslPort']  = 4430;
        $url    = MAX::constructURL(MAX_URL_ADMIN, 'test.html');
        $this->assertEquals('https://www.maxstore.net:4430/www/admin/test.html', $url, "A non-standard port number should be explicitly provided in delivery URLs. %s");
        $GLOBALS['_MAX']['HTTP'] = $http;
    }

}
