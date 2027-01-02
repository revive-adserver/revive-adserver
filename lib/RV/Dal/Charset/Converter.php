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

namespace RV\Dal\Charset;

/**
 * Converts the tables to utf8mb4 on MySQL and MariaDB.
 *
 * The existing tables are never changed: converted copies are created next to them, and swapped in with
 * a single RENAME TABLE. The original tables are kept as a backup.
 *
 * The text is read the way a client using the source charset does, and what it gets is always expected to
 * be UTF-8. That's enough to deal with latin1 tables holding UTF-8, with double-encoded UTF-8 and with text
 * that was stored properly.
 *
 * @phpstan-type Column array{name: string, charset: ?string, collation: ?string, bytes: ?int, limit: ?int, key: bool, generated: bool}
 */
final class Converter
{
    public const COPY_PREFIX = 'zcs_new_';
    public const BACKUP_PREFIX = 'zcs_old_';

    /** The maximum number of values to report for each table */
    private const REPORT_LIMIT = 20;

    /** Tables for logging and statistics: converted only when there's text that needs it */
    private const STATISTICS_REGEX = '/^(data_|stats_|log_|targetstats$)/';

    /** Statistics tables containing the value of the variables, which could be any text */
    private const VARIABLE_TABLES = ['data_bkt_a_var', 'data_intermediate_ad_variable_value'];

    /** Tables expected to be written to while the data is being copied */
    private const LIVE_TABLES = ['data_bkt_a_var', self::SESSION_TABLE];

    /** Copied after the swap: the rows could also be changed or deleted in the meantime */
    private const SESSION_TABLE = 'session';

    /** The charset of the clients, and the one used to read the text */
    private readonly string $current;
    private readonly string $source;

    private RepairList $repairs;

    private int $affectedRows = 0;

    /** @var array<string, Column[]> The columns of the tables to convert, by table */
    private array $aTables = [];

    /** @var array<string, string> The names without prefix, by table */
    private array $aNames = [];

    /** @var array<string, ?string> The checksums of the tables before copying them */
    private array $aChecksums = [];

    /**
     * @param string $source The client charset that makes the existing data readable
     * @param array<string, string> $aNames The tables, as full name => name without prefix
     * @param bool $repair Repair the text that was stored using a different charset, value by value
     */
    public function __construct(
        private readonly \mysqli $db,
        string $source,
        array $aNames,
        private readonly bool $repair = false,
    ) {
        if (!preg_match('/^\w+$/D', $source)) {
            throw new \InvalidArgumentException("Invalid charset: {$source}");
        }

        $this->repairs = new RepairList();

        // utf8 can't store all the characters, but reading them is fine
        $this->current = \OA_DB_Charset::isUtf8($source) ? 'utf8mb4' : $source;

        // Reading everything as latin1 tells if a value was encoded twice: if so it becomes valid UTF-8,
        // which is very unlikely to happen with the others
        $this->source = $this->repair && 'utf8mb4' === $this->current ? 'latin1' : $this->current;

        $this->db->set_charset('utf8mb4');
        // The connection could be left waiting for an answer from the user
        $this->exec('SET SESSION wait_timeout = 86400');
        $this->exec("SET SESSION sql_mode = 'STRICT_ALL_TABLES,NO_AUTO_VALUE_ON_ZERO'");
        if ('STATEMENT' !== $this->value('SELECT @@SESSION.binlog_format')) {
            // Don't make the delivery engine wait while copying
            $this->exec('SET SESSION TRANSACTION ISOLATION LEVEL READ COMMITTED');
        }

        foreach ($aNames as $table => $name) {
            $aColumns = $this->getColumns($table);
            if ($this->needsConversion($table, $name, $aColumns)) {
                $this->aTables[$table] = $aColumns;
                $this->aNames[$table] = $name;
            }
        }
    }

    /**
     * @return string[]
     */
    public function getTables(): array
    {
        return array_keys($this->aTables);
    }

