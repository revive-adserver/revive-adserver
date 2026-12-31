<?php

require_once MAX_PATH . '/lib/OA/Upgrade/Migration.php';

class Migration_631 extends Migration
{
    public function __construct()
    {
        $this->aTaskList_constructive[] = 'beforeAddField__zones__ext_zonetype';
        $this->aTaskList_constructive[] = 'afterAddField__zones__ext_zonetype';

        $this->aObjectMap['zones']['ext_zonetype'] = ['fromTable' => 'zones', 'fromField' => 'ext_zonetype'];
    }

    public function beforeAddField__zones__ext_zonetype()
    {
        return $this->beforeAddField('zones', 'ext_zonetype');
    }

    public function afterAddField__zones__ext_zonetype()
    {
        return $this->afterAddField('zones', 'ext_zonetype') && $this->migrateVideoZones();
    }

    /**
     * The video zones are now part of the video plugin
     */
    private function migrateVideoZones(): bool
    {
        $table = $this->oDBH->quoteIdentifier($this->getPrefix() . 'zones', true);

        foreach ([
            6 => 'zoneTypes:vastInlineBannerTypeHtml:inline',
            7 => 'zoneTypes:vastOverlayBannerTypeHtml:overlay',
        ] as $delivery => $type) {
            $result = $this->oDBH->exec("UPDATE {$table} SET ext_zonetype = '{$type}' WHERE delivery = {$delivery}");
            if (PEAR::isError($result)) {
                return $this->_logErrorAndReturnFalse('Error migrating the video zones: ' . $result->getUserInfo());
            }
        }

        return true;
    }
}
