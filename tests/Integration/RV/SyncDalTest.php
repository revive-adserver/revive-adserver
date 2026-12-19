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

namespace RV\Tests\Integration\RV;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use OA_Dal_ApplicationVariables;
use stdClass;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use RV\Sync;

require_once MAX_PATH . '/lib/OA/Dal/ApplicationVariables.php';
#[Group('dal')]
class SyncDalTest extends TestCase
{
    private array $history = [];

    protected function setUp(): void
    {
        OA_Dal_ApplicationVariables::cleanCache();
        OA_Dal_ApplicationVariables::set('oa_version', '6.0.8');
        OA_Dal_ApplicationVariables::set('platform_hash', 'existing-installation');
        OA_Dal_ApplicationVariables::set('sync_registered_email', 'admin@example.test');
    }

    protected function tearDown(): void
    {
        foreach (array_keys(OA_Dal_ApplicationVariables::getAll()) as $name) {
            OA_Dal_ApplicationVariables::delete($name);
        }
    }

    private function sync(array $responses, bool $shareStack = false, bool $enabled = true, string $endpoint = 'https://sync.example.test/v1/sync', ?string $minimumStability = null): Sync
    {
        $this->history = [];
        $handler = HandlerStack::create(new MockHandler($responses));
        $handler->push(Middleware::history($this->history));
        $conf = $GLOBALS['_MAX']['CONF'];
        $conf['sync'] = ['checkForUpdates' => $enabled, 'shareStack' => $shareStack];
        if ($minimumStability !== null) {
            $conf['sync']['minimumStability'] = $minimumStability;
        }
        $conf['oacSync'] = ['path' => '/xmlrpc.php'];
        $conf['rvSync'] = ['endpoint' => $endpoint];
        return new Sync($conf, null, new Client(['handler' => $handler]));
    }

    private function release(string $version = '6100.400', string $readable = '6.1.0'): array
    {
        return [
            'product_name' => 'Revive Adserver',
            'config_version' => $version,
            'config_readable' => $readable,
            'security_fix' => 1,
            'description' => 'Security & maintenance',
            'url_zip' => 'https://example.test/revive-' . $readable . '.zip',
            'url_tgz' => 'https://example.test/revive-' . $readable . '.tar.gz',
        ];
    }

    public function testSuggestedReleasesAndRequest(): void
    {
        foreach ([[$this->release()], [$this->release(), $this->release('6009.400', '6.0.9')]] as $updates) {
            $sync = $this->sync([new Response(200, [], json_encode(['updates' => $updates]))]);
            $this->assertEquals([0, $updates], $sync->checkForUpdates());
            $this->assertEquals(unserialize(OA_Dal_ApplicationVariables::get('sync_cache')), $updates);
            $this->assertTrue(OA_Dal_ApplicationVariables::get('sync_timestamp') > 0);
            $this->assertTrue((bool) OA_Dal_ApplicationVariables::get('sync_last_run'));
            $request = $this->history[0]['request'];
            $this->assertEquals('POST', $request->getMethod());
            $this->assertEquals('https://sync.example.test/v1/sync', (string) $request->getUri());
            $this->assertEquals('application/json', $request->getHeaderLine('Content-Type'));
            $payload = json_decode((string) $request->getBody());
            $this->assertEquals('6008.4', $payload->version);
            $this->assertEquals(PRODUCT_NAME, $payload->product);
            $this->assertEquals('existing-installation', $payload->platform_hash);
            $this->assertEquals('admin@example.test', $payload->email);
            $this->assertEquals('stable', $payload->minimum_stability);
            $this->assertEquals(new stdClass(), $payload->software);
            $this->assertEquals(true, $this->history[0]['options']['verify']);
            $this->assertEquals(false, $this->history[0]['options']['allow_redirects']);
            $this->assertEquals(10, $this->history[0]['options']['timeout']);
        }
    }

    public function testDevelopmentReleaseStabilityIsSent(): void
    {
        $sync = $this->sync([new Response(200, [], '{"updates":[]}')], minimumStability: 'dev');
        $this->assertEquals(800, $sync->checkForUpdates()[0]);
        $payload = json_decode((string) $this->history[0]['request']->getBody(), true);
        $this->assertEquals('dev', $payload['minimum_stability']);
    }

