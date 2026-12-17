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

require_once MAX_PATH . '/lib/Max.php';
require_once MAX_PATH . '/lib/max/Dal/Inventory/Trackers.php';

require_once MAX_PATH . '/lib/OA/ServiceLocator.php';

require_once OX_PATH . '/lib/OX.php';
require_once LIB_PATH . '/Admin/Redirect.php';



/**
 * The append codes of a tracker (tracker-append.php): the list of codes is
 * edited in the form, each change posted back, until saved.
 *
 * @package    Max
 */
class MAX_Admin_Inventory_TrackerAppend
{
    /** @var MAX_Dal_Inventory_Trackers */
    public $_dal;

    public $advertiser_id;
    public $tracker_id;
    public $codes;
    public $showReminder = false;

    /**
     * PHP5-style constructor
     */
    public function __construct()
    {
        $this->_useDefaultDal();

        $this->advertiser_id = MAX_getValue('clientid', 0);
        $this->tracker_id = MAX_getValue('trackerid', 0);
    }

    public function _useDefaultDal()
    {
        $oServiceLocator = OA_ServiceLocator::instance();
        $dal = &$oServiceLocator->get('MAX_Dal_Inventory_Trackers');
        if (!$dal) {
            $dal = new MAX_Dal_Inventory_Trackers();
        }
        $this->_dal = &$dal;
    }

    public function getPausedCodes()
    {
        $paused = [];
        foreach ($this->codes ?: [] as $k => $v) {
            if ($v['paused']) {
                $paused[] = $k;
            }
        }

        return implode(',', $paused);
    }

    public function handlePost($vars)
    {
        $codes = [];

        if (isset($vars['tag']) && is_array($vars['tag'])) {
            foreach ($vars['tag'] as $k => $v) {
                $codes[$k] = ['tagcode' => stripslashes($v), 'paused' => false];
                $codes[$k]['autotrack'] = isset($vars['autotrack'][$k]);
            }
        }

        if (isset($vars['t_paused'])) {
            foreach (explode(',', $vars['t_paused']) as $k) {
                if (isset($codes[$k])) {
                    $codes[$k]['paused'] = true;
                }
            }
        }

        // The row buttons of the Twig template send "<action>:<id>"
        if (isset($vars['t_button']) && str_contains((string) $vars['t_button'], ':')) {
            [$vars['t_action'], $vars['t_id']] = explode(':', (string) $vars['t_button'], 2);
        }

        if (isset($vars['t_action'])) {
            switch ($vars['t_action']) {
                case 'new':
                    $codes[] = ['tagcode' => '', 'paused' => false];
                    break;

                case 'del':
                    if (isset($vars['t_id']) && isset($codes[$vars['t_id']])) {
                        unset($codes[$vars['t_id']]);
                    }
                    break;

                case 'up':
                    if (isset($vars['t_id']) && isset($codes[$vars['t_id']]) && isset($codes[$vars['t_id'] - 1])) {
                        $tmp = $codes[$vars['t_id']];
                        $codes[$vars['t_id']] = $codes[$vars['t_id'] - 1];
                        $codes[$vars['t_id'] - 1] = $tmp;
                    }
                    break;

                case 'down':
                    if (isset($vars['t_id']) && isset($codes[$vars['t_id']]) && isset($codes[$vars['t_id'] + 1])) {
                        $tmp = $codes[$vars['t_id']];
                        $codes[$vars['t_id']] = $codes[$vars['t_id'] + 1];
                        $codes[$vars['t_id'] + 1] = $tmp;
                    }
                    break;

                case 'pause':
                case 'restart':
                    if (isset($vars['t_id']) && isset($codes[$vars['t_id']])) {
                        $codes[$vars['t_id']]['paused'] = $vars['t_action'] == 'pause';
                    }
                    break;
            }
        }

        if (isset($vars['save'])) {
            $this->_dal->setAppendCodes($this->tracker_id, $codes);

            // Queue confirmation message
            $doTrackers = OA_Dal::factoryDO('trackers');
            $doTrackers->get($this->tracker_id);

            $translation = new OX_Translation();
            $translated_message = $translation->translate($GLOBALS['strTrackerAppendHasBeenUpdated'], [
                MAX::constructURL(MAX_URL_ADMIN, "tracker-edit.php?clientid=" . $this->advertiser_id . "&trackerid=" . $this->tracker_id),
                htmlspecialchars($doTrackers->trackername),
            ]);
            OA_Admin_UI::queueMessage($translated_message, 'local', 'confirm', 0);

            OX_Admin_Redirect::redirect("tracker-append.php?clientid={$this->advertiser_id}&trackerid={$this->tracker_id}");
        } else {
            $this->codes = $codes;
            $this->showReminder = true;
        }
    }

    public function handleGet()
    {
        $this->codes ??= $this->_dal->getAppendCodes($this->tracker_id);
    }

    public function display()
    {
        $codes = [];
        foreach (is_array($this->codes) ? array_values($this->codes) : [] as $k => $v) {
            $codes[] = [
                'id' => $k,
                'tagcode' => $v['tagcode'] ?? '',
                'paused' => !empty($v['paused']),
                'autotrack' => !empty($v['autotrack']),
                'move_up' => $k > 0,
                'move_down' => $k < count($this->codes) - 1,
            ];
        }

        $oTpl = new \RV\Admin\Template('tracker-append.html.twig');
        $oTpl->assign([
            'clientid' => $this->advertiser_id,
            'trackerid' => $this->tracker_id,
            'token' => phpAds_SessionGetToken(),
            'codes' => $codes,
            // By position, as the codes are numbered again
            'pausedCodes' => implode(',', array_keys(array_filter(array_column($codes, 'paused')))),
            'showReminder' => $this->showReminder,
        ]);
        $oTpl->display();
    }
}
