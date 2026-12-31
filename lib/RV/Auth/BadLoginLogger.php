<?php

namespace RV\Auth;

require_once MAX_PATH . '/lib/max/Delivery/remotehost.php';

/**
 *  The intention of this class is to let fail2ban or other similar solution know that a bad login occurred.
 *  Then, after repeated attempts, fail2ban can take measures such as blocking the ip.
 *  This prevents brute forcing.
 *
 *  Log file path is not set by default, but can be set in the security settings.
 */
class BadLoginLogger
{
    private readonly string $logPath;

    private readonly ClientIpResolver $ipResolver;

    public function __construct(?array $aConf = null)
    {
        $aConf ??= $GLOBALS['_MAX']['CONF'];

        $this->logPath = $aConf['security']['badLoginLogPath'] ?? '';
        $this->ipResolver = new ClientIpResolver($aConf);
    }

    public function log(): void
    {
        if ('' === $this->logPath) {
            return;
        }

        $ip = $this->getIp();

        if ('' === $ip) {
            return;
        }

        @file_put_contents($this->logPath, gmdate('U') . ": " . $ip . "\n", FILE_APPEND);
    }

    private function getIp(): string
    {
        // Anyone can send the headers, to have someone else blocked
        if (!$this->ipResolver->mightBeUnknownProxy()) {
            return $this->ipResolver->resolve();
        }

        // Having the reverse proxy blocked would be worse though, so they are
        // still used if there might be one which hasn't been set yet. Don't
        // leave the address there for the code that needs one it can trust.
        $aServer = $_SERVER;
        MAX_remotehostSetRealIpAddress();
        $ip = $_SERVER['REMOTE_ADDR'];
        $_SERVER = $aServer;

        return $ip;
    }
}
