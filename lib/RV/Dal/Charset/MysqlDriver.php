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
 * Converts MySQL and MariaDB databases to utf8mb4, using copies of the tables.
 */
final class MysqlDriver extends Driver
{
    private ?Converter $converter = null;

    public function __construct(
        private readonly \mysqli $db,
        string $source,
        array $aTableConf,
        bool $repair,
    ) {
        parent::__construct($source, $aTableConf, $repair);
    }

    public function getMessages(): array
    {
        return [
            'upToDate' => 'The database is already using utf8mb4',
            'action' => 'converted',
            'running' => 'Copying the data',
            'done' => 'The database is now using utf8mb4',
        ];
    }

    public function getTargetCharset(): string
    {
        return 'utf8mb4';
    }

    public function canRepairNames(string $status): bool
    {
        return \OA_DB_Charset::DATA_MIXED === $status;
    }

    public function isUpToDate(): bool
    {
        return [] === $this->getTables() && \OA_DB_Charset::isUtf8($this->source);
    }

    public function getTables(): array
    {
        return $this->getConverter()->getTables();
    }

    public function getSize(): int
    {
        return $this->getConverter()->getSize();
    }

    public function check(): array
    {
        return $this->getConverter()->check();
    }

    public function canRepairProblems(array $aProblems): bool
    {
        return [] !== preg_grep('/: invalid text/', $aProblems);
    }

    public function getRepairs(): array
    {
        return $this->getConverter()->getRepairs();
    }

    public function getWarnings(): array
    {
        return [
            'Make a backup of the database',
            'Make sure that nobody is using the API: changes made during the conversion could be lost',
        ];
    }

    public function prepare(callable $log): void
    {
        $this->getConverter()->copy(static fn (string $table) => $log(" * {$table}"));
    }

    public function getApplyQuestion(): string
    {
        return 'The converted tables are ready. Do you want to start using them?';
    }

    public function apply(callable $log): ?string
    {
        $this->refresh($log);
        $error = $this->getConverter()->swap();

        return null === $error ? null : "Unable to copy the sessions, some users might have to log in again: {$error}";
    }

    public function cancel(): void
    {
        $this->getConverter()->dropCopies();
    }

    public function rollback(): string
    {
        $this->getConverter()->rollback();
        $this->getConverter()->dropCopies();

        return 'The original tables have been restored';
    }

    public function catchUp(): array
    {
        $aBackups = [];
        foreach ($this->getConverter()->catchUp() as $table) {
            $aBackups[$table] = Converter::BACKUP_PREFIX . $table;
        }

        return $aBackups;
    }

    public function fixLateVariables(): int
    {
        return $this->getConverter()->fixLateVariables();
    }

    public function getFinalNote(): string
    {
        return 'The original tables have been kept. Once everything is fine, use the <info>--drop-backup</info> option to delete them';
    }

    public function getBackups(): array
    {
        return Converter::getBackups($this->db, array_keys($this->getKnownTables()));
    }

    public function dropBackups(): void
    {
        if (!$this->db->query('DROP TABLE `' . implode('`, `', $this->getBackups()) . '`')) {
            throw new \RuntimeException($this->db->error);
        }
    }

    protected function getExistingTables(): array
    {
        $result = $this->db->query("SELECT table_name FROM information_schema.tables WHERE table_schema = DATABASE() AND table_type = 'BASE TABLE' ORDER BY 1");

        return array_column($result->fetch_all(), 0);
    }

    /**
     * Copy again what has changed, until it's all up to date
     *
     * @param callable(string): void $log
     */
    private function refresh(callable $log): void
    {
        for ($i = 0; $i < 3; $i++) {
            $aChanged = $this->getConverter()->refresh();
            if ([] === $aChanged) {
                return;
            }
            $log('Copied again: ' . implode(', ', $aChanged));
        }

        throw new \RuntimeException('The database is still being changed. Please make sure that the user interface is disabled and that the API is not being used');
    }

    private function getConverter(): Converter
    {
        return $this->converter ??= new Converter($this->db, $this->source, $this->getKnownTables(), $this->repair);
    }
}
