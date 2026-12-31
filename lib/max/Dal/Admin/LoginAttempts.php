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

require_once MAX_PATH . '/lib/max/Dal/Common.php';

/**
 * A data access layer for the login attempts and the blocks of the usernames
 * and the IP addresses with too many failed ones. See RV\Auth\LoginRateLimiter
 * for the rules.
 *
 * Attempts have success = null while in progress, then 1 or 0. Dates are UTC.
 * A \RuntimeException is thrown if a query fails.
 */
class MAX_Dal_Admin_LoginAttempts extends MAX_Dal_Common
{
    public $table = 'login_attempts';

    private const SUBJECT_COLUMNS = [
        'user' => 'username_hash',
        'ip' => 'ip',
    ];

    /**
     * The username of a user as stored, null if there is no such user
     */
    public function findUsername(string $username): ?string
    {
        // Has to match what Plugins_Authentication::checkPassword() finds
        $value = $this->fetchOne("SELECT username FROM {$this->quoteTable('users')} WHERE username = {$this->quote(strtolower($username))}");

        return null === $value ? null : (string) $value;
    }

    /**
     * What the attempts of a username are counted by
     *
     * The database might find a user in spite of e.g. different accents: any
     * username that finds one has the key of that user, or it would be a way
     * around the limit. Those which don't find any have the same key if the
     * database considers them equal: otherwise, trying two of them would be
     * enough to know that there is no such user.
     */
    public function getUsernameKey(string $username): string
    {
        try {
            $username = $this->findUsername($username) ?? $username;

            // MySQL might ignore trailing spaces, even with some symbols after them
            $username = trim(preg_replace('/[\p{Z}\p{C}][^\p{L}\p{N}]*$/uD', '', strtolower($username)) ?? $username);

            // Those longer than the column can't be equal to any of a user
            if ($this->oDbh instanceof MDB2_Driver_pgsql || strlen($username) > 255) {
                return $username;
            }

            // MySQL compares strings by their weight, which depends on the
            // collation: the one of the column is applied thanks to the union
            return (string) $this->fetchOne("SELECT HEX(WEIGHT_STRING(username)) FROM (
                SELECT username FROM {$this->quoteTable('users')} WHERE 1 = 0 UNION ALL SELECT {$this->quote($username)}) AS u");
        } catch (RuntimeException) {
            // It has characters that can't be compared with those of the column
            return $username;
        }
    }

    /**
     * Stores an attempt as in progress
     *
     * @return int Its ID
     */
    public function addAttempt(string $usernameHash, string $ip, \DateTimeInterface $now): int
    {
        $sql = "INSERT INTO {$this->quoteTable('login_attempts')} (username_hash, ip, success, attempted)
            VALUES ({$this->quote($usernameHash)}, {$this->quote($ip)}, NULL, {$this->quote($now)})";

        if ($this->oDbh instanceof MDB2_Driver_pgsql) {
            // MDB2 doesn't find the sequence if the table prefix has uppercase letters
            return (int) $this->fetchOne("{$sql} RETURNING login_attempt_id");
        }

        $this->execute($sql);

        return (int) $this->run(fn() => $this->oDbh->lastInsertID());
    }

    public function markFailed(int $attemptId): void
    {
        $this->execute("UPDATE {$this->quoteTable('login_attempts')} SET success = 0 WHERE login_attempt_id = {$attemptId}");
    }

    public function deleteAttempt(int $attemptId): void
    {
        $this->execute("DELETE FROM {$this->quoteTable('login_attempts')} WHERE login_attempt_id = {$attemptId}");
    }

