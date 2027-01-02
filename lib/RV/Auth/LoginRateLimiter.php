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
     * How many blocks to list for each type, an attack can cause lots of them
     */
    private const MAX_LISTED = 1000;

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
        // The filter would allow whitespace
        if (!is_int($value) && (!is_string($value) || !ctype_digit($value))) {
            return false;
        }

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
     * The blocks in force, by type: only the first ones if there are too many
     *
     * @return array{user: list<array>, ip: list<array>}
     *
     * @throws \RuntimeException If the database can't be used
     */
    public function getActiveBlocks(?\DateTimeImmutable $now = null): array
    {
        return array_map(
            fn(string $type) => $this->isEnabled($type) ? $this->dal->getActiveBlocks($type, $now ?? self::now(), self::MAX_LISTED) : [],
            [self::TYPE_USER => self::TYPE_USER, self::TYPE_IP => self::TYPE_IP],
        );
    }

    /**
     * How many blocks are in force, by type
     *
     * @return array{user: int, ip: int}
     *
     * @throws \RuntimeException If the database can't be used
     */
    public function countActiveBlocks(?\DateTimeImmutable $now = null): array
    {
        return array_map(
            fn(string $type) => $this->isEnabled($type) ? $this->dal->countActiveBlocks($type, $now ?? self::now()) : 0,
            [self::TYPE_USER => self::TYPE_USER, self::TYPE_IP => self::TYPE_IP],
        );
    }

    /**
     * Ends a block. Its end is also what the attempts are counted from, so the
     * count starts again from zero.
     *
     * @throws \RuntimeException If the database can't be used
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

        // See countKnownIpAttempts() for the block time
        $period = max($this->aSettings['loginUserWindow'] + $this->aSettings['loginUserBlockTime'], $this->aSettings['loginIpWindow']);

        try {
            $this->dal->prune($now->modify("-{$period} minutes"), $this->getKnownIpsSince($now));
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
            [$failed, $inProgress] = $this->countKnownIpAttempts($usernameHash, $ip, $now);
            $isKnownIp = $failed < $this->getSetting(self::TYPE_USER, 'MaxFailures');
            $aTooMany[self::TYPE_USER] = $failed + $inProgress > $this->getSetting(self::TYPE_USER, 'MaxFailures');
        }

        $isRefused = $this->isRefused(array_filter($aNewlyBlocked) + $aBlocked, $isKnownIp);

        if ($isRefused) {
            $this->countRejected($aBlocked, $aSubjects, $now);
        }

        foreach (array_keys(array_filter($aNewlyBlocked)) as $type) {
            $this->tryToStore(fn() => $this->dal->addBlock(
                $type,
                $aSubjects[$type],
                self::TYPE_USER === $type ? $this->dal->findUsername($username) : null,
                $now,
                $now->modify("+{$this->getSetting($type, 'BlockTime')} minutes"),
                $isRefused ? 1 : 0,
            ));
        }

        if (!$isRefused && !in_array(true, $aTooMany, true)) {
            return new LoginAttempt(false, $attemptId, $usernameHash, $ip);
        }

        $this->tryToStore(fn() => $this->dal->deleteAttempt($attemptId));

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

        if ($this->isEnabled(self::TYPE_IP) && ClientIpResolver::isVerified($ip)) {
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
            $this->tryToStore(fn() => $this->dal->countRejected($type, $aSubjects[$type], $now));
        }
    }

    /**
     * For what isn't needed to know if an attempt is refused: an error there
     * must not change that
     */
    private function tryToStore(callable $store): void
    {
        try {
            $store();
        } catch (\RuntimeException $e) {
            self::logError($e);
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
     * Counts the attempts of a user from an IP address they logged in from
     *
     * While the user is blocked, the failures that mattered when the block
     * started still do: if it's longer than the window, they would otherwise
     * be forgotten, and the address could go on guessing. The same goes for
     * concurrent attempts that blocked the user twice, when one block ends.
     *
     * @return array{int, int} See countAttempts()
     */
    private function countKnownIpAttempts(string $usernameHash, string $ip, \DateTimeImmutable $now): array
    {
        $blockStart = $this->dal->getBlockStart(self::TYPE_USER, $usernameHash, $now);

        return $this->countAttempts(
            self::TYPE_USER,
            $usernameHash,
            $now,
            $ip,
            null === $blockStart ? null : new \DateTimeImmutable($blockStart, new \DateTimeZone('UTC')),
        );
    }

    /**
     * @param string|null $ip Only count the attempts from this IP address
     * @param \DateTimeImmutable|null $windowEnd If it isn't now, attempts after then count too, whether or not a block ended since
     *
     * @return array{int, int} How many failed, and how many are in progress
     */
    private function countAttempts(string $type, string $subject, \DateTimeImmutable $now, ?string $ip = null, ?\DateTimeImmutable $windowEnd = null): array
    {
        return $this->dal->countAttempts(
            $type,
            $subject,
            $ip,
            ($windowEnd ?? $now)->modify("-{$this->getSetting($type, 'Window')} minutes"),
            // Failures before the end of the last block are already paid for
            $this->dal->getLastBlockEnd($type, $subject, $windowEnd ?? $now),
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
        self::logError($e);

        return new LoginAttempt(false);
    }

    public static function logError(\RuntimeException $e): void
    {
        \OA::debug('Login rate limiting is not working: ' . $e->getMessage(), PEAR_LOG_ERR);
    }

    private static function now(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
    }
}
