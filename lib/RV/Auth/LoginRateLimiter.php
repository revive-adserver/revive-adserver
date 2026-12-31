<?php

namespace RV\Auth;

require_once MAX_PATH . '/lib/max/Dal/Admin/LoginAttempts.php';

/**
 * Temporarily blocks the usernames and the IP addresses with too many failed
 * logins: the former stops guessing the password of a user from many IP
 * addresses, the latter guessing those of many users from the same one.
 *
 * Anyone could keep a user out by failing to log in as them, so a blocked user
 * can still log in from the IP addresses they recently logged in from. What
 * fails there is counted on its own, with the same limit.
 *
 * If the database can't be used, e.g. because it hasn't been upgraded yet,
 * logins are allowed.
 */
class LoginRateLimiter
{
    public const TYPE_USER = 'user';
    public const TYPE_IP = 'ip';

    /**
     * Default values and limits of the settings: periods can be up to ten
     * years, to keep the dates within what the databases support
     */
    public const SETTINGS = [
        'loginUserMaxFailures' => ['default' => 10, 'min' => 0, 'max' => 1_000_000],
        'loginUserWindow' => ['default' => 15, 'min' => 1, 'max' => 5_256_000],
        'loginUserBlockTime' => ['default' => 15, 'min' => 1, 'max' => 5_256_000],
        'loginIpMaxFailures' => ['default' => 20, 'min' => 0, 'max' => 1_000_000],
        'loginIpWindow' => ['default' => 15, 'min' => 1, 'max' => 5_256_000],
        'loginIpBlockTime' => ['default' => 15, 'min' => 1, 'max' => 5_256_000],
        'loginKnownIpDays' => ['default' => 30, 'min' => 0, 'max' => 3650],
    ];

    /** @var array<string, int> */
    private readonly array $aSettings;

    private readonly string $secret;

    private readonly \MAX_Dal_Admin_LoginAttempts $dal;

    /**
     * @param int $maxTries How many times to try, about 4 times a second, while too many attempts are in progress
     */
    public function __construct(?array $aConf = null, ?\MAX_Dal_Admin_LoginAttempts $dal = null, private readonly int $maxTries = 20)
    {
        $aConf ??= $GLOBALS['_MAX']['CONF'];

        $aSettings = [];
        foreach (self::SETTINGS as $name => $aSetting) {
            $value = $aConf['security'][$name] ?? '';
            $aSettings[$name] = self::isValidSetting($name, $value) ? (int) $value : $aSetting['default'];
        }

        $this->aSettings = $aSettings;
        $this->secret = (string) ($aConf['delivery']['secret'] ?? '');
        $this->dal = $dal ?? new \MAX_Dal_Admin_LoginAttempts();
    }

    public static function isValidSetting(string $name, mixed $value): bool
    {
        return false !== filter_var($value, FILTER_VALIDATE_INT, ['options' => [
            'min_range' => self::SETTINGS[$name]['min'],
            'max_range' => self::SETTINGS[$name]['max'],
        ]]);
    }

    /**
     * Is there any limit, by username or by IP address?
     */
    public function hasLimits(): bool
    {
        return $this->isEnabled(self::TYPE_USER) || $this->isEnabled(self::TYPE_IP);
    }

    /**
     * To call before making someone wait: is there already a block because of
     * which begin() would refuse the attempt?
     *
     * @param string $ip The IP address, see ClientIpResolver::resolveSubject()
     */
    public function isBlocked(string $username, string $ip, ?\DateTimeImmutable $now = null): bool
    {
        $now ??= self::now();

        try {
            $usernameHash = $this->getUsernameHash($username);
            $aSubjects = $this->getSubjects($usernameHash, $ip);
            $aBlocked = $this->getBlocked($aSubjects, $now);

            if (!$this->isRefused($aBlocked, $this->isKnownIp($usernameHash, $ip, $now))) {
                return false;
            }

            $this->countRejected($aBlocked, $aSubjects, $now);

            return true;
        } catch (\RuntimeException $e) {
            return $this->allowOnError($e)->refused;
        }
    }

