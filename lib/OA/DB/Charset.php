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

require_once RV_PATH . '/lib/RV.php';

require_once MAX_PATH . '/lib/OA.php';
require_once MAX_PATH . '/lib/OA/DB.php';

/**
 * An abstract class defining the methods to deal with database charsets
 *
 * @package    OpenXDB
 * @subpackage Charset
 */
abstract class OA_DB_Charset
{
    /** There are no names with non-ASCII characters to check */
    public const DATA_NONE = 'none';

    /** All the names are readable */
    public const DATA_OK = 'ok';

    /** Another charset would make all the names readable */
    public const DATA_WRONG = 'wrong';

    /** Some of the names are not readable, whatever the charset is */
    public const DATA_MIXED = 'mixed';

    /**
     * The maximum number of names to check for each table
     */
    private const NAME_LIMIT = 200;

    /**
     * The Windows-1252 bytes that are different from ISO-8859-1, with their code points
     */
    public const WINDOWS_1252 = [
        0x80 => 0x20AC, 0x82 => 0x201A, 0x83 => 0x0192, 0x84 => 0x201E, 0x85 => 0x2026, 0x86 => 0x2020, 0x87 => 0x2021,
        0x88 => 0x02C6, 0x89 => 0x2030, 0x8A => 0x0160, 0x8B => 0x2039, 0x8C => 0x0152, 0x8E => 0x017D, 0x91 => 0x2018,
        0x92 => 0x2019, 0x93 => 0x201C, 0x94 => 0x201D, 0x95 => 0x2022, 0x96 => 0x2013, 0x97 => 0x2014, 0x98 => 0x02DC,
        0x99 => 0x2122, 0x9A => 0x0161, 0x9B => 0x203A, 0x9C => 0x0153, 0x9E => 0x017E, 0x9F => 0x0178,
    ];

    /**
     * The columns containing the names to check, by table
     */
    private const NAME_COLUMNS = [
        'clients' => 'clientname',
        'campaigns' => 'campaignname',
        'banners' => 'description',
        'affiliates' => 'name',
        'zones' => 'zonename',
    ];

    /**
     * @var MDB2_Driver_Common
     */
    public $oDbh;

    /**
     * Class constructor
     *
     * @param MDB2_Driver_Common $oDbh
     * @return OA_DB_Charset
     */
    public function __construct($oDbh)
    {
        if (!empty($oDbh) && !PEAR::isError($oDbh)) {
            $connection = $oDbh->getConnection();
            if (!empty($connection) && !PEAR::isError($connection)) {
                $this->oDbh = &$oDbh;
            }
        }
    }

    /**
     * A factory method to return the correct subclass depending on the currently used database
     *
     * @param MDB2_Driver_Common $oDbh
     * @return OA_DB_Charset
     */
    public static function factory(&$oDbh)
    {
        if (!empty($oDbh) && !PEAR::isError($oDbh)) {
            $driver = strtolower($oDbh->dbsyntax);
            $class = 'OA_DB_Charset_' . $driver;
            require_once __DIR__ . '/Charset/' . $driver . '.php';
            return new $class($oDbh);
        }
    }

    /**
     * A method to retrieve the currently used database character set
     *
     * @return mixed A string containing the charset or false if it cannot be retrieved
     */
    abstract public function getDatabaseCharset();

    /**
     * A method to retrieve the currently used client character set
     *
     * @return mixed A string containing the charset or false if it cannot be retrieved
     */
    abstract public function getClientCharset();

    /**
     * A method to retrieve the character set and the collation the core tables are using
     *
     * @return array{charset: string, collation: ?string}|null Null if the core tables don't exist yet
     */
    abstract public function getTablesCharset(): ?array;

    /**
     * A method to retrieve the options needed to create a table with the right charset:
     * the same as the core tables or, when installing, the default one
     *
     * @return array{charset?: string, collate?: string}
     */
    abstract public function getTableOptions(): array;

    /**
     * Check if the existing names are readable using the current client charset and, if not,
     * look for another one that works. The names are always expected to be UTF-8, as that's
     * what the user interface has always been sending.
     *
     * It's an educated guess: text that really looks like double-encoded UTF-8 is unlikely,
     * but not impossible.
     *
     * @return array{status: string, suggestion: ?string, samples: string[]} One of the DATA_* statuses,
     *      the charset to use instead (if any) and some of the names as they are currently
     *      displayed, starting with the unreadable ones
     */
    public function checkData(int $samples = 5): array
    {
        $current = (string) $this->getClientCharset();
        $aNames = $this->getNames($current);

        if ([] === $aNames) {
            return ['status' => self::DATA_NONE, 'suggestion' => null, 'samples' => []];
        }

        // Null when the database is unable to convert the names to the current charset
        $aUnreadable = array_filter($aNames ?? [], fn (string $name): bool => !self::isReadable($name));
        $result = [
            'status' => self::DATA_OK,
            'suggestion' => null,
            'samples' => array_slice([...$aUnreadable, ...array_diff_key($aNames ?? [], $aUnreadable)], 0, $samples),
        ];

        if (null !== $aNames && [] === $aUnreadable) {
            return $result;
        }

        foreach ($this->getCandidateCharsets() as $charset) {
            $aCandidate = 0 === strcasecmp($charset, $current) ? null : $this->getNames($charset);
            if ($aCandidate && count($aCandidate) === count(array_filter($aCandidate, self::isReadable(...)))) {
                return ['status' => self::DATA_WRONG, 'suggestion' => $charset] + $result;
            }
        }

        return ['status' => self::DATA_MIXED] + $result;
    }

