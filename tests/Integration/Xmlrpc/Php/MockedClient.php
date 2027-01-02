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

use XML_RPC_Server;

/**
 * An XML-RPC client calling the API servers directly
 */
class MockedClient
{
    public ?string $service = null;

    /**
     * @var array<string, XML_RPC_Server>
     */
    private array $aServers = [];

    public function __construct(private readonly int $apiVersion)
    {
    }

    public function send($msg)
    {
        // Only create the payload if it was not created previously
        if (empty($msg->payload)) {
            $msg->createPayload();
        }

        if (2 === $this->apiVersion) {
            // API v2 has a single endpoint
            $this->service = 'index.php';
        }
        $this->aServers[$this->service] ??= $this->createServer();

        $GLOBALS['HTTP_RAW_POST_DATA'] = $msg->payload;
        $this->aServers[$this->service]->createServerPayload();
        unset($GLOBALS['HTTP_RAW_POST_DATA']);

        return $msg->parseResponse($this->aServers[$this->service]->server_payload);
    }

    /**
     * Loads the server for the service, without including init.php, as the
     * test environment is already initialised, and without servicing now
     */
    private function createServer(): XML_RPC_Server
    {
        if (2 === $this->apiVersion) {
            $dir = MAX_PATH . '/var/cache/test_api_v2';
            if (!is_dir($dir)) {
                mkdir($dir);
            }
            foreach (glob(MAX_PATH . '/www/api/v2/xmlrpc/*.php') as $source) {
                $file = file_get_contents($source);
                $file = str_replace("require_once '../../../../init.php';", '', $file);
                $file = str_replace('new XML_RPC_Server($dispatches, 1)', 'new XML_RPC_Server($dispatches, 0)', $file);
                file_put_contents($dir . '/' . basename($source), $file);
            }
            $file = $dir . '/index.php';
        } else {
            $code = file_get_contents(MAX_PATH . '/www/api/v1/xmlrpc/' . $this->service);
            $code = str_replace("require_once '../../../../init.php';", '', $code);
            $code = preg_replace('#1,? +// *serviceNow#i', '0', $code);
            $file = MAX_PATH . '/var/cache/test_api_' . $this->service;
            file_put_contents($file, $code);
        }

        // The server files are scripts, which create $server
        $server = null;
        require_once $file;

        return new XML_RPC_Server($server->dmap, 0);
    }
}
