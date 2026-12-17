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

// Include required files
require_once MAX_PATH . '/lib/max/Admin/UI/FieldFactory.php';
require_once MAX_PATH . '/lib/max/language/Loader.php';
require_once LIB_PATH . '/Plugin/Component.php';
require_once MAX_PATH . '/www/admin/config.php';
require_once LIB_PATH . '/Admin/Redirect.php';

/**
 * The report plugins that a user can run, and the generation form of
 * each, for the report pages.
 *
 * @package    OpenXAdmin
 * @subpackage Reports
 */
class OA_Admin_Reports_Index
{
    /**
     * @var int|mixed
     */
    public $tabindex = 1;
    /**
     * @var FieldFactory
     */
    public $oFieldFactory;

    /**
     * The constructor method.
     *
     * @return OA_Admin_Reports_Index
     */
    public function __construct()
    {
        $this->oFieldFactory = new FieldFactory();
    }

    /**
     * The reports that the user can run, by category, for
     * reports/index.html.twig.
     *
     * @return list<array{name: string, reports: list<array{id: string, name: string, description: string, export: string}>}>
     */
    public function getReportGroups(): array
    {
        $aGroups = [];
        foreach ($this->_groupReportPlugins($this->_findDisplayableReports()) as $groupName => $aPluginsInGroup) {
            $aReports = [];
            foreach ($aPluginsInGroup as $pluginType => $oPlugin) {
                $aInfo = $oPlugin->info();
                $aReports[] = [
                    'id' => (string) $pluginType,
                    'name' => (string) $aInfo['plugin-name'],
                    'description' => (string) $aInfo['plugin-description'],
                    'export' => (string) ($aInfo['plugin-export'] ?? ''),
                ];
            }
            $aGroups[] = ['name' => (string) $groupName, 'reports' => $aReports];
        }

        return $aGroups;
    }

    /**
     * A report's generation form, for reports/generation.html.twig, or null
     * when the user can't run it.
     *
     * @param string $reportIdentifier The string identifying the report.
     * @param int|string|null $errorCode The error code of the last generation
     *
     * @return array{id: string, name: string, description: string, export: string, error: string, fields: list<array>}|null
     */
    public function getReportForm($reportIdentifier, $errorCode = null): ?array
    {
        $oPlugin = $this->_findDisplayableReports()[$reportIdentifier] ?? null;
        if (null === $oPlugin) {
            return null;
        }

        $aInfo = $oPlugin->info();
        $aFields = [];
        foreach ((array) ($aInfo['plugin-import'] ?? []) as $key => $aParameters) {
            $oField = $this->oFieldFactory->newField($aParameters['type']);
            $oField->_name = $key;
            if (isset($aParameters['default'])) {
                $oField->setValue($aParameters['default']);
            }
            $oField->setValueFromArray($aParameters);
            if (isset($aParameters['field_selection_names']) && property_exists($oField, '_fieldSelectionNames')) {
                $oField->_fieldSelectionNames = $aParameters['field_selection_names'];
            }
            if (isset($aParameters['size']) && property_exists($oField, '_size')) {
                $oField->_size = $aParameters['size'];
            }
            if (isset($aParameters['filter'])) {
                $oField->setFilter($aParameters['filter']);
            }
            $oField->_tabIndex = $this->tabindex;
            $aField = $oField->present();
            // The reports title the advertiser and website choice "Limitations",
            // a string that now names the delivery rules
            $title = 'scope' === $aField['kind'] ? $GLOBALS['strReportScope'] : (string) $aParameters['title'];
            $aFields[] = ['key' => (string) $key, 'title' => $title] + $aField;
            $this->tabindex = $oField->_tabIndex;
        }

        return [
            'id' => (string) $reportIdentifier,
            'name' => (string) $aInfo['plugin-name'],
            'description' => (string) $aInfo['plugin-description'],
            'export' => (string) ($aInfo['plugin-export'] ?? ''),
            'error' => empty($errorCode) ? '' : (string) $oPlugin->getErrorMessage($errorCode),
            'fields' => $aFields,
        ];
    }

    /**
     * A private method to find all report plugins with can be executed
     * by the current user.
     *
     * @access private
     * @return array An array of all the plugins that the user has
     *               access to excute, indexed by the plugin type.
     */
    public function _findDisplayableReports()
    {
        $aDisplayablePlugins = [];
        // Get all the report plugins.
        $aPlugins = OX_Component::getComponents('reports');
        // Check the user's authorization level
        foreach ($aPlugins as $pluginType => $oPlugin) {
            if (!$oPlugin->isAllowedToExecute()) {
                continue;
            }
            $aDisplayablePlugins[$pluginType] = $oPlugin;
        }
        return $aDisplayablePlugins;
    }

    /**
     * A private method to group an array of report plugins according
     * to their category information.
     *
     * @access private
     * @param array $aPlugins An array of plugins that the user has
     *               access to excute, indexed by the plugin type.
     * @return array An array of all the plugins that the user has
     *               access to excute, indexed by category, then plugin
     *               type.
     */
    public function _groupReportPlugins($aPlugins)
    {
        $aGroupedPlugins = [];
        foreach ($aPlugins as $pluginType => $oPlugin) {
            $aInfo = $oPlugin->info();
            $groupName = $aInfo['plugin-category-name'];
            $aGroupedPlugins[$groupName][$pluginType] = $oPlugin;
        }
        return $aGroupedPlugins;
    }
}
