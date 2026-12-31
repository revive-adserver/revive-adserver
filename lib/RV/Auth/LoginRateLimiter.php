<?php

namespace RV\Auth;

require_once MAX_PATH . '/lib/max/Dal/Admin/LoginAttempts.php';

/**
 * Temporarily blocks the usernames and the IP addresses with too many failed
 * logins: the former stops guessing the password of a user from many IP
 * addresses, the latter guessing those of many users from the same one.
 *
 * Anyone could keep a user out by failing to log in as them, so a blocked user
 * can still log in from the IP addresses they recently logged in from.
 *
 * If the database can't be used, e.g. because it hasn't been upgraded yet,
 * logins are allowed.
 */
class LoginRateLimiter
{
    public const TYPE_USER = 'user';
    public const TYPE_IP = 'ip';

    /** Default values and minimums of the settings */
    public const SETTINGS = [
        'loginUserMaxFailures' => ['default' => 10, 'min' => 0],
        'loginUserWindow' => ['default' => 15, 'min' => 1],
        'loginUserBlockTime' => ['default' => 15, 'min' => 1],
        'loginIpMaxFailures' => ['default' => 20, 'min' => 0],
        'loginIpWindow' => ['default' => 15, 'min' => 1],
        'loginIpBlockTime' => ['default' => 15, 'min' => 1],
        'loginKnownIpDays' => ['default' => 30, 'min' => 0],
    ];

    /** Ten years in minutes, to keep the dates within what databases support */
    private const MAX_VALUE = 5_256_000;

    /** @var array<string, int> */
    private readonly array $aSettings;

    private readonly \MAX_Dal_Admin_LoginAttempts $dal;

    public function __construct(?array $aConf = null, ?\MAX_Dal_Admin_LoginAttempts $dal = null)
    {
        $aConf ??= $GLOBALS['_MAX']['CONF'];

        $aSettings = [];
        foreach (self::SETTINGS as $name => $aSetting) {
            $value = $aConf['security'][$name] ?? '';
            $aSettings[$name] = self::isValidSetting($name, $value) ? (int) $value : $aSetting['default'];
        }

        $this->aSettings = $aSettings;
        $this->dal = $dal ?? new \MAX_Dal_Admin_LoginAttempts();
    }

    public static function isValidSetting(string $name, mixed $value): bool
    {
        return false !== filter_var($value, FILTER_VALIDATE_INT, ['options' => [
            'min_range' => self::SETTINGS[$name]['min'],
            'max_range' => self::MAX_VALUE,
        ]]);
    }

    /**
     * To call before checking the password, which must not be done if the
     * attempt is refused.
     *
     * @param string $ip The IP address, see ClientIpResolver::resolveSubject()
     */
    public function begin(string $username, string $ip, ?\DateTimeImmutable $now = null): LoginAttempt
    {
        $now ??= self::now();

        try {
            return $this->doBegin($username, $ip, $now);
        } catch (\RuntimeException $e) {
            return $this->allowOnError($e);
        }
    }

    /**
     * To call when the password was right: the user is known to use the IP
     * address, and their earlier mistakes from there are forgotten. Those with
     * other usernames are not, or having an account would be enough to go on
     * guessing the passwords of the others.
     */
    public function succeed(LoginAttempt $attempt, ?\DateTimeImmutable $now = null): void
    {
        if (null === $attempt->id) {
            return;
        }

        try {
            $this->dal->markSuccessful($attempt->id, $attempt->usernameHash, $attempt->ip, $now ?? self::now());
        } catch (\RuntimeException $e) {
            $this->allowOnError($e);
        }
    }

    /**
     * The blocks in force, by type
     *
     * @return array{user: list<array>, ip: list<array>}
     */
    public function getActiveBlocks(?\DateTimeImmutable $now = null): array
    {
        $aBlocks = [self::TYPE_USER => [], self::TYPE_IP => []];

        foreach ($this->dal->getActiveBlocks($now ?? self::now()) as $aBlock) {
            if ($this->isEnabled($aBlock['block_type'])) {
                // Concurrent attempts might have blocked the same subject twice
                $aBlocks[$aBlock['block_type']][$aBlock['subject']] ??= $aBlock;
            }
        }

        return array_map('array_values', $aBlocks);
    }

    /**
     * Ends a block. Its end is also what the attempts are counted from, so the
     * count starts again from zero.
     */
    public function release(int $blockId, ?\DateTimeImmutable $now = null): bool
    {
        return $this->dal->releaseBlock($blockId, $now ?? self::now());
    }

