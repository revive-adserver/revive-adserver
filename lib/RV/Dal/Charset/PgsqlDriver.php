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
 * Repairs the text of PostgreSQL databases.
 *
 * The encoding belongs to the whole database and can't be changed, so there's nothing to convert: only the
 * values that were encoded twice are updated, in place and with a single transaction.
 */
final class PgsqlDriver extends Driver
{
    /** The maximum number of problems to report */
    private const REPORT_LIMIT = 20;

    /** Where the delivery engine logs the value of the variables: everything else it writes is ASCII */
    private const VARIABLE_TABLE = 'data_bkt_a_var';

    private bool $inTransaction = false;

    /** @var string[]|null The problems found, null if not checked yet */
    private ?array $aProblems = null;

    private RepairList $repairs;

    public function __construct(
        private readonly \PgSql\Connection $db,
        string $source,
        array $aTableConf,
        bool $repair,
    ) {
        parent::__construct($source, $aTableConf, $repair);

        $this->repairs = new RepairList();
    }

    public function getInstructions(): array
    {
        $encoding = pg_parameter_status($this->db, 'server_encoding');

        if ('UTF8' === $encoding) {
            return [];
        }

        // Any byte is valid LATIN1, whatever the text really is: restoring the dump never fails
        $dump = 'SQL_ASCII' === $encoding ? 'LATIN1' : $encoding;

        return [
            "<error>This PostgreSQL database is using {$encoding}, and cannot be converted by this command</error>",
            'The encoding is a property of the whole database, which needs to be dumped and restored into a new one:',
            '',
            ' 1. Stop the web server and the maintenance script, on all the servers',
            ' 2. Create a new database with UTF8 encoding',
            " 3. Dump the current one: <info>pg_dump -E {$dump}</info>",
            ' 4. Restore the dump into the new database, without changing it',
            ' 5. Set <info>name</info> in the <info>[database]</info> section and <info>clientCharset=UTF8</info> in the configuration file, on all the servers',
            ' 6. Repair the text: <info>scripts/console convert-charset --repair</info>. Add <info>--dry-run</info> to review the changes first',
            ' 7. Start the web server and the maintenance script again',
            '',
            'This is experimental: please try it on a copy first, and keep the original database until everything is fine',
        ];
    }

    public function getTargetCharset(): string
    {
        return 'UTF8';
    }

    public function getMessages(): array
    {
        return [
            'upToDate' => $this->repair ? 'There is nothing to repair' : 'The database is already using UTF8',
            'action' => 'repaired',
            'running' => 'Repairing the text',
            'done' => 'The text has been repaired',
        ];
    }

    public function canRepairNames(string $status): bool
    {
        // The stored text is used, no matter what the client charset is
        return true;
    }

    public function isUpToDate(): bool
    {
        return \OA_DB_Charset::isUtf8($this->source)
            && (!$this->repair || ([] === $this->check() && 0 === $this->repairs->getCount()));
    }

    public function getTables(): array
    {
        return array_keys($this->getKnownTables());
    }

    public function getSize(): int
    {
        $size = 0;
        foreach ($this->getTables() as $table) {
            $size += (int) $this->column('SELECT pg_total_relation_size($1::regclass)', [$this->quoteName($table)])[0];
        }

        return $size;
    }

    /**
     * Try to repair everything, without saving the changes
     */
    public function check(): array
    {
        if (!$this->repair) {
            return ["the client charset is {$this->source}, but the database is using UTF8"];
        }

        if (null === $this->aProblems) {
            $this->begin();
            try {
                $this->aProblems = $this->repairTables($this->getTables());
            } finally {
                $this->cancel();
            }
        }

        return $this->aProblems;
    }

    public function canRepairProblems(array $aProblems): bool
    {
        return true;
    }

    public function getRepairs(): array
    {
        return $this->repairs->get();
    }

    public function getWarnings(): array
    {
        return [
            'Make a backup of the database using <info>pg_dump</info>: the original text is not going to be kept',
            'Make sure that nobody is using the API',
        ];
    }

    public function apply(callable $log): ?string
    {
        $this->begin();

        $aProblems = $this->repairTables($this->getTables());
        if ($aProblems !== []) {
            throw new \RuntimeException($aProblems[0]);
        }

        $log("Values repaired: {$this->repairs->getCount()}");

        return null;
    }

    public function cancel(): void
    {
        if ($this->inTransaction) {
            $this->inTransaction = false;
            $this->query('ROLLBACK');
        }
    }

    public function commit(): void
    {
        $this->inTransaction = false;
        $this->query('COMMIT');
    }

    public function rollback(): string
    {
        $this->cancel();

        return 'The text has not been changed';
    }

    public function fixLateVariables(): int
    {
        $this->begin();
        try {
            $aProblems = $this->repairTables(array_keys($this->getKnownTables(), self::VARIABLE_TABLE, true));
            if ($aProblems !== []) {
                throw new \RuntimeException($aProblems[0]);
            }
            $this->commit();
        } finally {
            $this->cancel();
        }

        return $this->repairs->getCount();
    }

    protected function getExistingTables(): array
    {
        return $this->column('SELECT tablename FROM pg_tables WHERE schemaname = current_schema() ORDER BY 1');
    }

