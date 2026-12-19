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

require_once MAX_PATH . '/lib/OA/Permission.php';

use RV\Auth\AuthContext;

/**
 * A class for managing users.
 *
 * @package    OpenXPermission
 */
class OA_Permission_User
{
    /**
     * @var array
     */
    public $aUser;

    /**
     * @var array
     */
    public $aAccount;

    /**
     * Class constructor
     *
     * @param DataObjects_Users|null $doUsers Null for system process users
     */
    public function __construct(
        $doUsers,
        $skipDatabaseAccess = false,
        public readonly AuthContext $context = AuthContext::UI,
    ) {
        if ($doUsers === null && $this instanceof OA_Permission_SystemUser) {
            return;
        }

        if (!$doUsers instanceof DataObjects_Users) {
            MAX::raiseError('doUser not a DataObjects_Users');
        }

        // Store user information as array
        $this->aUser = $doUsers->toArray();

        // For safety reasons, do not store the password
        unset($this->aUser['password']);

        // Make sure we start with an empty account
        $this->_clearAccountData();

        if (!$skipDatabaseAccess) {
            // Check if the user is linked to the admin account
            $this->aUser['is_admin'] = $this->_isAdmin();
            $this->loadAccountData($this->aUser['default_account_id']);
        } else {
            $this->aUser['is_admin'] = false;
        }

        $this->aUser['unsafe_password'] = $doUsers->hasUnsafePassword();
    }

    public function __unserialize(array $data): void
    {
        $this->aUser = $data['aUser'];
        $this->aAccount = $data['aAccount'];
        $this->context = $data['context'] ?? AuthContext::UI;

        if (defined('phpAds_installing')) {
            // We could be upgrading from a version that doesn't have all the necessary tables
            return;
        }

        $aAccounts[$this->aAccount['account_id']] = true;

        if (!empty($this->aUser['is_admin'])) {
            $adminAccountId = OA_Dal_ApplicationVariables::get('admin_account_id');
            $aAccounts[$adminAccountId] = true;
        }

        $doAUA = OA_Dal::factoryDO('account_user_assoc');
        $doAUA->whereInAdd('account_id', array_keys($aAccounts));
        $doAUA->user_id = $this->aUser['user_id'];

        $doAUA->find();

        while ($doAUA->fetch()) {
            unset($aAccounts[$doAUA->account_id]);
        }

        if (!empty($this->aUser['is_admin']) && isset($aAccounts[$adminAccountId])) {
            $this->aUser['is_admin'] = false;
        }

        OA_Permission::enforceTrue($this->aUser['is_admin'] || !isset($aAccounts[$this->aAccount['account_id']]));
    }

    public function loadAccountData($accountId)
    {
        if (!empty($accountId)) {
            $this->_clearAccountData();

            $doAccount = OA_Dal::factoryDO('accounts');
            $doAccount->account_id = $accountId;
            $doAccount->find();

            if ($doAccount->fetch()) {
                $this->aAccount = $doAccount->toArray() + $this->aAccount;

                if ($this->aAccount['account_type'] != OA_ACCOUNT_ADMIN) {
                    $this->aAccount['entity_id'] = $this->_getEntityId();

                    if (empty($this->aAccount['entity_id'])) {
                        MAX::raiseError("No entity associated with the account");
                    }

                    if ($this->aAccount['account_type'] == OA_ACCOUNT_MANAGER) {
                        $this->aAccount['agency_id'] = $this->aAccount['entity_id'];
                    } else {
                        $this->aAccount['agency_id'] = $this->_getAgencyId();
                    }

                    if (empty($this->aAccount['agency_id'])) {
                        MAX::raiseError("No manager associated with the account");
                        // An empty agency ID means no restriction, as for the admin
                        // account: use one that matches no agency instead
                        $this->aAccount['agency_id'] = -1;
                    }
                }
            } else {
                MAX::raiseError("Could not find the specified account");
            }
        }
    }

    /**
     * A private method to clear the $aAccount array
     *
     */
    public function _clearAccountData()
    {
        $this->aAccount = [
            'account_id' => 0,
            'account_type' => '',
            'entity_id' => 0,
            'agency_id' => 0,
        ];
    }

    /**
     * A private method to retrieve the entity ID for the current account
     *
     * @return mixed The ID as integer on success, false otherwise
     */
    public function _getEntityId()
    {
        $doEntity = $this->_getEntityDO();
        if (!empty($doEntity)) {
            $doEntity->account_id = $this->aAccount['account_id'];
            $doEntity->find();

            if ($doEntity->fetch()) {
                $key = $doEntity->getFirstPrimaryKey();

                return $doEntity->$key;
            }
        }

        return false;
    }

    /**
     * A private method to retrieve the agency ID for the current account
     *
     * @return mixed The ID as integer on success, false otherwise
     */
    public function _getAgencyId()
    {
        $doEntity = $this->_getEntityDO();
        if (!empty($doEntity)) {
            $doEntity->account_id = $this->aAccount['account_id'];
            $doEntity->find();

            if ($doEntity->fetch()) {
                return $doEntity->agencyid;
            }
        }

        return false;
    }

    /**
     * A private method to check if the current user is linked to the admin account
     *
     * @return bool True if the user is linked to the admin account
     */
    public function _isAdmin()
    {
        $doUsers = OA_Dal::factoryDO('users');
        $doUsers->user_id = $this->aUser['user_id'];
        $doAUA = OA_Dal::factoryDO('account_user_assoc');
        $doAUA->account_id = OA_Dal_ApplicationVariables::get('admin_account_id');
        $doUsers->joinAdd($doAUA);
        return (bool) $doUsers->count();
    }

    /**
     * Private factory method to create an entity dataobject based on account type
     *
     * @return DB_DataObjectCommon
     */
    public function &_getEntityDO()
    {
        $doEntity = match ($this->aAccount['account_type']) {
            OA_ACCOUNT_MANAGER => OA_Dal::factoryDO('agency'),
            OA_ACCOUNT_ADVERTISER => OA_Dal::factoryDO('clients'),
            OA_ACCOUNT_TRAFFICKER => OA_Dal::factoryDO('affiliates'),
            default => null,
        };

        return $doEntity;
    }
}
