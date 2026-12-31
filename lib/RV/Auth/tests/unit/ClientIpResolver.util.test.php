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
            'IPv4-mapped proxy' => ['2.2.2.2', '::ffff:10.0.0.1', '10.0.0.1', '2.2.2.2'],
            'IPv4-mapped proxies' => ['2.2.2.2', '::ffff:10.0.0.0/104', '::ffff:10.2.3.4', '2.2.2.2'],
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
        foreach (['10.0.0.1', '10.0.0.0/8', '::1', 'fd00::/8', '10.0.0.0/32', '::ffff:10.0.0.1', '::ffff:10.0.0.0/104'] as $proxy) {
            $this->assertTrue(ClientIpResolver::isValidProxy($proxy), $proxy);
        }
        foreach (['foo', '10.0.0', '10.0.0.0/33', '10.0.0.0/', '10.0.0.0/-1', 'fd00::/129', '::ffff:10.0.0.0/90'] as $proxy) {
            $this->assertFalse(ClientIpResolver::isValidProxy($proxy), $proxy);
        }
    }

    public function testIsVerified(): void
    {
        $this->assertTrue(ClientIpResolver::isVerified('2.2.2.2'));
        $this->assertTrue(ClientIpResolver::isVerified('2001:db8:1:2::/64'));
        $this->assertFalse(ClientIpResolver::isVerified('?2.2.2.2'));
        $this->assertFalse(ClientIpResolver::isVerified(''));
    }

    /**
     * The users of a proxy that isn't set must not share the limit of its IP address
     */
    public function testUnknownProxy(): void
    {
        $private = ['REMOTE_ADDR' => '10.0.0.1', 'HTTP_X_FORWARDED_FOR' => '2.2.2.2'];
        // Anyone could send the header, to avoid being limited
        $public = ['REMOTE_ADDR' => '1.1.1.1', 'HTTP_X_FORWARDED_FOR' => '2.2.2.2'];

        $resolver = new ClientIpResolver([]);
        $this->assertIdentical('?2.2.2.2', $resolver->resolveSubject($private));
        $this->assertIdentical('?3.3.3.3', $resolver->resolveSubject(['HTTP_X_FORWARDED_FOR' => '2.2.2.2, 3.3.3.3'] + $private));
        $this->assertIdentical('?3.3.3.3', $resolver->resolveSubject(['HTTP_X_FORWARDED_FOR' => '2.2.2.2, 3.3.3.3, 10.0.0.5'] + $private));
        $this->assertIdentical('?10.0.0.5', $resolver->resolveSubject(['HTTP_X_FORWARDED_FOR' => '10.0.0.7, 10.0.0.5'] + $private));
        $this->assertIdentical('?2001:db8:1:2::/64', $resolver->resolveSubject(['HTTP_X_FORWARDED_FOR' => '2001:db8:1:2:3::4'] + $private));
        $this->assertIdentical('', $resolver->resolveSubject(['HTTP_X_FORWARDED_FOR' => 'unknown'] + $private));
        $this->assertIdentical('10.0.0.1', $resolver->getUntrustedProxy($private));
        $this->assertIdentical('1.1.1.1', $resolver->resolveSubject($public));
        $this->assertIdentical('1.1.1.1', $resolver->getUntrustedProxy($public));
        $this->assertIdentical('10.0.0.1', $resolver->resolveSubject(['REMOTE_ADDR' => '10.0.0.1']));
        $this->assertNull($resolver->getUntrustedProxy(['REMOTE_ADDR' => '10.0.0.1']));

        $resolver = new ClientIpResolver(['security' => ['trustedProxies' => '10.0.0.1']]);
        $this->assertIdentical('2.2.2.2', $resolver->resolveSubject($private));
        $this->assertNull($resolver->getUntrustedProxy($private));
        $this->assertIdentical('10.0.0.2', $resolver->resolveSubject(['REMOTE_ADDR' => '10.0.0.2'] + $private));
        $this->assertIdentical('10.0.0.2', $resolver->getUntrustedProxy(['REMOTE_ADDR' => '10.0.0.2'] + $private));
    }

    /**
     * These tests run on the command line too, but some pretend not to
     */
    public function testIsCommandLine()
    {
        $resolver = new ClientIpResolver([]);

        $this->assertTrue($resolver->isCommandLine([]));
        $this->assertFalse($resolver->isCommandLine(['REMOTE_ADDR' => '1.1.1.1']));
        // Unknown isn't the same as none
        $this->assertFalse($resolver->isCommandLine(['REMOTE_ADDR' => '']));
    }

    /**
     * The next attempt in the same request must not use the address of the headers
     */
    public function testBadLoginLoggerKeepsAddress(): void
    {
        $aServer = $_SERVER;
        $log = MAX_PATH . '/var/testClientIpResolver.log';
        $_SERVER['REMOTE_ADDR'] = '10.0.0.1';
        $_SERVER['HTTP_X_FORWARDED_FOR'] = '2.2.2.2';

        try {
            (new BadLoginLogger(['security' => ['badLoginLogPath' => $log]]))->log();
            $this->assertTrue(str_ends_with(file_get_contents($log), ": 2.2.2.2\n"));
            $this->assertIdentical('10.0.0.1', (new ClientIpResolver([]))->resolve());
        } finally {
            $_SERVER = $aServer;
            @unlink($log);
        }
    }
}
