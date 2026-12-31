<?php

namespace RV\Auth;

use Symfony\Component\HttpFoundation\IpUtils;

/**
 * Finds the IP address of the client trying to log in.
 *
 * MAX_remotehostSetRealIpAddress() can't be used here: it trusts the headers
 * sent by anyone, so changing X-Forwarded-For would be enough to get around
 * the limits on an IP address. Here the header only counts when it comes from
 * one of the reverse proxies listed in the security settings.
 */
class ClientIpResolver
{
    /** @var list<string> */
    private readonly array $aTrustedProxies;

    public function __construct(?array $aConf = null)
    {
        $aConf ??= $GLOBALS['_MAX']['CONF'];

        $this->aTrustedProxies = self::parseProxies((string) ($aConf['security']['trustedProxies'] ?? ''));
    }

    /**
     * @return list<string>
     */
    public static function parseProxies(string $proxies): array
    {
        return array_values(array_filter(array_map('trim', explode(',', $proxies)), 'strlen'));
    }

    /**
     * Is it an IP address, or a CIDR range?
     */
    public static function isValidProxy(string $proxy): bool
    {
        $aParts = explode('/', $proxy, 2);
        $packed = @inet_pton($aParts[0]);

        if (false === $packed) {
            return false;
        }

        return !isset($aParts[1]) || (ctype_digit($aParts[1]) && (int) $aParts[1] <= strlen($packed) * 8);
    }

    /**
     * @return string The IP address, or an empty string if there is none
     */
    public function resolve(?array $aServer = null): string
    {
        $aServer ??= $_SERVER;

        $ip = self::parseIp((string) ($aServer['REMOTE_ADDR'] ?? ''));

        if (null === $ip) {
            return '';
        }

        // Each proxy appends the address it was contacted from, so only the
        // rightmost ones, up to the first which isn't a proxy, can be trusted
        $aForwarded = explode(',', (string) ($aServer['HTTP_X_FORWARDED_FOR'] ?? ''));

        while ($aForwarded && IpUtils::checkIp($ip, $this->aTrustedProxies)) {
            $forwarded = self::parseIp(array_pop($aForwarded));

            if (null === $forwarded) {
                break;
            }

            $ip = $forwarded;
        }

        return $ip;
    }

    /**
     * What the attempts are counted by: the IP address or, for IPv6, its /64,
     * as that is what a single client normally gets.
     */
    public function resolveSubject(?array $aServer = null): string
    {
        $ip = $this->resolve($aServer);

        if (!str_contains($ip, ':')) {
            return $ip;
        }

        return inet_ntop(substr(inet_pton($ip), 0, 8) . str_repeat("\0", 8)) . '/64';
    }

    /**
     * Normalises an address, removing the port number, if any
     */
    private static function parseIp(string $ip): ?string
    {
        $ip = trim($ip);

        if (preg_match('/^\[([^\]]+)\](?::\d+)?$/D', $ip, $m) || preg_match('/^(\d+\.\d+\.\d+\.\d+):\d+$/D', $ip, $m)) {
            $ip = $m[1];
        }

        $packed = @inet_pton($ip);

        if (false === $packed) {
            return null;
        }

        // IPv4-mapped addresses (::ffff:a.b.c.d) are dealt with as IPv4
        if (16 === strlen($packed) && str_starts_with($packed, "\0\0\0\0\0\0\0\0\0\0\xff\xff")) {
            $packed = substr($packed, 12);
        }

        return inet_ntop($packed);
    }
}
