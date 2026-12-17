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

require_once MAX_PATH . '/lib/OA/Admin/UI/component/Form.php';
require_once 'BaseForm.php';

/**
 * @package OX_Admin_UI
 * @subpackage Install
 */
class OX_Admin_UI_Install_DbForm extends OX_Admin_UI_Install_BaseForm
{
    private $aDbTypes;
    private $aTableTypes;


    /**
     * Builds Database details form.
     * @param OX_Translation $oTranslation  instance
     * @param string action name to post form
     * @param array $supportedDbTypes
     * @param array $supportedTableTypes
     * @param boolean $isUpgrade indicates if that's install or upgrade
     * @param boolean $hasTimezoneError indicates if timezone error during upgrade should be shown
     */
    public function __construct($oTranslation, $action, $supportedDbTypes, $supportedTableTypes, $isUpgrade, $hasTimezoneError = false)
    {
        parent::__construct('install-db-form', 'POST', $_SERVER['SCRIPT_NAME'], null, $oTranslation);
        $this->aDbTypes = $supportedDbTypes;
        $this->aTableTypes = $supportedTableTypes;

        $this->addElement('hidden', 'action', $action);

        if ($hasTimezoneError) {
            $this->buildTimezoneSection();
        }

        if ($isUpgrade) {
            $this->buildUpgradeDbViewSection();
        } else {
            $this->buildMainDbSection();
            $this->buildAdditionalDbSection();
        }

        $this->addElement('controls', 'form-controls');
        $this->addElement('submit', 'save', $GLOBALS['strBtnContinue']);
    }


    protected function buildMainDbSection()
    {
        $this->addElement('hidden', 'moreFieldsShown', 0, ['id' => 'moreFieldsShown']);

        //build form
        $this->addElement('header', 'h_db_main', $GLOBALS['strDatabaseSettings']);
        $this->addElement('select', 'dbType', $GLOBALS['strDbType'], $this->aDbTypes, ['class' => 'small', 'id' => 'dbType']);
        $this->addElement('text', 'dbHost', $GLOBALS['strDbHost'], ['class' => 'medium', 'id' => 'dbHost']);
        $this->addElement('text', 'dbName', $GLOBALS['strDbName'], ['class' => 'medium', 'id' => 'dbName', 'suffix' => ' ' . $GLOBALS['strDbNameHint']]);
        $this->addElement('text', 'dbUser', $GLOBALS['strDbUser'], ['class' => 'medium', 'id' => 'dbUser', 'autocomplete' => 'off']);
        $this->addElement('password', 'dbPassword', $GLOBALS['strDbPassword'], ['class' => 'medium', 'id' => 'dbPassword', 'autocomplete' => 'off']);

        $this->addElement('static', 'moreFields', '<a href="#" id="showMoreFields">' . $GLOBALS['strDbSeeMoreFields'] . '</a>');

        //Form validation rules: the host only without a socket, see validate()
        $this->addRequiredRule('dbHost', $GLOBALS['strDbHost']);
        $this->addRequiredRule('dbName', $GLOBALS['strDbName']);
        $this->addRequiredRule('dbUser', $GLOBALS['strDbUser']);
    }


    protected function buildAdditionalDbSection()
    {
        //build form
        $this->addElement('header', 'h_db_add', $GLOBALS['strAdvancedSettings']);

        $this->addElement('advcheckbox', 'dbLocal', null, $GLOBALS['strDbLocal'], ['id' => 'dbLocal'], [0, 1]);

        // What the socket and port are depends on the database: the installer
        // shows the hint of the type selected (data-rv-db-hint)
        $this->addElement('text', 'dbSocket', $GLOBALS['strDbSocket'], [
            'class' => 'medium',
            'id' => 'dbSocket',
            'data-rv-db-placeholder' => json_encode(['mysqli' => '/var/run/mysqld/mysqld.sock', 'pgsql' => '/var/run/postgresql']),
            'suffix' => ' ' . $this->dbHint('mysqli', $GLOBALS['strDbSocketHintMysql']) . $this->dbHint('pgsql', $GLOBALS['strDbSocketHintPgsql']),
        ]);
        $this->addElement('text', 'dbPort', $GLOBALS['strDbPort'], [
            'class' => 'small',
            'id' => 'dbPort',
            'suffix' => ' ' . $this->dbHint('pgsql', $GLOBALS['strDbPortHintPgsql'], true),
        ]);

        //db/table types
        $this->addElement('select', 'dbTableType', $GLOBALS['strTablesType'], $this->aTableTypes, ['class' => 'small', 'id' => 'dbTableType']);
        $this->addElement('text', 'dbTablePrefix', $GLOBALS['strTablesPrefix'], ['class' => 'small', 'id' => 'dbTablePrefix']);


        $this->addDecorator('h_db_add', 'tag', ['tag' => 'div',
            'attributes' => ['id' => 'moreFields', 'class' => 'hide']]);

        //validation rules: which ones apply depends on the type and on the
        //socket, see validate()
        $this->addRequiredRule('dbSocket', $GLOBALS['strDbSocket']);
        $this->addRequiredRule('dbPort', $GLOBALS['strDbPort']);
    }

