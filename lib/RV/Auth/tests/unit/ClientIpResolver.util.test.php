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

use RV\Auth\BadLoginLogger;
use RV\Auth\ClientIpResolver;

class Test_ClientIpResolver extends UnitTestCase
{
    public function testResolve()
    {
        foreach ($this->provideAddresses() as $case => $aArgs) {
            $this->checkResolve($case, ...$aArgs);
        }
    }

    private function checkResolve(string $case, string $expected, string $proxies, string $remoteAddr, ?string $forwarded)
    {
        $resolver = new ClientIpResolver(['security' => ['trustedProxies' => $proxies]]);

        $this->assertIdentical($expected, $resolver->resolve([
            'REMOTE_ADDR' => $remoteAddr,
            'HTTP_X_FORWARDED_FOR' => $forwarded,
            'HTTP_CLIENT_IP' => '6.6.6.6',
            'HTTP_FORWARDED' => '6.6.6.6',
        ]), $case);
    }

    private function provideAddresses(): array
    {
        return [
            'no proxy' => ['1.1.1.1', '', '1.1.1.1', null],
            'forged header, no proxies set' => ['1.1.1.1', '', '1.1.1.1', '2.2.2.2'],
            'forged header, not from a proxy' => ['1.1.1.1', '10.0.0.1', '1.1.1.1', '2.2.2.2'],
            'proxy' => ['2.2.2.2', '10.0.0.1', '10.0.0.1', '2.2.2.2'],
            'proxy, no header' => ['10.0.0.1', '10.0.0.1', '10.0.0.1', null],
            'forged header, through a proxy' => ['2.2.2.2', '10.0.0.1', '10.0.0.1', '9.9.9.9, 2.2.2.2'],
            'proxy chain in a range' => ['2.2.2.2', '192.168.0.1, 10.0.0.0/8', '10.0.0.1', '9.9.9.9, 2.2.2.2, 192.168.0.1, 10.2.3.4'],
            'private client' => ['172.16.0.5', '10.0.0.1', '10.0.0.1', '172.16.0.5'],
            'invalid entry' => ['10.0.0.1', '10.0.0.1', '10.0.0.1', '2.2.2.2, unknown'],
            'port' => ['2.2.2.2', '10.0.0.1', '10.0.0.1', '2.2.2.2:1234'],
            'IPv6' => ['2001:db8::1', 'fd00::/8', 'fd00::1', '[2001:DB8:0::1]:443'],
            'IPv4-mapped' => ['2.2.2.2', '10.0.0.0/8', '::ffff:10.0.0.1', '::ffff:2.2.2.2'],
            'invalid address' => ['', '', 'foo', null],
        ];
    }

    public function testResolveSubject(): void
    {
        $resolver = new ClientIpResolver([]);

        $this->assertIdentical('1.2.3.4', $resolver->resolveSubject(['REMOTE_ADDR' => '1.2.3.4']));
        $this->assertIdentical('2001:db8:1:2::/64', $resolver->resolveSubject(['REMOTE_ADDR' => '2001:db8:1:2:3:4:5:6']));
        $this->assertIdentical('', $resolver->resolveSubject([]));
    }

    public function testIsValidProxy(): void
    {
        foreach (['10.0.0.1', '10.0.0.0/8', '::1', 'fd00::/8', '10.0.0.0/32'] as $proxy) {
            $this->assertTrue(ClientIpResolver::isValidProxy($proxy), $proxy);
        }
        foreach (['foo', '10.0.0', '10.0.0.0/33', '10.0.0.0/', '10.0.0.0/-1', 'fd00::/129'] as $proxy) {
            $this->assertFalse(ClientIpResolver::isValidProxy($proxy), $proxy);
        }
    }

    /**
     * The next attempt in the same request must not use the address of the headers
     */
    public function testBadLoginLoggerKeepsAddress(): void
    {
        $aServer = $_SERVER;
        $log = MAX_PATH . '/var/testClientIpResolver.log';
        $_SERVER['REMOTE_ADDR'] = '1.1.1.1';
        $_SERVER['HTTP_X_FORWARDED_FOR'] = '2.2.2.2';

        try {
            (new BadLoginLogger(['security' => ['badLoginLogPath' => $log]]))->log();
            $this->assertTrue(str_ends_with(file_get_contents($log), ": 2.2.2.2\n"));
            $this->assertIdentical('1.1.1.1', (new ClientIpResolver([]))->resolve());
        } finally {
            $_SERVER = $aServer;
            @unlink($log);
        }
    }
}