    /**
     * The approximate size of the tables to convert, in bytes
     */
    public function getSize(): int
    {
        if ([] === $this->aTables) {
            return 0;
        }

        return (int) $this->value('
            SELECT SUM(data_length + index_length) FROM information_schema.tables
            WHERE table_schema = DATABASE() AND table_name IN (' . $this->quoteList($this->getTables()) . ')
        ');
    }

    /**
     * Check if the tables can be converted. It creates the (empty) copies, to be sure that they can be.
     *
     * @return string[] The problems found
     */
    public function check(): array
    {
        if ([] === $this->aTables) {
            return [];
        }

        $aProblems = [];
        $this->repairs = new RepairList();

        $aTriggers = $this->column('
            SELECT CONCAT(trigger_name, \' on \', event_object_table) FROM information_schema.triggers
            WHERE trigger_schema = DATABASE() AND event_object_table IN (' . $this->quoteList($this->getTables()) . ')
        ');
        foreach ($aTriggers as $trigger) {
            $aProblems[] = "Trigger {$trigger}: it would be lost, please drop it and create it again later";
        }

        foreach ($this->getTables() as $table) {
            if ($this->exists(self::BACKUP_PREFIX . $table)) {
                $aProblems[] = "{$table}: there is already a backup from a previous conversion";
            }
            $aProblems = [...$aProblems, ...$this->checkText($table)];
        }

        foreach ($this->getTables() as $table) {
            try {
                $this->createCopy($table);
            } catch (\RuntimeException $e) {
                $aProblems[] = "{$table}: unable to create a copy using utf8mb4: {$e->getMessage()}";
                continue;
            }
            $aProblems = [...$aProblems, ...$this->checkUniqueKeys($table)];
        }

        return $aProblems;
    }

    /**
     * The values that will be repaired: how many, and some of them
     *
     * @return array{int, string[]}
     */
    public function getRepairs(): array
    {
        return $this->repairs->get();
    }

    /**
     * Copy the data of all the tables
     */
    public function copy(?callable $progress = null): void
    {
        foreach ($this->getTables() as $table) {
            if (self::SESSION_TABLE === $this->aNames[$table]) {
                continue;
            }
            $this->copyTable($table);
            $progress && $progress($table);
        }
    }

    /**
     * Copy again the tables that have changed in the meantime
     *
     * @return string[] The tables that were copied again
     */
    public function refresh(): array
    {
        $aChanged = [];
        foreach ($this->getTables() as $table) {
            if (!in_array($this->aNames[$table], self::LIVE_TABLES, true) && $this->hasChanged($table)) {
                $this->createCopy($table);
                $this->copyTable($table);
                $aChanged[] = $table;
            }
        }

        return $aChanged;
    }

    /**
     * Replace the tables with their converted copies, all at once
     *
     * @return ?string The error, if the sessions couldn't be copied
     */
    public function swap(): ?string
    {
        $this->rename(static fn (string $table): array => [
            [$table, self::BACKUP_PREFIX . $table],
            [self::COPY_PREFIX . $table, $table],
        ]);

        foreach (array_keys($this->aNames, self::SESSION_TABLE, true) as $table) {
            try {
                $this->copyMissing($table);
            } catch (\RuntimeException $e) {
                // It's too late to give up: at worst, some users will have to log in again
                return $e->getMessage();
            }
        }

        return null;
    }

    /**
     * Undo the swap
     */
    public function rollback(): void
    {
        $this->rename(static fn (string $table): array => [
            [$table, self::COPY_PREFIX . $table],
            [self::BACKUP_PREFIX . $table, $table],
        ]);
    }

    /**
     * After the swap, add the rows that were written to the original tables just before it
     *
     * @return string[] The tables having changes that might be missing
     */
    public function catchUp(): array
    {
        $aChanged = [];
        foreach ($this->getTables() as $table) {
            if (self::SESSION_TABLE === $this->aNames[$table] || !$this->hasChanged($table, self::BACKUP_PREFIX . $table)) {
                continue;
            }

            $this->copyMissing($table);

            if (!in_array($this->aNames[$table], self::LIVE_TABLES, true)) {
                $aChanged[] = $table;
            }
        }

        return $aChanged;
    }

    /**
     * Copy the missing rows from the backup
     */
    private function copyMissing(string $table): void
    {
        $aKey = $this->getPrimaryKey($table);
        if ($aKey !== []) {
            $aCollations = array_column($this->getColumns($table), 'collation', 'name');
            $aJoin = array_map(
                fn (array $aColumn): string => 'n.' . $this->quoteName($aColumn['name']) . ' = ' . $this->expression($aColumn, 'o') .
                    (null === $aColumn['charset'] ? '' : " COLLATE {$aCollations[$aColumn['name']]}"),
                $aKey,
            );
            $first = $this->quoteName($aKey[0]['name']);
            $this->copyRows($table, self::BACKUP_PREFIX . $table, $table, 'LEFT JOIN ' . $this->quoteName($table) . ' n ON ' . implode(' AND ', $aJoin), "n.{$first} IS NULL");
        }
    }

    /**
     * Fix the variables logged after the swap by requests that were still using the old charset
     *
     * @return int The number of values fixed
     */
    public function fixLateVariables(): int
    {
        if ('utf8mb4' === $this->current) {
            return 0;
        }

        $count = 0;
        foreach ($this->aNames as $table => $name) {
            if (!in_array($name, self::VARIABLE_TABLES, true)) {
                continue;
            }
            $aColumn = ['name' => 'value', 'charset' => 'utf8mb4', 'collation' => null, 'bytes' => null, 'limit' => null, 'key' => false, 'generated' => false];
            // Text encoded twice is still valid when decoded, unlike the rest
            $this->execLenient(
                'UPDATE ' . $this->quoteName($table) . ' o SET o.value = ' . $this->expression($aColumn, 'o') .
                ' WHERE ' . $this->nonAscii('o.value') . ' AND NOT (' . $this->invalid($aColumn, 'o') . ')',
            );
            $count += $this->affectedRows;
        }

        return $count;
    }

    /**
     * Delete the copies, when the conversion isn't completed
     */
    public function dropCopies(): void
    {
        foreach ($this->getTables() as $table) {
            $this->exec('DROP TABLE IF EXISTS ' . $this->quoteName(self::COPY_PREFIX . $table));
        }
    }

    /**
     * @param string[] $aTables The tables to look for a backup of
     *
     * @return string[]
     */
    public static function getBackups(\mysqli $db, array $aTables): array
    {
        $aBackups = array_map(static fn (string $table): string => "'" . $db->real_escape_string(self::BACKUP_PREFIX . $table) . "'", $aTables);
        $result = $db->query('SELECT table_name FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name IN (' . (implode(', ', $aBackups) ?: 'NULL') . ') ORDER BY 1');

        return $result instanceof \mysqli_result ? array_column($result->fetch_all(), 0) : [];
    }

    /**
     * @return Column[]
     */
    private function getColumns(string $table): array
    {
        $aRows = $this->rows("
            SELECT column_name, character_set_name, collation_name, character_octet_length, column_key, extra, data_type
            FROM information_schema.columns
            WHERE table_schema = DATABASE() AND table_name = {$this->quote($table)}
            ORDER BY ordinal_position
        ");

        return array_map(static fn (array $aRow): array => [
            'name' => $aRow[0],
            'charset' => $aRow[1],
            'collation' => $aRow[2],
            'bytes' => null === $aRow[3] ? null : (int) $aRow[3],
            // Unlike the others, these have a limit in bytes
            'limit' => str_ends_with(strtolower($aRow[6]), 'text') ? (int) $aRow[3] : null,
            'key' => 'PRI' === $aRow[4],
            'generated' => str_contains(strtoupper((string) $aRow[5]), ' GENERATED'),
        ], $aRows);
    }

    /**
     * @param Column[] $aColumns
     */
    private function needsConversion(string $table, string $name, array $aColumns): bool
    {
        $aText = $this->textColumns($aColumns);
        if ([] === $aText) {
            return false;
        }

        // Already utf8mb4, and stored properly
        if ('utf8mb4' === $this->source && ['utf8mb4'] === array_values(array_unique(array_column($aText, 'charset')))) {
            return false;
        }

        if (!preg_match(self::STATISTICS_REGEX, $name) || in_array($name, self::VARIABLE_TABLES, true)) {
            return true;
        }

        $aConditions = array_map(fn (array $aColumn): string => $this->nonAscii('o.' . $this->quoteName($aColumn['name'])), $aText);

        return null !== $this->value('SELECT 1 FROM ' . $this->quoteName($table) . ' o WHERE ' . implode(' OR ', $aConditions) . ' LIMIT 1');
    }

    /**
     * @return string[]
     */
    private function checkText(string $table): array
    {
        $aText = $this->textColumns($this->aTables[$table]);
        $aKey = $this->getPrimaryKey($table);

        $aSelect = $aWhere = [];
        foreach ($aText as $i => $aColumn) {
            $aWhere[$i] = '(' . $this->invalid($aColumn, 'o') . ')';
            $aSelect[] = "{$aWhere[$i]}, {$this->missing($aColumn, 'o')}, HEX({$this->sourceBytes($aColumn, 'o')}), HEX({$this->stored($aColumn, 'o')}), HEX({$this->currentBytes($aColumn, 'o')})";
        }
        foreach ($aKey as $aColumn) {
            $aSelect[] = 'o.' . $this->quoteName($aColumn['name']);
        }

        $aRows = $this->rows(
            'SELECT ' . implode(', ', $aSelect) . ' FROM ' . $this->quoteName($table) . ' o WHERE ' . implode(' OR ', $aWhere) . $this->orderBy($aKey) .
            ($this->repair ? '' : ' LIMIT ' . self::REPORT_LIMIT),
        );

        if ($this->repair && $aRows && !$aKey) {
            return ["{$table}: there is some invalid text, but it can't be repaired without a primary key"];
        }

        $aProblems = [];
        foreach ($aRows as $aRow) {
            $aId = array_slice($aRow, 5 * count($aText));
            foreach (array_values($aText) as $i => $aColumn) {
                [$invalid, $missing, $source, $stored, $current] = array_slice($aRow, 5 * $i, 5);
                if (!$invalid) {
                    continue;
                }

                $bytes = (string) hex2bin((string) $source);
                $name = $this->describe($table, $aColumn, $aId);
                $text = $this->repair || (!$missing && preg_match('//u', $bytes))
                    ? $this->repairText($bytes, (string) hex2bin((string) $stored), (bool) $missing, $aColumn)
                    : null;

                if (null !== $text && null !== $aColumn['limit'] && strlen($text) > $aColumn['limit']) {
                    $aProblems[] = "{$name}: the text would be too long";
                } elseif (null === $text || !$this->repair) {
                    $aProblems[] = $missing
                        ? "{$name}: invalid text, some characters don't exist in {$this->source}: " . mb_substr((string) hex2bin((string) $stored), 0, 60, 'UTF-8')
                        : "{$name}: invalid text: {$this->excerpt($bytes)}";
                } else {
                    $this->repairs->add($name, (string) hex2bin((string) $current), $text);
                }
            }
        }

        if ($this->source !== $this->current) {
            $this->findEncodedTwice($table, $aText, $aKey);
        }

        return array_slice($aProblems, 0, self::REPORT_LIMIT);
    }

    /**
     * Report the values that are valid only because the source charset isn't the current one
     *
     * @param Column[] $aText
     * @param Column[] $aKey
     */
    private function findEncodedTwice(string $table, array $aText, array $aKey): void
    {
        foreach ($aText as $aColumn) {
            $from = ' FROM ' . $this->quoteName($table) . " o WHERE NOT ({$this->invalid($aColumn, 'o')})" .
                " AND LENGTH({$this->expression($aColumn, 'o')}) <> CHAR_LENGTH({$this->expression($aColumn, 'o')})";
            $count = (int) $this->value("SELECT COUNT(*){$from}");
            if (0 === $count) {
                continue;
            }

            $aSelect = ["HEX({$this->currentBytes($aColumn, 'o')})", "HEX({$this->sourceBytes($aColumn, 'o')})"];
            foreach ($aKey as $aKeyColumn) {
                $aSelect[] = 'o.' . $this->quoteName($aKeyColumn['name']);
            }
            foreach ($this->rows('SELECT ' . implode(', ', $aSelect) . $from . $this->orderBy($aKey) . ' LIMIT ' . self::REPORT_LIMIT) as $aRow) {
                $this->repairs->add($this->describe($table, $aColumn, array_slice($aRow, 2)), (string) hex2bin($aRow[0]), (string) hex2bin($aRow[1]));
                --$count;
            }
            $this->repairs->addCount($count);
        }
    }

    /**
     * @param Column[] $aKey
     */
    private function orderBy(array $aKey): string
    {
        return $aKey === [] ? '' : ' ORDER BY ' . implode(', ', array_map(fn (array $aColumn): string => 'o.' . $this->quoteName($aColumn['name']), $aKey));
    }

    private function describe(string $table, array $aColumn, array $aId): string
    {
        return "{$table}.{$aColumn['name']}" . ($aId !== [] ? ' (' . implode(', ', $aId) . ')' : '');
    }

    /**
     * Different values could be the same for the new collation
     *
     * @return string[]
     */
    private function checkUniqueKeys(string $table): array
    {
        $aColumns = array_column($this->aTables[$table], null, 'name');
        $aCollations = array_column($this->getColumns(self::COPY_PREFIX . $table), 'collation', 'name');

        $aKeys = [];
        foreach ($this->rows("
            SELECT index_name, column_name, sub_part FROM information_schema.statistics
            WHERE table_schema = DATABASE() AND table_name = {$this->quote($table)} AND non_unique = 0
            ORDER BY index_name, seq_in_index
        ") as [$key, $column, $length]) {
            if (isset($aColumns[$column])) {
                $aKeys[$key][] = [$aColumns[$column], $length];
            }
        }

        $aProblems = [];
        foreach ($aKeys as $key => $aParts) {
            if ([] === $this->textColumns(array_column($aParts, 0))) {
                continue;
            }

            $aGroup = $aWhere = [];
            foreach ($aParts as [$aColumn, $length]) {
                $value = $this->finalText($aColumn, 'o');
                if (null !== $aColumn['charset']) {
                    $value = ($length ? "LEFT({$value}, {$length})" : $value) . " COLLATE {$aCollations[$aColumn['name']]}";
                }
                $aGroup[] = $value;
                $aWhere[] = 'o.' . $this->quoteName($aColumn['name']) . ' IS NOT NULL';
            }

            if (!$this->repair) {
                // Already reported
                foreach ($this->textColumns(array_column($aParts, 0)) as $aColumn) {
                    $aWhere[] = "NOT ({$this->invalid($aColumn, 'o')})";
                }
            }

            $first = $this->finalText($this->textColumns(array_column($aParts, 0))[0], 'o');
            $aValues = $this->column(
                "SELECT GROUP_CONCAT({$first} ORDER BY CAST({$first} AS BINARY) SEPARATOR ', ') FROM " . $this->quoteName($table) . ' o WHERE ' . implode(' AND ', $aWhere) .
                ' GROUP BY ' . implode(', ', $aGroup) . ' HAVING COUNT(*) > 1 LIMIT ' . self::REPORT_LIMIT,
            );
            foreach ($aValues as $values) {
                $aProblems[] = "{$table}: these values would be the same for the unique index {$key}: {$values}";
            }
        }

        return $aProblems;
    }

    private function createCopy(string $table): void
    {
        $copy = self::COPY_PREFIX . $table;

        $this->exec('DROP TABLE IF EXISTS ' . $this->quoteName($copy));
        $this->exec($this->convertDefinition((string) $this->rows('SHOW CREATE TABLE ' . $this->quoteName($table))[0][1], $table, $copy));
    }

    /**
     * Change the definition, rather than using ALTER TABLE ... CONVERT TO: that turns TEXT into MEDIUMTEXT
     */
    private function convertDefinition(string $sql, string $table, string $copy): string
    {
        $skipQuoted = '(?:\'(?:[^\'\\\\]|\\\\.|\'\')*\'|`(?:[^`]|``)*`)(*SKIP)(*FAIL)|';

        $end = strrpos($sql, "\n)");
        $columns = substr($sql, 0, $end);
        $options = substr($sql, $end);

        // Tables and columns comparing bytes must keep doing so
        $isBinary = (bool) preg_match("/{$skipQuoted}\\bCOLLATE[ =]\\w+_bin\\b/", $options);

        $columns = preg_replace(
            ["/{$skipQuoted} CHARACTER SET \\w+/", "/{$skipQuoted} COLLATE \\w+_bin\\b/", "/{$skipQuoted} COLLATE (?!utf8mb4_bin)\\w+/"],
            ['', ' COLLATE utf8mb4_bin', ''],
            $columns,
        );
        $options = preg_replace(
            ["/{$skipQuoted} COLLATE[ =]\\w+/", "/{$skipQuoted}\\bDEFAULT CHARSET=\\w+/", "/{$skipQuoted}\\bROW_FORMAT=(COMPACT|REDUNDANT)\\b/"],
            ['', 'DEFAULT CHARSET=utf8mb4' . $this->getCollation($isBinary), 'ROW_FORMAT=DYNAMIC'],
            $options,
        );

        $create = 'CREATE TABLE ' . $this->quoteName($table);
        if (!str_starts_with($columns, $create)) {
            throw new \RuntimeException('unexpected table definition');
        }

        return 'CREATE TABLE ' . $this->quoteName($copy) . substr($columns, strlen($create)) . $options;
    }

    /**
     * The same collation new installations use
     */
    private function getCollation(bool $isBinary): string
    {
        if ($isBinary) {
            return ' COLLATE=utf8mb4_bin';
        }

        $collation = (string) $this->value('SELECT @@collation_database');

        return str_starts_with($collation, 'utf8mb4_') ? " COLLATE={$collation}" : '';
    }

    private function copyTable(string $table): void
    {
        $this->aChecksums[$table] = $this->getChecksum($table);
        $this->copyRows($table, $table, self::COPY_PREFIX . $table);
    }

    private function copyRows(string $table, string $from, string $to, string $join = '', string $where = ''): void
    {
        $aColumns = array_values(array_filter($this->aTables[$table], static fn (array $aColumn): bool => !$aColumn['generated']));
        $aText = $this->textColumns($aColumns);

        $into = 'INSERT INTO ' . $this->quoteName($to) . ' (' . implode(', ', array_map(fn (array $aColumn): string => $this->quoteName($aColumn['name']), $aColumns)) . ')';
        $source = 'FROM ' . $this->quoteName($from) . " o {$join}";
        $invalid = implode(' OR ', array_map(fn (array $aColumn): string => '(' . $this->invalid($aColumn, 'o') . ')', $aText));

        // Leave out the invalid text, or it would be silently damaged
        $aWhere = array_filter([$where, "NOT ({$invalid})"]);
        $this->execLenient("{$into} SELECT " . implode(', ', array_map(fn (array $aColumn): string => $this->expression($aColumn, 'o'), $aColumns)) . " {$source} WHERE " . implode(' AND ', $aWhere));

        $aWhere = array_filter([$where, "({$invalid})"]);
        $aKey = $this->getPrimaryKey($table);
        $aSelect = array_map(fn (array $aColumn): string => "HEX({$this->sourceBytes($aColumn, 'o')}), HEX({$this->stored($aColumn, 'o')}), {$this->missing($aColumn, 'o')}", $aText);
        foreach ($aKey as $aColumn) {
            $aSelect[] = 'HEX(CAST(o.' . $this->quoteName($aColumn['name']) . ' AS BINARY))';
        }

        foreach ($this->rows('SELECT ' . implode(', ', $aSelect) . " {$source} WHERE " . implode(' AND ', $aWhere)) as $aRow) {
            if (!$this->repair || !$aKey) {
                throw new \RuntimeException("{$table}: some invalid text was added during the conversion");
            }

            $aValues = [];
            foreach ($aText as $i => $aColumn) {
                [$source, $stored, $missing] = array_slice($aRow, 3 * $i, 3);
                if (null === $source) {
                    $aValues[$aColumn['name']] = 'NULL';
                    continue;
                }
                $text = $this->repairText((string) hex2bin($source), (string) hex2bin($stored), (bool) $missing, $aColumn);
                if (null === $text) {
                    throw new \RuntimeException("{$table}: some invalid text can't be repaired");
                }
                $aValues[$aColumn['name']] = "CONVERT(X'" . bin2hex($text) . "' USING utf8mb4)";
            }
            $aMatch = [];
            foreach ($aKey as $i => $aColumn) {
                $aMatch[] = 'CAST(o.' . $this->quoteName($aColumn['name']) . " AS BINARY) = X'{$aRow[3 * count($aText) + $i]}'";
            }

            $this->exec("{$into} SELECT " . implode(', ', array_map(
                fn (array $aColumn): string => $aValues[$aColumn['name']] ?? 'o.' . $this->quoteName($aColumn['name']),
                $aColumns,
            )) . ' FROM ' . $this->quoteName($from) . ' o WHERE ' . implode(' AND ', $aMatch));
        }
    }

    /**
     * @param callable(string): array<array{string, string}> $getNames
     */
    private function rename(callable $getNames): void
    {
        $aRename = [];
        foreach ($this->getTables() as $table) {
            foreach ($getNames($table) as [$from, $to]) {
                $aRename[] = $this->quoteName($from) . ' TO ' . $this->quoteName($to);
            }
        }

        if ([] === $aRename) {
            return;
        }

        // Give up, rather than keeping the delivery engine waiting for some long query to finish
        $this->exec('SET SESSION lock_wait_timeout = 10');
        $this->exec('RENAME TABLE ' . implode(', ', $aRename));
    }

    private function hasChanged(string $table, ?string $current = null): bool
    {
        return $this->aChecksums[$table] !== $this->getChecksum($current ?? $table);
    }

    private function getChecksum(string $table): ?string
    {
        return $this->rows('CHECKSUM TABLE ' . $this->quoteName($table))[0][1];
    }

    /**
     * @return Column[]
     */
    private function getPrimaryKey(string $table): array
    {
        return array_values(array_filter($this->aTables[$table], static fn (array $aColumn): bool => $aColumn['key']));
    }

    /**
     * @param Column[] $aColumns
     *
     * @return Column[]
     */
    private function textColumns(array $aColumns): array
    {
        return array_values(array_filter($aColumns, static fn (array $aColumn): bool => null !== $aColumn['charset']));
    }

    /**
     * @param string $bytes The text, as read using the source charset
     * @param string $stored The text, as the database knows it
     * @param bool $missing Whether some characters don't exist in the source charset, so it was stored properly
     */
    private function repairText(string $bytes, string $stored, bool $missing, array $aColumn): ?string
    {
        return $missing ? $stored : InvalidTextFixer::fix($bytes, 'latin1' === $aColumn['charset'] ? $aColumn['bytes'] : null);
    }

    private function stored(array $aColumn, string $alias): string
    {
        return "CONVERT({$alias}.{$this->quoteName($aColumn['name'])} USING utf8mb4)";
    }

    private function currentBytes(array $aColumn, string $alias): string
    {
        return "CAST(CONVERT({$alias}.{$this->quoteName($aColumn['name'])} USING {$this->current}) AS BINARY)";
    }

    /**
     * What the text is going to be. When repairing, invalid text is mostly what was stored properly
     */
    private function finalText(array $aColumn, string $alias): string
    {
        $text = $this->expression($aColumn, $alias);

        return $this->repair && null !== $aColumn['charset']
            ? "IF({$this->invalid($aColumn, $alias)}, {$this->stored($aColumn, $alias)}, {$text})"
            : $text;
    }

    /**
     * The bytes that a client using the source charset gets
     */
    private function sourceBytes(array $aColumn, string $alias): string
    {
        return "CAST(CONVERT({$alias}.{$this->quoteName($aColumn['name'])} USING {$this->source}) AS BINARY)";
    }

    private function expression(array $aColumn, string $alias): string
    {
        return null === $aColumn['charset']
            ? "{$alias}.{$this->quoteName($aColumn['name'])}"
            : "CONVERT({$this->sourceBytes($aColumn, $alias)} USING utf8mb4)";
    }

    /**
     * The condition for text that isn't valid UTF-8, that the source charset is missing some characters of,
     * or that wouldn't fit
     */
    private function invalid(array $aColumn, string $alias): string
    {
        return "NOT (CAST({$this->expression($aColumn, $alias)} AS BINARY) <=> {$this->sourceBytes($aColumn, $alias)})" .
            " OR {$this->missing($aColumn, $alias)}" .
            (null === $aColumn['limit'] ? '' : " OR COALESCE(LENGTH({$this->expression($aColumn, $alias)}) > {$aColumn['limit']}, 0)");
    }

    /**
     * The condition for text with characters that the source charset is missing
     */
    private function missing(array $aColumn, string $alias): string
    {
        $name = "{$alias}.{$this->quoteName($aColumn['name'])}";

        return "NOT (CAST(CONVERT(CONVERT({$name} USING {$this->source}) USING {$aColumn['charset']}) AS BINARY) <=> CAST({$name} AS BINARY))";
    }

    private function nonAscii(string $expression): string
    {
        return "LENGTH(CONVERT({$expression} USING utf8mb4)) <> CHAR_LENGTH({$expression})";
    }

    private function excerpt(string $bytes): string
    {
        // Start a bit before the first wrong byte
        preg_match('/^(?:[\x00-\x7F]|[\xC2-\xF4][\x80-\xBF]+)*/', $bytes, $aMatch);
        $text = substr($bytes, max(0, strlen($aMatch[0]) - 30), 60);

        return preg_replace_callback('/[^\x20-\x7E]/', static fn (array $aMatch): string => sprintf('\x%02X', ord($aMatch[0])), $text);
    }

    private function exists(string $table): bool
    {
        return null !== $this->value("SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = {$this->quote($table)}");
    }

    private function quote(string $value): string
    {
        return "'" . $this->db->real_escape_string($value) . "'";
    }

    /**
     * @param string[] $aValues
     */
    private function quoteList(array $aValues): string
    {
        return implode(', ', array_map($this->quote(...), $aValues));
    }

    private function quoteName(string $name): string
    {
        return '`' . str_replace('`', '``', $name) . '`';
    }

    private function exec(string $sql): \mysqli_result|bool
    {
        $result = $this->db->query($sql);
        if (false === $result) {
            throw new \RuntimeException($this->db->error);
        }

        return $result;
    }

    /**
     * In strict mode MariaDB fails because of the invalid text, even when the query is leaving it out
     */
    private function execLenient(string $sql): void
    {
        $this->exec("SET SESSION sql_mode = 'NO_AUTO_VALUE_ON_ZERO'");
        try {
            $this->exec($sql);
            $this->affectedRows = (int) $this->db->affected_rows;
        } finally {
            $this->exec("SET SESSION sql_mode = 'STRICT_ALL_TABLES,NO_AUTO_VALUE_ON_ZERO'");
        }
    }

    private function rows(string $sql): array
    {
        $result = $this->exec($sql);

        return $result instanceof \mysqli_result ? $result->fetch_all() : [];
    }

    private function column(string $sql): array
    {
        return array_column($this->rows($sql), 0);
    }

    private function value(string $sql): ?string
    {
        return $this->rows($sql)[0][0] ?? null;
    }
}
