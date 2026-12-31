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
 *
 * Until they are listed there, everyone using the same reverse proxy seems to
 * have its IP address. If that is a private one, they aren't limited by it: a
 * few failed logins of anyone would keep all the others out. The one in the
 * header can still tell where a user usually logs in from.
 */
class ClientIpResolver
{
    /**
     * What the IP addresses that might be forged start with
     */
    private const UNVERIFIED = '?';

    /** @var list<string> */
    private readonly array $aTrustedProxies;

    public function __construct(?array $aConf = null)
    {
        $aConf ??= $GLOBALS['_MAX']['CONF'];

        $aProxies = self::parseProxies((string) ($aConf['security']['trustedProxies'] ?? ''));

        $this->aTrustedProxies = array_values(array_filter(array_map(self::normaliseProxy(...), $aProxies)));
    }

    /**
     * @return list<string>
     */
    public static function parseProxies(string $proxies): array
    {
        return array_values(array_filter(array_map(trim(...), explode(',', $proxies)), strlen(...)));
    }

    /**
     * Is it an IP address, or a CIDR range?
     */
    public static function isValidProxy(string $proxy): bool
    {
        return null !== self::normaliseProxy($proxy);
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
     * Is there no client at all, e.g. when upgrading from the command line?
     */
    public function isCommandLine(?array $aServer = null): bool
    {
        return 'cli' === PHP_SAPI && !isset(($aServer ?? $_SERVER)['REMOTE_ADDR']);
    }

    /**
     * Could the client be a reverse proxy, although none is set?
     */
    public function mightBeUnknownProxy(?array $aServer = null): bool
    {
        $ip = self::parseIp((string) (($aServer ?? $_SERVER)['REMOTE_ADDR'] ?? ''));

        return [] === $this->aTrustedProxies && null !== $ip && IpUtils::isPrivateIp($ip);
    }

    /**
     * The IP address the request comes from, if it says that it's forwarding
     * the one of someone else but isn't a trusted proxy
     */
    public function getUntrustedProxy(?array $aServer = null): ?string
    {
        $aServer ??= $_SERVER;

        $ip = self::parseIp((string) ($aServer['REMOTE_ADDR'] ?? ''));

        if (null === $ip || empty($aServer['HTTP_X_FORWARDED_FOR']) || IpUtils::checkIp($ip, $this->aTrustedProxies)) {
            return null;
        }

        return $ip;
    }

    /**
     * What the attempts are counted by: the IP address or, for IPv6, its /64,
     * as that is what a single client normally gets.
     *
     * @return string An empty string if unknown, see also isVerified()
     */
    public function resolveSubject(?array $aServer = null): string
    {
        $aServer ??= $_SERVER;

        if (null === $this->getUntrustedProxy($aServer) || !$this->mightBeUnknownProxy($aServer)) {
            return self::getSubject($this->resolve($aServer));
        }

        // The one that the proxy was contacted from, if it's really a proxy.
        // The private ones might be of other proxies, in front of it.
        $aForwarded = array_filter(array_map(self::parseIp(...), explode(',', (string) $aServer['HTTP_X_FORWARDED_FOR'])));
        $aPublic = array_filter($aForwarded, static fn(string $ip) => !IpUtils::isPrivateIp($ip));
        $ip = end($aPublic) ?: end($aForwarded);

        return false === $ip ? '' : self::UNVERIFIED . self::getSubject($ip);
    }

    /**
     * Can the attempts be limited by this IP address? Anyone could be sending
     * those which aren't verified, to avoid it or to have someone else blocked.
     *
     * @param string $subject See resolveSubject()
     */
    public static function isVerified(string $subject): bool
    {
        return '' !== $subject && !str_starts_with($subject, self::UNVERIFIED);
    }

    private static function getSubject(string $ip): string
    {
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

        return inet_ntop(self::isIpv4Mapped($packed) ? substr($packed, 12) : $packed);
    }

    /**
     * IPv4-mapped addresses (::ffff:a.b.c.d) are dealt with as IPv4
     */
    private static function isIpv4Mapped(string $packed): bool
    {
        return 16 === strlen($packed) && str_starts_with($packed, "\0\0\0\0\0\0\0\0\0\0\xff\xff");
    }

    /**
     * Normalises an IP address or a CIDR range the same way as the addresses
     * it is compared with
     *
     * @return string|null Null if not valid
     */
    private static function normaliseProxy(string $proxy): ?string
    {
        $aParts = explode('/', $proxy, 2);
        $packed = @inet_pton($aParts[0]);

        if (false === $packed) {
            return null;
        }

        $bits = strlen($packed) * 8;

        if (isset($aParts[1])) {
            if (!ctype_digit($aParts[1]) || (int) $aParts[1] > $bits) {
                return null;
            }
            $bits = (int) $aParts[1];
        }

        if (self::isIpv4Mapped($packed)) {
            $packed = substr($packed, 12);
            $bits -= 96;

            // A range going beyond the IPv4-mapped addresses
            if ($bits < 0) {
                return null;
            }
        }

        return inet_ntop($packed) . "/{$bits}";
    }
}