    /**
     * The host, socket and port are required depending on what was posted:
     * the host without a socket, the socket with one, the port unless MySQL
     * uses a socket (PostgreSQL needs it for the name of the socket file).
     * The browser checks them all, but only while they are enabled, as
     * rv-admin-install.js does following the same logic.
     */
    public function validate()
    {
        if ($this->isSubmitted()) {
            $useSocket = $this->getSubmitValue('dbLocal') == 1;
            $isMysql = $this->getSubmitValue('dbType') != 'pgsql';
            foreach (['dbHost' => !$useSocket, 'dbSocket' => $useSocket, 'dbPort' => !$useSocket || !$isMysql] as $name => $isRequired) {
                if (!$isRequired) {
                    unset($this->_rules[$name]);
                    $this->_required = array_values(array_diff($this->_required, [$name]));
                }
            }
        }

        return parent::validate();
    }

    /**
     * A hint for one database type: rv-admin-install.js shows the one(s) of
     * the type selected, and those for sockets only while a socket is used.
     */
    private function dbHint(string $dbType, string $text, bool $socketOnly = false): string
    {
        return '<span data-rv-db-hint="' . $dbType . '"' . ($socketOnly ? ' data-rv-db-hint-socket' : '') . ' hidden>'
            . htmlspecialchars($text) . '</span>';
    }


    protected function buildUpgradeDbViewSection()
    {
        //build form
        $this->addElement('header', 'h_db_main_view', $GLOBALS['strDatabaseSettings']);
        $this->addElement(
            'static',
            'detectedVersion',
            $GLOBALS['strDetectedVersion'],
            null,
            ['class' => 'medium', 'id' => 'dbName'],
        );
        $this->addElement(
            'static',
            'dbName',
            $GLOBALS['strDbName'],
            null,
            ['class' => 'medium', 'id' => 'dbName'],
        );
        $this->addElement(
            'static',
            'dbHost',
            $GLOBALS['strDbHost'],
            null,
            ['class' => 'medium', 'id' => 'dbHost'],
        );

        $this->addDecorator('h_db_main_view', 'tag', ['tag' => 'div',
            'attributes' => ['class' => 'formView']]);
    }


    protected function buildTimeZoneSection()
    {
        $warningMessage = $this->oTranslation->translate('DbTimeZoneWarning', ['http://www.openx.org/en/docs/2.8/adminguide/Upgrade+Time+Zones']);
        $this->addElement('header', 'h_timezone', $GLOBALS['strTimezone']);
        $this->addElement('static', 'timezoneWarning', null, '<div class="alert alert-warning alert-soft block" role="alert">' . $warningMessage . '</div>');
        $this->addElement('advcheckbox', 'noTzAlert', null, $GLOBALS['strDbTimeZoneNoWarnings'], null, [0, 1]);
    }


    /**
     * Generates database configuration details array. The structure is the following
     * and  it reflects $oUpgrader->aDsn structure.
     *
     *  $aDatabase['database']['type']
     *  $aDatabase['database']['localsocket']
     *  $aDatabase['database']['socket']
     *  $aDatabase['database']['host']
     *  $aDatabase['database']['port']
     *  $aDatabase['database']['username']
     *  $aDatabase['database']['password']
     *  $aDatabase['database']['name']
     *  $aDatabase['table']['type']
     *  $aDatabase['table']['prefix']
     *
     * @return array populated $aDatabase array
     */
    public function populateDbConfig()
    {
        $aFields = $this->exportValues();
        $aConfig = [];
        $aDatabase['database']['type'] = $aFields['dbType'];
        $aDatabase['database']['localsocket'] = $aFields['dbLocal'];
        $aDatabase['database']['socket'] = $aFields['dbSocket'];
        $aDatabase['database']['host'] = $aFields['dbHost'];
        $aDatabase['database']['port'] = $aFields['dbPort'];
        $aDatabase['database']['username'] = $aFields['dbUser'];
        $aDatabase['database']['password'] = $aFields['dbPassword'];
        $aDatabase['database']['name'] = $aFields['dbName'];
        $aDatabase['table']['type'] = $aFields['dbTableType'];
        $aDatabase['table']['prefix'] = $aFields['dbTablePrefix'];

        $aDatabase['noTzAlert'] = $aFields['noTzAlert'];

        return $aDatabase;
    }


    /**
     * Populates form with values obtained from $oUpgrader->aDsn database config
     * @param $aDbConfig $oUpgrader->aDsn data
     */
    public function populateForm($aDbConfig)
    {
        $aFields = [];
        $aFields['dbName'] = $aDbConfig['database']['name'];
        $aFields['dbUser'] = $aDbConfig['database']['username'];
        $aFields['dbHost'] = $aDbConfig['database']['host'];
        $aFields['dbType'] = $aDbConfig['database']['type'];
        $aFields['dbPort'] = $aDbConfig['database']['port'];
        $aFields['dbLocal'] = $aDbConfig['database']['localsocket']
            || $aDbConfig['database']['protocol'] == 'unix';
        $aFields['dbSocket'] = $aDbConfig['database']['socket'];
        $aFields['dbTableType'] = $aDbConfig['table']['type'];
        $aFields['dbTablePrefix'] = $aDbConfig['table']['prefix'];
        $aFields['moreFieldsShown'] = false;
        $aFields['noTzAlert'] = $aDbConfig['noTzAlert'];

        $aFields['detectedVersion'] = $aDbConfig['detectedVersion'];

        $this->setDefaults($aFields);
    }
}