    /**
     * To call right before checking the password, which must not be done if the
     * attempt is refused. Otherwise, succeed() or fail() have to be called
     * right after.
     *
     * Attempts in progress might fail, so they can't be more than the failures
     * left before a block. They might be fine too, e.g. if an application logs
     * in many times at once, so they don't cause one: the attempt has to wait.
     *
     * @param string $ip The IP address, see ClientIpResolver::resolveSubject()
     */
    public function begin(string $username, string $ip, ?\DateTimeImmutable $now = null): LoginAttempt
    {
        for ($try = 1; $try <= $this->maxTries; $try++) {
            if ($try > 1) {
                usleep(mt_rand(100_000, 400_000));
            }

            try {
                $attempt = $this->tryToBegin($username, $ip, $now ?? self::now());
            } catch (\RuntimeException $e) {
                return $this->allowOnError($e);
            }

            if ($attempt instanceof LoginAttempt) {
                return $attempt;
            }
        }

        return new LoginAttempt(true);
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
     * To call when the username or the password were wrong
     */
    public function fail(LoginAttempt $attempt): void
    {
        if (null === $attempt->id) {
            return;
        }

        try {
            $this->dal->markFailed($attempt->id);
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

        return array_map(array_values(...), $aBlocks);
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
            $this->dal->prune($now->modify("-{$window} minutes"), $this->getKnownIpsSince($now));
        } catch (\RuntimeException $e) {
            $this->allowOnError($e);
        }
    }

    /**
     * @return LoginAttempt|null Null if too many attempts are in progress
     */
    private function tryToBegin(string $username, string $ip, \DateTimeImmutable $now): ?LoginAttempt
    {
        $usernameHash = $this->getUsernameHash($username);
        $aSubjects = $this->getSubjects($usernameHash, $ip);

        if ([] === $aSubjects) {
            return new LoginAttempt(false);
        }

        $isKnownIp = $this->isKnownIp($usernameHash, $ip, $now);
        $aBlocked = $this->getBlocked($aSubjects, $now);

        if ($this->isRefused($aBlocked, $isKnownIp)) {
            $this->countRejected($aBlocked, $aSubjects, $now);

            return new LoginAttempt(true);
        }

        // Stored before counting: this way concurrent attempts see each other
        // and can't get past the limit together
        $attemptId = $this->dal->addAttempt($usernameHash, $ip, $now);

        $aNewlyBlocked = [];
        $aTooMany = [];
        foreach (array_diff_key($aSubjects, array_filter($aBlocked)) as $type => $subject) {
            [$failed, $inProgress] = $this->countAttempts($type, $subject, $now);
            $aNewlyBlocked[$type] = $failed >= $this->getSetting($type, 'MaxFailures');
            $aTooMany[$type] = $failed + $inProgress > $this->getSetting($type, 'MaxFailures');
        }

        if ($isKnownIp && isset($aSubjects[self::TYPE_USER])) {
            [$failed, $inProgress] = $this->countAttempts(self::TYPE_USER, $usernameHash, $now, $ip);
            $isKnownIp = $failed < $this->getSetting(self::TYPE_USER, 'MaxFailures');
            $aTooMany[self::TYPE_USER] = $failed + $inProgress > $this->getSetting(self::TYPE_USER, 'MaxFailures');
        }

        $isRefused = $this->isRefused(array_filter($aNewlyBlocked) + $aBlocked, $isKnownIp);

        if ($isRefused) {
            $this->countRejected($aBlocked, $aSubjects, $now);
        }

        foreach (array_keys(array_filter($aNewlyBlocked)) as $type) {
            $this->dal->addBlock(
                $type,
                $aSubjects[$type],
                self::TYPE_USER === $type ? $this->dal->findUsername($username) : null,
                $now,
                $now->modify("+{$this->getSetting($type, 'BlockTime')} minutes"),
                $isRefused ? 1 : 0,
            );
        }

        if (!$isRefused && !in_array(true, $aTooMany, true)) {
            return new LoginAttempt(false, $attemptId, $usernameHash, $ip);
        }

        $this->dal->deleteAttempt($attemptId);

        return $isRefused ? new LoginAttempt(true) : null;
    }

    /**
     * The rule deciding which attempts are refused
     *
     * @param array<string, bool> $aBlocked Whether each type is blocked
     * @param bool $isKnownIp Whether the user recently logged in from the IP address, and hasn't failed too many times there
     */
    private function isRefused(array $aBlocked, bool $isKnownIp): bool
    {
        if ($aBlocked[self::TYPE_IP] ?? false) {
            return true;
        }

        return ($aBlocked[self::TYPE_USER] ?? false) && !$isKnownIp;
    }

    /**
     * What identifies a username in the database. People might type something
     * else there, even their password, so it must not be possible to get it
     * back by hashing the likely ones.
     */
    private function getUsernameHash(string $username): string
    {
        return hash_hmac('sha256', $this->dal->getUsernameKey($username), $this->secret);
    }

    /**
     * What the attempt is limited by
     *
     * @return array<string, string>
     */
    private function getSubjects(string $usernameHash, string $ip): array
    {
        $aSubjects = [];

        if ($this->isEnabled(self::TYPE_IP) && '' !== $ip) {
            $aSubjects[self::TYPE_IP] = $ip;
        }
        if ($this->isEnabled(self::TYPE_USER)) {
            $aSubjects[self::TYPE_USER] = $usernameHash;
        }

        return $aSubjects;
    }

    /**
     * @param array<string, string> $aSubjects
     *
     * @return array<string, bool>
     */
    private function getBlocked(array $aSubjects, \DateTimeImmutable $now): array
    {
        $aBlocked = [];
        foreach ($aSubjects as $type => $subject) {
            $aBlocked[$type] = $this->dal->isBlocked($type, $subject, $now);
        }

        return $aBlocked;
    }

    /**
     * @param array<string, bool> $aBlocked
     * @param array<string, string> $aSubjects
     */
    private function countRejected(array $aBlocked, array $aSubjects, \DateTimeImmutable $now): void
    {
        foreach (array_keys(array_filter($aBlocked)) as $type) {
            $this->dal->countRejected($type, $aSubjects[$type], $now);
        }
    }

    private function isKnownIp(string $usernameHash, string $ip, \DateTimeImmutable $now): bool
    {
        return '' !== $ip
            && $this->aSettings['loginKnownIpDays'] > 0
            && $this->dal->isKnownIp($usernameHash, $ip, $this->getKnownIpsSince($now));
    }

    private function getKnownIpsSince(\DateTimeImmutable $now): \DateTimeImmutable
    {
        return $now->modify("-{$this->aSettings['loginKnownIpDays']} days");
    }

    /**
     * @param string|null $ip Only count the attempts from this IP address
     *
     * @return array{int, int} How many failed, and how many are in progress
     */
    private function countAttempts(string $type, string $subject, \DateTimeImmutable $now, ?string $ip = null): array
    {
        return $this->dal->countAttempts(
            $type,
            $subject,
            $ip,
            $now->modify("-{$this->getSetting($type, 'Window')} minutes"),
            // Failures before the end of the last block are already paid for
            $this->dal->getLastBlockEnd($type, $subject, $now),
            // It only takes a moment: something went wrong with older ones
            $now->modify('-1 minute'),
        );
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