    /**
     * Check if some non-ASCII text is valid UTF-8, encoded just once
     */
    public static function isReadable(string $text): bool
    {
        // Characters missing from a charset are replaced by question marks
        if (!self::isNonAsciiUtf8($text)) {
            return false;
        }

        static $aBytes;
        if (!isset($aBytes)) {
            // What each byte becomes when read as latin1, which is Windows-1252 on MySQL
            foreach (range(0x80, 0xFF) as $byte) {
                $aBytes[IntlChar::chr($byte)] = chr($byte);
            }
            foreach (self::WINDOWS_1252 as $byte => $codePoint) {
                $aBytes[IntlChar::chr($codePoint)] = chr($byte);
            }
        }

        // Undo the second encoding: normal text doesn't become valid UTF-8
        $decoded = preg_replace_callback('/[^\x00-\x7F]/u', fn (array $aMatch): string => $aBytes[$aMatch[0]] ?? "\xFF", $text);

        return !self::isNonAsciiUtf8($decoded);
    }

    private static function isNonAsciiUtf8(string $text): bool
    {
        return preg_match('//u', $text) && preg_match('/[^\x00-\x7F]/', $text);
    }

    /**
     * Get the names containing non-ASCII characters, as a client using the charset would
     *
     * @return string[]|null Null if the names cannot be converted to the charset
     */
    private function getNames(string $charset): ?array
    {
        if (!$this->oDbh || !preg_match('/^\w+$/D', $charset)) {
            return null;
        }

        $aConf = $GLOBALS['_MAX']['CONF']['table'];

        $aNames = [];
        foreach (self::NAME_COLUMNS as $table => $column) {
            $qTable = $this->oDbh->quoteIdentifier($aConf['prefix'] . ($aConf[$table] ?? $table), true);
            RV::disableErrorHandling();
            $aRows = $this->oDbh->queryCol(
                'SELECT ' . $this->getHexExpression($column, $charset) . " FROM {$qTable} WHERE " .
                $this->getNonAsciiCondition($column) . ' LIMIT ' . self::NAME_LIMIT,
            );
            RV::enableErrorHandling();
            if (PEAR::isError($aRows)) {
                return null;
            }
            $aNames = [...$aNames, ...array_map(hex2bin(...), $aRows)];
        }

        return $aNames;
    }

    /**
     * The charsets that could make the data readable, by preference
     *
     * @return string[]
     */
    abstract protected function getCandidateCharsets(): array;

    /**
     * The SQL expression for the hexadecimal value of a column, converted to a charset
     */
    abstract protected function getHexExpression(string $column, string $charset): string;

    /**
     * The SQL condition matching the values with non-ASCII characters
     */
    abstract protected function getNonAsciiCondition(string $column): string;

    /**
     * A method to retrieve the configuration value for the client charset/encoding
     *
     * The value is what makes the existing data readable, which isn't always the charset
     * of the tables: when utf8 tables were filled using a latin1 connection, latin1 is
     * still required.
     *
     * @param bool $force Ignore the current configuration value, if any
     *
     * @return mixed A string containing the charset or false if it cannot be retrieved
     */
    public function getConfigurationValue($force = true)
    {
        $aConf = $GLOBALS['_MAX']['CONF']['databaseCharset'] ?? [];

        if (!$force && !empty($aConf['clientCharset'])) {
            // During upgrade, we want to preserve existing settings
            return $aConf['clientCharset'];
        }

        $aTables = $this->getTablesCharset();

        if (null === $aTables) {
            $charset = $this->getTableOptions()['charset'] ?? $this->getDatabaseCharset();
        } elseif (!self::isUtf8($aTables['charset'])) {
            $charset = $aTables['charset'];
        } elseif (empty($aConf['checkComplete'])) {
            $charset = $this->getDatabaseCharset();
        } else {
            $charset = $this->getClientCharset();
        }

        return $charset ? self::normalise($charset) : false;
    }

    /**
     * Check if a client charset is the expected one for the tables
     */
    public static function isMatching(string $clientCharset, string $tablesCharset): bool
    {
        if (self::isUtf8($clientCharset) && self::isUtf8($tablesCharset)) {
            return true;
        }

        return 0 === strcasecmp($clientCharset, $tablesCharset);
    }

    public static function isUtf8(string $charset): bool
    {
        return in_array(strtolower($charset), ['utf8', 'utf8mb3', 'utf8mb4'], true);
    }

    /**
     * PHP doesn't know utf8mb3, the name recent servers use for utf8
     */
    protected static function normalise(string $charset): string
    {
        return 0 === strcasecmp($charset, 'utf8mb3') ? 'utf8' : $charset;
    }

    /**
     * A method to set the client charset
     *
     * @param string $charset
     * @return mixed True on success, PEAR_Error otherwise
     */
    abstract public function setClientCharset($charset);
}
