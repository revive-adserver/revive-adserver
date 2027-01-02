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
 * What the convert-charset command needs to know about each type of database.
 *
 * The methods are called in this order: check(), prepare(), apply() and then either commit() or rollback().
 * cancel() is called instead if anything goes wrong, or if the user refuses, before apply() is completed.
 */
abstract class Driver
{
    /**
     * @param string $source The current client charset
     * @param array $aTableConf The [table] section of the configuration
     */
    public function __construct(
        protected readonly string $source,
        protected readonly array $aTableConf,
        protected readonly bool $repair,
    ) {
    }

    public static function factory(\MDB2_Driver_Common $oDbh, bool $repair): self
    {
        $source = (string) \OA_DB_Charset::factory($oDbh)->getClientCharset();

        $class = 'pgsql' === $oDbh->dbsyntax ? PgsqlDriver::class : MysqlDriver::class;

        return new $class($oDbh->getConnection(), $source, $GLOBALS['_MAX']['CONF']['table'], $repair);
    }

    /**
     * What to do instead, if this database can't be dealt with
     *
     * @return string[]
     */
    public function getInstructions(): array
    {
        return [];
    }

    /**
     * @return array{upToDate: string, action: string, running: string, done: string}
     */
    abstract public function getMessages(): array;

    /**
     * The client charset to be used in the end
     */
    abstract public function getTargetCharset(): string;

    /**
     * Whether the --repair option can deal with the names, given their OA_DB_Charset::DATA_* status
     */
    abstract public function canRepairNames(string $status): bool;

    abstract public function isUpToDate(): bool;

    /**
     * @return string[] The tables to check
     */
    abstract public function getTables(): array;

    /**
     * @return int The size of the tables to check, in bytes
     */
    abstract public function getSize(): int;

    /**
     * @return string[] The problems found
     */
    abstract public function check(): array;

    /**
     * Whether the --repair option could solve some of the problems
     *
     * @param string[] $aProblems
     */
    abstract public function canRepairProblems(array $aProblems): bool;

    /**
     * The values to repair: how many, and some of them
     *
     * @return array{int, string[]}
     */
    abstract public function getRepairs(): array;

    /**
     * @return string[] What to do before proceeding
     */
    abstract public function getWarnings(): array;

    /**
     * Do whatever is possible without affecting who is using the database
     *
     * @param callable(string): void $log
     */
    public function prepare(callable $log): void
    {
    }

    /**
     * The question to ask after prepare(), if there's something to confirm
     */
    public function getApplyQuestion(): ?string
    {
        return null;
    }

    /**
     * @param callable(string): void $log
     *
     * @return ?string A warning, if something minor went wrong
     */
    abstract public function apply(callable $log): ?string;

    abstract public function cancel(): void;

    public function commit(): void
    {
    }

    /**
     * @return string What happened to the data
     */
    abstract public function rollback(): string;

    /**
     * Add the last changes, made while apply() was running
     *
     * @return array<string, string> The tables that need to be compared with their backup, as table => backup
     */
    public function catchUp(): array
    {
        return [];
    }

    /**
     * Fix the variables logged in the meantime by requests that were still using the old charset
     *
     * @return int The number of values fixed
     */
    abstract public function fixLateVariables(): int;

    public function getFinalNote(): ?string
    {
        return null;
    }

    /**
     * @return string[] The tables kept by a previous conversion
     */
    public function getBackups(): array
    {
        return [];
    }

    public function dropBackups(): void
    {
    }

    /**
     * @return string[] All the tables in the database
     */
    abstract protected function getExistingTables(): array;

    /**
     * The existing tables of the core and of the installed plugins, as full name => name without prefix.
     * The database could also be used by something else.
     *
     * @return array<string, string>
     */
    protected function getKnownTables(): array
    {
        $aNames = $this->aTableConf;
        $prefix = $aNames['prefix'];
        unset($aNames['prefix'], $aNames['type']);

        $aNames = array_flip($aNames);
        foreach (glob(MAX_PATH . $GLOBALS['_MAX']['CONF']['pluginPaths']['packages'] . '*/etc/tables_*.xml') ?: [] as $file) {
            foreach (simplexml_load_file($file)->table ?? [] as $table) {
                $aNames[trim((string) $table->name)] = true;
            }
        }

        $aTables = [];
        foreach ($this->getExistingTables() as $table) {
            $name = str_starts_with($table, $prefix) ? substr($table, strlen($prefix)) : null;
            if (null !== $name && isset($aNames[$name])) {
                $aTables[$table] = $name;
            }
        }

        return $aTables;
    }
}