    /**
     * Removes what no longer matters
     */
    public function prune(?\DateTimeImmutable $now = null): void
    {
        $now ??= self::now();

        $window = max($this->aSettings['loginUserWindow'], $this->aSettings['loginIpWindow']);

        try {
            $this->dal->prune(
                $now->modify("-{$window} minutes"),
                $now->modify("-{$this->aSettings['loginKnownIpDays']} days"),
            );
        } catch (\RuntimeException $e) {
            $this->allowOnError($e);
        }
    }

    private function doBegin(string $username, string $ip, \DateTimeImmutable $now): LoginAttempt
    {
        $aSubjects = [];

        if ($this->isEnabled(self::TYPE_IP) && '' !== $ip) {
            $aSubjects[self::TYPE_IP] = $ip;
        }

        // The database might consider different usernames as equal, e.g. with
        // or without accents: they need to be counted as the one of the user
        $existingUsername = $this->dal->findUsername($username);
        $usernameHash = hash('sha256', $existingUsername ?? mb_strtolower(trim($username), 'UTF-8'));

        if ($this->isEnabled(self::TYPE_USER)) {
            $aSubjects[self::TYPE_USER] = $usernameHash;
        }

        if ([] === $aSubjects) {
            return new LoginAttempt(false);
        }

        $isKnownIp = '' !== $ip
            && $this->aSettings['loginKnownIpDays'] > 0
            && $this->dal->isKnownIp($usernameHash, $ip, $now->modify("-{$this->aSettings['loginKnownIpDays']} days"));

        $aBlocked = [];
        foreach ($aSubjects as $type => $subject) {
            $aBlocked[$type] = $this->dal->isBlocked($type, $subject, $now);
        }

        if ($this->isRefused($aBlocked, $isKnownIp)) {
            foreach (array_keys(array_filter($aBlocked)) as $type) {
                $this->dal->countRejected($type, $aSubjects[$type], $now);
            }

            return new LoginAttempt(true);
        }

        // Stored as failed before counting, and before checking the password:
        // this way concurrent attempts see each other and can't get past the
        // limit together
        $attemptId = $this->dal->addAttempt($usernameHash, $ip, $now);

        $aExceeded = [];
        foreach ($aSubjects as $type => $subject) {
            if (!$aBlocked[$type] && $this->isLimitExceeded($type, $subject, $now)) {
                $aBlocked[$type] = $aExceeded[$type] = true;
            }
        }

        $isRefused = $this->isRefused($aBlocked, $isKnownIp);

        foreach (array_keys($aExceeded) as $type) {
            $this->dal->addBlock(
                $type,
                $aSubjects[$type],
                self::TYPE_USER === $type ? $existingUsername : null,
                $now,
                $now->modify("+{$this->getSetting($type, 'BlockTime')} minutes"),
                $isRefused ? 1 : 0,
            );
        }

        if ($isRefused) {
            $this->dal->deleteAttempt($attemptId);

            return new LoginAttempt(true);
        }

        return new LoginAttempt(false, $attemptId, $usernameHash, $ip);
    }

    /**
     * The rule deciding which attempts are refused
     *
     * @param array<string, bool> $aBlocked Whether each type is blocked
     * @param bool $isKnownIp Whether the user recently logged in from the IP address
     */
    private function isRefused(array $aBlocked, bool $isKnownIp): bool
    {
        if ($aBlocked[self::TYPE_IP] ?? false) {
            return true;
        }

        return ($aBlocked[self::TYPE_USER] ?? false) && !$isKnownIp;
    }

    private function isLimitExceeded(string $type, string $subject, \DateTimeImmutable $now): bool
    {
        $since = $now->modify("-{$this->getSetting($type, 'Window')} minutes");

        // Failures before the end of the last block are already paid for
        $failures = $this->dal->countFailures($type, $subject, $since, $this->dal->getLastBlockEnd($type, $subject, $now));

        return $failures > $this->getSetting($type, 'MaxFailures');
    }

    private function isEnabled(string $type): bool
    {
        return $this->getSetting($type, 'MaxFailures') > 0;
    }

    private function getSetting(string $type, string $name): int
    {
        return $this->aSettings['login' . ucfirst($type) . $name];
    }

    private function allowOnError(\RuntimeException $e): LoginAttempt
    {
        \OA::debug('Login rate limiting is not working: ' . $e->getMessage(), PEAR_LOG_ERR);

        return new LoginAttempt(false);
    }

    private static function now(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
    }
}
