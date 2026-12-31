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
 * Dates are UTC. A \RuntimeException is thrown if a query fails.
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
     * Stores an attempt as failed
     *
     * @return int Its ID
     */
    public function addAttempt(string $usernameHash, string $ip, \DateTimeInterface $now): int
    {
        $this->execute("INSERT INTO {$this->quoteTable('login_attempts')} (username_hash, ip, success, attempted)
            VALUES ({$this->quote($usernameHash)}, {$this->quote($ip)}, 0, {$this->quote($now)})");

        return (int) $this->run(fn() => $this->oDbh->lastInsertID($this->getTableName('login_attempts'), 'login_attempt_id'));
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
            WHERE username_hash = {$this->quote($usernameHash)} AND ip = {$this->quote($ip)} AND login_attempt_id < {$attemptId}");
    }

    public function isKnownIp(string $usernameHash, string $ip, \DateTimeInterface $since): bool
    {
        return (bool) $this->fetchOne("SELECT COUNT(*) FROM {$this->quoteTable('login_attempts')}
            WHERE username_hash = {$this->quote($usernameHash)} AND ip = {$this->quote($ip)} AND success = 1 AND attempted > {$this->quote($since)}");
    }

    /**
     * Counts the failed attempts of a username or IP address
     *
     * @param \DateTimeInterface $since The start of the period
     * @param string|null $lastBlockEnd The end of the last block, if any: attempts up to then don't count
     */
    public function countFailures(string $type, string $subject, \DateTimeInterface $since, ?string $lastBlockEnd): int
    {
        $column = self::SUBJECT_COLUMNS[$type];
        $where = null === $lastBlockEnd ? '' : " AND attempted > {$this->quote($lastBlockEnd)}";

        return (int) $this->fetchOne("SELECT COUNT(*) FROM {$this->quoteTable('login_attempts')}
            WHERE {$column} = {$this->quote($subject)} AND success = 0 AND attempted > {$this->quote($since)}{$where}");
    }

    public function isBlocked(string $type, string $subject, \DateTimeInterface $now): bool
    {
        return (bool) $this->fetchOne("SELECT COUNT(*) FROM {$this->quoteTable('login_blocks')}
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
     * @return list<array{login_block_id: int, block_type: string, subject: string, username: ?string, created: string, expires: string, rejected: int}>
     */
    public function getActiveBlocks(\DateTimeInterface $now): array
    {
        return $this->fetchAll("SELECT login_block_id, block_type, subject, username, created, expires, rejected
            FROM {$this->quoteTable('login_blocks')} WHERE expires > {$this->quote($now)} ORDER BY created DESC, login_block_id");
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

        $this->execute("DELETE FROM {$qTbl} WHERE success = 0 AND attempted < {$this->quote($failuresBefore)}");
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