    public function testStackOptInAndPlatformHashGeneration(): void
    {
        OA_Dal_ApplicationVariables::delete('platform_hash');
        $sync = $this->sync([new Response(200, [], '{"updates":[]}')], true);
        $this->assertEquals(800, $sync->checkForUpdates()[0]);
        $payload = json_decode((string) $this->history[0]['request']->getBody(), true);
        $this->assertEquals(40, strlen($payload['platform_hash']));
        $this->assertEquals($payload['platform_hash'], OA_Dal_ApplicationVariables::get('platform_hash'));
        $this->assertEquals(PHP_VERSION, $payload['software']['php_version']);
        $this->assertEquals($payload['software']['php_extensions'], get_loaded_extensions());
        $this->assertEquals(false, $payload['software']['php_safe_mode']);
        $this->assertTrue(is_string($payload['software']['db_version']));
    }

    public function testNullableDownloadUrlsAndConfiguredEndpoint(): void
    {
        $release = $this->release();
        $release['url_zip'] = null;
        $release['url_tgz'] = null;
        $sync = $this->sync([new Response(200, [], json_encode(['updates' => [$release]]))], endpoint: 'http://localhost:8080/v1/sync');
        $release['url_zip'] = '';
        $release['url_tgz'] = '';
        $this->assertEquals([0, [$release]], $sync->checkForUpdates());
        $this->assertEquals('http://localhost:8080/v1/sync', (string) $this->history[0]['request']->getUri());
    }

    public function testNoUpdatesClearsCache(): void
    {
        OA_Dal_ApplicationVariables::set('sync_cache', serialize([$this->release()]));
        $sync = $this->sync([new Response(200, [], '{"updates":[]}')]);
        $this->assertEquals(800, $sync->checkForUpdates()[0]);
        $this->assertEquals([], unserialize(OA_Dal_ApplicationVariables::get('sync_cache')));
        $this->assertTrue(OA_Dal_ApplicationVariables::get('sync_timestamp') > 0);
    }

    public function testFailuresPreserveCacheAndTimestamps(): void
    {
        $responses = [
            new Response(500, [], '{"error":{"code":899,"message":"Failure"}}'),
            new Response(302, ['Location' => 'http://sync.example.test/v1/sync']),
            new Response(200, [], '<html>Proxy error</html>'),
            new Response(200, [], '{}'),
            new Response(200, [], '{"updates":null}'),
            new Response(200, [], '{"updates":{}}'),
            new Response(200, [], '{"updates":{"wrong":[]}}'),
            new Response(200, [], '{"updates":[{}]}'),
            new ConnectException('Connection failed', new Request('POST', 'https://sync.example.test')),
        ];
        foreach ($responses as $response) {
            OA_Dal_ApplicationVariables::set('sync_cache', 'old-cache');
            OA_Dal_ApplicationVariables::set('sync_timestamp', '123');
            OA_Dal_ApplicationVariables::set('sync_last_run', 'previous-run');
            $sync = $this->sync([$response]);
            $this->assertEquals(-1, $sync->checkForUpdates()[0]);
            $this->assertEquals('old-cache', OA_Dal_ApplicationVariables::get('sync_cache'));
            $this->assertEquals('123', OA_Dal_ApplicationVariables::get('sync_timestamp'));
            $this->assertEquals('previous-run', OA_Dal_ApplicationVariables::get('sync_last_run'));
        }
    }

    public function testContainerProvidesSyncService(): void
    {
        $savedConf = $GLOBALS['_MAX']['CONF'];
        $GLOBALS['_MAX']['CONF']['rvSync'] = ['endpoint' => 'http://localhost:8080/v1/sync'];
        try {
            $sync = RV_getContainer()->get(Sync::class);
            $this->assertInstanceOf(Sync::class, $sync);
            $this->assertEquals($sync, RV_getContainer()->get(Sync::class));
            $this->assertEquals('http://localhost:8080/v1/sync', $sync->_conf['endpoint']);
        } finally {
            $GLOBALS['_MAX']['CONF'] = $savedConf;
        }
    }

    public function testDisabledDoesNotContactServer(): void
    {
        $sync = $this->sync([], false, false);
        $this->assertEquals(-2, $sync->checkForUpdates()[0]);
        $this->assertEquals([], $this->history);
        $this->assertNull(OA_Dal_ApplicationVariables::get('sync_timestamp'));
    }
}