    /**
     * Marks an attempt as successful, replacing the earlier ones of the same
     * user and IP address
     */
    public function markSuccessful(int $attemptId, string $usernameHash, string $ip, \DateTimeInterface $now): void
    {
        $qTbl = $this->quoteTable('login_attempts');

        $this->execute("UPDATE {$qTbl} SET success = 1, attempted = {$this->quote($now)} WHERE login_attempt_id = {$attemptId}");
        $this->execute("DELETE FROM {$qTbl}
            WHERE username_hash = {$this->quote($usernameHash)} AND ip = {$this->quote($ip)} AND success IS NOT NULL AND login_attempt_id < {$attemptId}");
    }

    public function isKnownIp(string $usernameHash, string $ip, \DateTimeInterface $since): bool
    {
        return (bool) $this->fetchOne("SELECT COUNT(*) FROM {$this->quoteTable('login_attempts')}
            WHERE username_hash = {$this->quote($usernameHash)} AND ip = {$this->quote($ip)} AND success = 1 AND attempted > {$this->quote($since)}");
    }

    /**
     * Counts the attempts of a username or IP address that failed or are in progress
     *
     * @param string|null $ip Only count those from this IP address
     * @param \DateTimeInterface $since The start of the period
     * @param string|null $lastBlockEnd The end of the last block, if any: attempts before then don't count
     * @param \DateTimeInterface $inProgressSince Attempts in progress since before then are considered as failed
     *
     * @return array{int, int} The number of failed attempts, and of those in progress
     */
    public function countAttempts(string $type, string $subject, ?string $ip, \DateTimeInterface $since, ?string $lastBlockEnd, \DateTimeInterface $inProgressSince): array
    {
        $column = self::SUBJECT_COLUMNS[$type];
        $where = null === $lastBlockEnd ? '' : " AND attempted >= {$this->quote($lastBlockEnd)}";
        $where .= null === $ip ? '' : " AND ip = {$this->quote($ip)}";

        $aCounts = $this->fetchAll("SELECT COUNT(*) AS total, COUNT(CASE WHEN success IS NULL AND attempted >= {$this->quote($inProgressSince)} THEN 1 END) AS in_progress
            FROM {$this->quoteTable('login_attempts')}
            WHERE {$column} = {$this->quote($subject)} AND (success = 0 OR success IS NULL) AND attempted > {$this->quote($since)}{$where}")[0];

        return [$aCounts['total'] - $aCounts['in_progress'], (int) $aCounts['in_progress']];
    }

    public function isBlocked(string $type, string $subject, \DateTimeInterface $now): bool
    {
        return (bool) $this->fetchOne("SELECT COUNT(*) FROM {$this->quoteTable('login_blocks')}
            WHERE {$this->whereSubject($type, $subject)} AND expires > {$this->quote($now)}");
    }

    /**
     * @return string|null When the active block started, if there is one
     */
    public function getBlockStart(string $type, string $subject, \DateTimeInterface $now): ?string
    {
        return $this->fetchOne("SELECT MIN(created) FROM {$this->quoteTable('login_blocks')}
            WHERE {$this->whereSubject($type, $subject)} AND expires > {$this->quote($now)}");
    }

    public function getLastBlockEnd(string $type, string $subject, \DateTimeInterface $now): ?string
    {
        return $this->fetchOne("SELECT MAX(expires) FROM {$this->quoteTable('login_blocks')}
            WHERE {$this->whereSubject($type, $subject)} AND expires <= {$this->quote($now)}");
    }

    public function addBlock(string $type, string $subject, ?string $username, \DateTimeInterface $now, \DateTimeInterface $expires, int $rejected): void
    {
        $qUsername = null === $username ? 'NULL' : $this->quote($username);

        $this->execute("INSERT INTO {$this->quoteTable('login_blocks')} (block_type, subject, username, created, expires, rejected)
            VALUES ({$this->quote($type)}, {$this->quote($subject)}, {$qUsername}, {$this->quote($now)}, {$this->quote($expires)}, {$rejected})");
    }

    /**
     * Counts an attempt refused because of a block
     */
    public function countRejected(string $type, string $subject, \DateTimeInterface $now): void
    {
        $this->execute("UPDATE {$this->quoteTable('login_blocks')} SET rejected = rejected + 1
            WHERE {$this->whereSubject($type, $subject)} AND expires > {$this->quote($now)}");
    }

    /**
     * The active blocks: first those of users that exist, then the latest ones
     *
     * @return list<array{login_block_id: int, block_type: string, subject: string, username: ?string, created: string, expires: string, rejected: int}>
     */
    public function getActiveBlocks(string $type, \DateTimeInterface $now, int $limit): array
    {
        // Concurrent attempts might have blocked the same subject twice
        return $this->fetchAll("SELECT MAX(login_block_id) AS login_block_id, block_type, subject, MAX(username) AS username,
                MAX(created) AS created, MAX(expires) AS expires, MAX(rejected) AS rejected
            FROM {$this->quoteTable('login_blocks')}
            WHERE block_type = {$this->quote($type)} AND expires > {$this->quote($now)}
            GROUP BY block_type, subject
            ORDER BY CASE WHEN MAX(username) IS NULL THEN 1 ELSE 0 END, MAX(created) DESC, subject
            LIMIT {$limit}");
    }

    public function countActiveBlocks(string $type, \DateTimeInterface $now): int
    {
        return (int) $this->fetchOne("SELECT COUNT(DISTINCT subject) FROM {$this->quoteTable('login_blocks')}
            WHERE block_type = {$this->quote($type)} AND expires > {$this->quote($now)}");
    }

    /**
     * Ends an active block, and any other of the same username or IP address
     *
     * @return bool False if there is no such block
     */
    public function releaseBlock(int $blockId, \DateTimeInterface $now): bool
    {
        $qTbl = $this->quoteTable('login_blocks');
        $aBlocks = $this->fetchAll("SELECT block_type, subject FROM {$qTbl} WHERE login_block_id = {$blockId} AND expires > {$this->quote($now)}");

        if ([] === $aBlocks) {
            return false;
        }

        $this->execute("UPDATE {$qTbl} SET expires = {$this->quote($now)}
            WHERE {$this->whereSubject($aBlocks[0]['block_type'], $aBlocks[0]['subject'])} AND expires > {$this->quote($now)}");

        return true;
    }

    /**
     * @param \DateTimeInterface $failuresBefore When failed attempts and ended blocks stop being useful
     * @param \DateTimeInterface $successesBefore When successful attempts stop being useful
     */
    public function prune(\DateTimeInterface $failuresBefore, \DateTimeInterface $successesBefore): void
    {
        $qTbl = $this->quoteTable('login_attempts');

        $this->execute("DELETE FROM {$qTbl} WHERE (success = 0 OR success IS NULL) AND attempted < {$this->quote($failuresBefore)}");
        $this->execute("DELETE FROM {$qTbl} WHERE success = 1 AND attempted < {$this->quote($successesBefore)}");
        $this->execute("DELETE FROM {$this->quoteTable('login_blocks')} WHERE expires < {$this->quote($failuresBefore)}");
    }

    private function whereSubject(string $type, string $subject): string
    {
        return "block_type = {$this->quote($type)} AND subject = {$this->quote($subject)}";
    }

    private function getTableName(string $table): string
    {
        return $this->getTablePrefix() . ($GLOBALS['_MAX']['CONF']['table'][$table] ?? $table);
    }

    private function quoteTable(string $table): string
    {
        return $this->oDbh->quoteIdentifier($this->getTableName($table), true);
    }

    private function quote(string|\DateTimeInterface $value): string
    {
        return $this->oDbh->quote($value instanceof \DateTimeInterface ? $value->format('Y-m-d H:i:s') : $value, 'text');
    }

    private function execute(string $sql): void
    {
        $this->run(fn() => $this->oDbh->exec($sql));
    }

    private function fetchOne(string $sql): mixed
    {
        return $this->run(fn() => $this->oDbh->queryOne($sql));
    }

    private function fetchAll(string $sql): array
    {
        return $this->run(fn() => $this->oDbh->queryAll($sql));
    }

    private function run(callable $query): mixed
    {
        RV::disableErrorHandling();
        $result = $query();
        RV::enableErrorHandling();

        if (PEAR::isError($result)) {
            throw new RuntimeException($result->getMessage() . ' ' . $result->getUserInfo());
        }

        return $result;
    }
}
