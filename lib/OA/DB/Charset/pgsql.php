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
 * An class defining the methods to deal with database charsets in PgSQL
 *
 * @package    OpenXDB
 * @subpackage Charset
 */
class OA_DB_Charset_pgsql extends OA_DB_Charset
{
    /**
     * A method to retrieve the currently used database character set
     *
     * @return mixed A string containing the charset or false if it cannot be retrieved
     */
    public function getDatabaseCharset()
    {
        if ($this->oDbh) {
            return $this->oDbh->queryOne("SHOW server_encoding", 'text');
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
            return $this->oDbh->queryOne("SHOW client_encoding", 'text');
        }

        return false;
    }

    /**
     * There is no charset per table on PostgreSQL
     */
    public function getTablesCharset(): ?array
    {
        $charset = $this->getDatabaseCharset();

        return $charset && !PEAR::isError($charset) ? ['charset' => $charset, 'collation' => null] : null;
    }

    public function getTableOptions(): array
    {
        return [];
    }

    /**
     * PostgreSQL converts the text to the charset of the client, which is then always
     * expected to be the one of the database
     */
    public function getConfigurationValue($force = true)
    {
        if (!$force && !empty($GLOBALS['_MAX']['CONF']['databaseCharset']['clientCharset'])) {
            return $GLOBALS['_MAX']['CONF']['databaseCharset']['clientCharset'];
        }

        return $this->getDatabaseCharset();
    }

    protected function getCandidateCharsets(): array
    {
        return array_unique([$this->getDatabaseCharset() ?: 'UTF8', 'UTF8', 'LATIN1']);
    }

    protected function getHexExpression(string $column, string $charset): string
    {
        return "encode(convert_to({$column}, '{$charset}'), 'hex')";
    }

    protected function getNonAsciiCondition(string $column): string
    {
        return "{$column} ~ '[^\\x01-\\x7F]'";
    }

    /**
     * A method to set the client charset
     *
     * @param string $charset
     * @return mixed True on success, PEAR_Error otherwise
     */
    public function setClientCharset($charset)
    {
        if (!empty($charset) && $this->oDbh) {
            $pg = $this->oDbh->getConnection();
            if (@pg_set_client_encoding($pg, $charset) == -1) {
                return new PEAR_Error(pg_last_error($pg));
            }
        }

        return true;
    }
}
