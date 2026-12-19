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

use XML_RPC_Message;
use XML_RPC_Response;

/**
 * The tests of the XML-RPC server
 */
abstract class ServerTestCase extends ApiTestCase
{
    public function testUnexpectedElement(): void
    {
        $message = new XML_RPC_Message('');
        $message->payload = <<<XML
<?xml version="1.0"?>
<methodCall>
  <methodName>system.listMethods</methodName>
  <params>
    <param><value><nil/></value></param>
  </params>
</methodCall>
XML;

        /** @var XML_RPC_Response $result */
        $result = $this->oApi->_getClient('LogonXmlRpcService.php')->send($message);

        $this->assertEquals('Invalid request payload: xmlrpc element NIL cannot be child of VALUE', $result->faultString());
    }
}