    /**
     * @param string[] $aTables
     *
     * @return string[] The problems found
     */
    private function repairTables(array $aTables): array
    {
        $this->repairs = new RepairList();

        $aProblems = [];
        foreach ($aTables as $table) {
            $aColumns = $this->getTextColumns($table);
            if ($aColumns !== []) {
                $aProblems = [...$aProblems, ...$this->repairTable($table, $aColumns)];
            }
        }

        return array_slice($aProblems, 0, self::REPORT_LIMIT);
    }

    /**
     * @param string[] $aColumns
     *
     * @return string[] The problems found
     */
    private function repairTable(string $table, array $aColumns): array
    {
        $aSelect = array_map($this->quoteName(...), [...$aColumns, ...$this->getPrimaryKey($table)]);
        $aWhere = array_map(fn (string $column): string => $this->quoteName($column) . ' ~ $1::text', $aColumns);

        // The rows are locked, so that ctid can't change
        $result = $this->query(
            'SELECT ctid, ' . implode(', ', $aSelect) . " FROM {$this->quoteName($table)} WHERE " . implode(' OR ', $aWhere) . ' FOR UPDATE',
            [self::getRegex()],
        );

        $aProblems = [];
        while ($aRow = pg_fetch_row($result)) {
            $aChanges = [];
            foreach ($aColumns as $i => $column) {
                $value = $aRow[$i + 1];
                $repaired = null === $value ? null : TextRepairer::repair($value);
                if ($repaired !== $value) {
                    $aChanges[$column] = [$value, $repaired];
                }
            }

            if ($aChanges === []) {
                continue;
            }

            $aId = array_slice($aRow, 1 + count($aColumns));
            $id = $aId !== [] ? ' (' . implode(', ', $aId) . ')' : '';

            $problem = $this->update($table, $aRow[0], array_map(static fn (array $aChange): string => $aChange[1], $aChanges));
            if (null !== $problem) {
                $aProblems[] = "{$table}{$id}: {$problem}";
                continue;
            }

            foreach ($aChanges as $column => [$before, $after]) {
                $this->repairs->add("{$table}.{$column}{$id}", $before, $after);
            }
        }

        return $aProblems;
    }

    /**
     * @param array<string, string> $aValues
     *
     * @return string|null The problem, if any. The transaction can continue anyway
     */
    private function update(string $table, string $ctid, array $aValues): ?string
    {
        $aSet = [];
        foreach (array_keys($aValues) as $i => $column) {
            $aSet[] = $this->quoteName($column) . ' = $' . ($i + 2);
        }

        $this->query('SAVEPOINT rv_repair');
        try {
            $this->query(
                "UPDATE {$this->quoteName($table)} SET " . implode(', ', $aSet) . ' WHERE ctid = $1::tid',
                [$ctid, ...array_values($aValues)],
            );
        } catch (\RuntimeException $e) {
            $this->query('ROLLBACK TO SAVEPOINT rv_repair');

            return $e->getMessage();
        }
        $this->query('RELEASE SAVEPOINT rv_repair');

        return null;
    }

    /**
     * Matches the text that could need to be repaired, to avoid fetching everything else
     */
    private static function getRegex(): string
    {
        // Two or more bytes of a character, as they look like when encoded again
        $next = "\u{80}-\u{BF}" . implode('', array_map(\IntlChar::chr(...), \OA_DB_Charset::WINDOWS_1252));

        // Windows-1252 text read as LATIN1, or serialized data that could have the wrong length
        return "[\u{C2}-\u{F4}][{$next}]|[\u{80}-\u{9F}]|^[as]:[0-9]+:.*[^\\x01-\\x7F]";
    }

    /**
     * @return string[]
     */
    private function getTextColumns(string $table): array
    {
        return $this->column(
            "SELECT column_name FROM information_schema.columns WHERE table_schema = current_schema() AND table_name = $1
                AND data_type IN ('text', 'character varying', 'character') ORDER BY ordinal_position",
            [$table],
        );
    }

    /**
     * @return string[]
     */
    private function getPrimaryKey(string $table): array
    {
        return $this->column(
            'SELECT a.attname FROM pg_index i JOIN pg_attribute a ON a.attrelid = i.indrelid AND a.attnum = ANY(i.indkey)
                WHERE i.indisprimary AND i.indrelid = $1::regclass ORDER BY array_position(i.indkey::int2[], a.attnum)',
            [$this->quoteName($table)],
        );
    }

    private function begin(): void
    {
        // The repaired text is always sent as UTF-8
        pg_set_client_encoding($this->db, 'UTF8');
        $this->query('BEGIN');
        $this->inTransaction = true;
    }

    private function quoteName(string $name): string
    {
        return pg_escape_identifier($this->db, $name);
    }

    /**
     * @return string[]
     */
    private function column(string $sql, array $aParams = []): array
    {
        return pg_fetch_all_columns($this->query($sql, $aParams));
    }

    private function query(string $sql, array $aParams = []): \PgSql\Result
    {
        $result = pg_send_query_params($this->db, $sql, $aParams) ? pg_get_result($this->db) : false;
        while (pg_get_result($this->db)) {
            // The connection must be ready for the next query
        }

        if (false === $result) {
            throw new \RuntimeException(pg_last_error($this->db));
        }

        $error = pg_result_error_field($result, PGSQL_DIAG_MESSAGE_PRIMARY);
        if (is_string($error)) {
            throw new \RuntimeException($error);
        }

        return $result;
    }
}
