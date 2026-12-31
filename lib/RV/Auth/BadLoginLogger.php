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

    public function __construct(?array $aConf = null)
    {
        $aConf ??= $GLOBALS['_MAX']['CONF'];

        $this->logPath = $aConf['security']['badLoginLogPath'] ?? '';
    }

    public function log(): void
    {
        if ('' === $this->logPath) {
            return;
        }

        // The address set here comes from headers that anyone can send, don't
        // leave it to the code that needs one it can trust (ClientIpResolver)
        $aServer = $_SERVER;
        MAX_remotehostSetRealIpAddress();
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $_SERVER = $aServer;

        if (empty($ip)) {
            return;
        }

        @file_put_contents($this->logPath, gmdate('U') . ": " . $ip . "\n", FILE_APPEND);
    }
}
