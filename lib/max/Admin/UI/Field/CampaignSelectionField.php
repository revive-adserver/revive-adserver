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

require_once MAX_PATH . '/lib/max/Admin/UI/Field.php';
require_once MAX_PATH . '/lib/max/Admin_DA.php';
require_once MAX_PATH . '/lib/max/other/common.php';

class Admin_UI_CampaignSelectionField extends Admin_UI_Field
{
    /**
     * The campaigns the account can see, sorted by name.
     *
     * @return array<int|string, string> Campaign names by id
     */
    private function getCampaigns(): array
    {
        $aParams = [];
        if (OA_Permission::isAccount(OA_ACCOUNT_MANAGER)) {
            $aParams['agency_id'] = OA_Permission::getEntityId();
        } elseif (OA_Permission::isAccount(OA_ACCOUNT_ADVERTISER)) {
            $aParams['advertiser_id'] = OA_Permission::getEntityId();
        } elseif (OA_Permission::isAccount(OA_ACCOUNT_TRAFFICKER)) {
            $aParams['publisher_id'] = OA_Permission::getEntityId();
        }
        $aParams += $this->coreParams;
        $aPlacements = Admin_DA::getPlacements($aParams, true);
        $aPlacements = $this->multiSort($aPlacements, "name", true);

        $aCampaigns = [];
        foreach ($aPlacements as $aPlacement) {
            $aCampaigns[$aPlacement['placement_id']] = MAX_getPlacementName($aPlacement);
        }

        return $aCampaigns;
    }

    public function present(): array
    {
        return [
            'kind' => 'select',
            'name' => $this->_name,
            'options' => $this->getCampaigns(),
            'value' => (string) $this->getValue(),
        ];
    }

    public function display()
    {
        echo "
        <select name='{$this->_name}' tabindex='" . ($this->_tabIndex++) . "'>";
        foreach ($this->getCampaigns() as $id => $name) {
            $selected = $id == $this->getValue() ? " selected='selected'" : '';
            echo "
            <option value='$id'$selected>" . htmlspecialchars($name) . "</option>";
        }
        echo "
        </select>";
    }
}
