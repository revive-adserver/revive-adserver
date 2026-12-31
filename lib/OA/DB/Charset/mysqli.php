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

require_once MAX_PATH . '/lib/OA/DB/Charset.php';

/**
 * An class defining the methods to deal with database charsets in MySQL
 *
 * Note: Charset support has been added in MySQL 4.1.2
 *
 * @package    OpenXDB
 * @subpackage Charset
 */
class OA_DB_Charset_mysqli extends OA_DB_Charset
{
    /**
     * Class constructor
     *
     * @param MDB2_Driver_Common $oDbh
     * @return OA_DB_Charset
     */
    public function __construct($oDbh)
    {
        $aVersion = $oDbh->getServerVersion();
        if (version_compare($aVersion['native'], '4.1.2', '>=')) {
            parent::__construct($oDbh);
        }
    }

    /**
     * A method to retrieve the currently used database character set
     *
     * @return mixed A string containing the charset or false if it cannot be retrieved
     */
    public function getDatabaseCharset()
    {
        if ($this->oDbh) {
            return $this->oDbh->queryOne("SHOW VARIABLES LIKE 'character_set_database'", 'text', 1);
        }

        return false;
    }

    /**
     * A method to retrieve the currently used client character set
     *
     * @return mixed A string containing the charset or false if it cannot be retrieved
     */
    public function getClientCharset()
    {
        if ($this->oDbh) {
            $charset = $this->oDbh->queryOne("SHOW VARIABLES LIKE 'character_set_client'", 'text', 1);

            return is_string($charset) ? self::normalise($charset) : $charset;
        }

        return false;
    }

    public function getTablesCharset(): ?array
    {
        if (!$this->oDbh) {
            return null;
        }

        $aConf = $GLOBALS['_MAX']['CONF']['table'];
        $table = $this->oDbh->quote($aConf['prefix'] . ($aConf['clients'] ?? 'clients'), 'text');

        $aRow = $this->oDbh->queryRow("
            SELECT
                character_set_name AS charset,
                collation_name AS collation
            FROM
                information_schema.columns
            WHERE
                table_schema = DATABASE() AND
                table_name = {$table} AND
                column_name = 'clientname'
        ", null, MDB2_FETCHMODE_ORDERED);

        if (PEAR::isError($aRow) || empty($aRow[0])) {
            return null;
        }

        return ['charset' => $aRow[0], 'collation' => $aRow[1]];
    }

    public function getTableOptions(): array
    {
        $aTables = $this->getTablesCharset();
        if (null !== $aTables) {
            return ['charset' => $aTables['charset'], 'collate' => $aTables['collation']];
        }

        $aOptions = ['charset' => 'utf8mb4'];

        // Use the collation of the database, if possible
        if ($this->oDbh && 'utf8mb4' === $this->getDatabaseCharset()) {
            $collation = $this->oDbh->queryOne("SHOW VARIABLES LIKE 'collation_database'", 'text', 1);
            if (!PEAR::isError($collation) && $collation) {
                $aOptions['collate'] = $collation;
            }
        }

        return $aOptions;
    }

    protected function getCandidateCharsets(): array
    {
        return array_unique([$this->getTablesCharset()['charset'] ?? 'utf8mb4', 'utf8mb4', 'latin1']);
    }

    protected function getHexExpression(string $column, string $charset): string
    {
        return "HEX(CONVERT({$column} USING {$charset}))";
    }

    protected function getNonAsciiCondition(string $column): string
    {
        return "HEX({$column}) REGEXP '^(..)*[89A-F]'";
    }

    /**
     * A method to set the client charset
     *
     * SET NAMES must not be used, as mysqli wouldn't know about the change when
     * escaping strings.
     *
     * @param string $charset
     * @return mixed True on success, PEAR_Error otherwise
     */
    public function setClientCharset($charset)
    {
        if (!empty($charset) && $this->oDbh) {
            $connection = $this->oDbh->getConnection();
            if (PEAR::isError($connection)) {
                return $connection;
            }

            $charset = self::normalise($charset);
            if ($charset !== mysqli_character_set_name($connection) && !@mysqli_set_charset($connection, $charset)) {
                return new PEAR_Error("Unable to set the client charset to {$charset}: " . mysqli_error($connection));
            }
        }

        return true;
    }
}
