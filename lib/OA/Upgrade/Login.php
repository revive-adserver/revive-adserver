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

require_once MAX_PATH . '/lib/OA/Auth.php';

/**
 * A class to deal with login and auto-login features during install/upgrade
 */
class OA_Upgrade_Login
{
    public const SESSION_PASSWORD_HASH = 'password_hash';

    private static ?string $failureMessage = null;

    /**
     * Check administrator login during the upgrade steps
     *
     * @return boolean True if login succeded
     */
    public static function checkLogin()
    {
        // Clean up session
        phpAds_clearSession();

        // Detection needs to happen every time to make sure that database parameters are
        $oUpgrader = new OA_Upgrade();
        $openadsDetected = $oUpgrader->detectOpenads(true) ||
            $oUpgrader->existing_installation_status == OA_STATUS_CURRENT_VERSION;

        // Sequentially check, to avoid useless work
        if (!$openadsDetected) {
            if (!($panDetected = $oUpgrader->detectPAN(true))) {
                if (!($maxDetected = $oUpgrader->detectMAX(true))) {
                    if (!($max01Detected = $oUpgrader->detectMAX01(true))) {
                        // No upgrade-able version detected, return
                        return false;
                    }
                }
            }
        }

        phpAds_SessionStart();

        self::readSession($panDetected);

        $oPlugin = new Plugins_Authentication();

        $hasMd5Password = !$openadsDetected || version_compare($oUpgrader->versionInitialApplication, '5.4.0-beta-rc4', '<');

        if ($oPlugin->suppliedCredentials()) {
            // The new Users, Account, Permissions & Preference feature was introduced in OpenX 2.5.46-dev
            $newLogin = $openadsDetected && version_compare($oUpgrader->versionInitialApplication, '2.5.46-dev', '>=');

            if ($newLogin) {
                self::_checkLoginNew($hasMd5Password);
            } elseif ($openadsDetected || $maxDetected) {
                self::_checkLoginOld('preference', true);
            } elseif ($max01Detected) {
                self::_checkLoginOld('config', true);
            } elseif ($panDetected) {
                self::_checkLoginOld('config', false);
            } else {
                return false;
            }
        }

        if ($hasMd5Password && empty($GLOBALS['session'][self::SESSION_PASSWORD_HASH])) {
            return false;
        }

        return OA_Permission::isAccount(OA_ACCOUNT_ADMIN) || OA_Permission::isUserLinkedToAdmin();
    }

    /**
     * The message explaining why the last login failed
     */
    public static function getFailureMessage(): string
    {
        return self::$failureMessage ?? $GLOBALS['strUsernameOrPasswordWrong'];
    }

    /**
     * Rebuild the authenticated administrator session after upgrading the database.
     */
    public static function upgradeSession(): bool
    {
        if (!OA_Auth::isLoggedIn() || empty($_COOKIE['sessionID'])) {
            return false;
        }

        $user = OA_Permission::getCurrentUser();
        $doUser = OA_Dal::factoryDO('users');
        if ($user->aUser['user_id'] == -1 && OA_Permission::isAccount(OA_ACCOUNT_ADMIN) && !empty($user->aUser['username'])) {
            // PAN and early Openads versions authenticate before the users table exists.
            $doUser->username = strtolower($user->aUser['username']);
        } elseif ($user->aUser['user_id'] > 0) {
            $doUser->user_id = $user->aUser['user_id'];
        } else {
            return false;
        }

        $doUser->find();
        if (!$doUser->fetch()) {
            return false;
        }

        $data = OA_Auth::getSessionData($doUser);
        if (empty($data['user']->aUser['is_admin'])) {
            return false;
        }

        if (!empty($GLOBALS['session'][self::SESSION_PASSWORD_HASH])) {
            $doUser->password = $GLOBALS['session'][self::SESSION_PASSWORD_HASH];
            if (!$doUser->update()) {
                return false;
            }
            unset($GLOBALS['session'][self::SESSION_PASSWORD_HASH]);
        }

        phpAds_SessionDataRegister($data);
        phpAds_SessionRegenerateId();

        return true;
    }

    public static function autoLogin()
    {
        $oPlugin = OA_Auth::staticGetAuthPlugin();

        phpAds_SessionStart();

        // No auto-login if auth is external
        if (empty($oPlugin) || ($oPlugin::class != 'Plugins_Authentication')) {
            phpAds_SessionDataDestroy();
            return;
        }

        $adminAccountId = OA_Dal_ApplicationVariables::get('admin_account_id');
        if (isset($adminAccountId)) {
            // Fetch the user linked to the admin account
            $doUser = OA_Dal::factoryDO('users');
            $doAUA = OA_Dal::factoryDO('account_user_assoc');
            $doAUA->account_id = $adminAccountId;
            $doUser->joinAdd($doAUA);
            $doUser->find();
            if ($doUser->fetch()) {
                phpAds_SessionRegenerateId();
                phpAds_SessionDataRegister(OA_Auth::getSessionData($doUser));
                phpAds_SessionDataStore();
            }
        }
    }

    private static function _checkLoginNew(bool $allowMd5)
    {
        $oPlugin = new Plugins_Authentication();

        $aCredentials = $oPlugin->_getCredentials(false);

        if (!PEAR::isError($aCredentials)) {
            phpAds_SessionRegenerateId();

            $doUser = $oPlugin->checkPassword($aCredentials['username'], $aCredentials['password'], $allowMd5);
            self::$failureMessage = $oPlugin->getFailureMessage($GLOBALS['strUsernameOrPasswordWrong']);

            if ($doUser) {
                $aSession = OA_Auth::getSessionData($doUser);

                if ($doUser->isResetRequired()) {
                    // Store password hash for later
                    $aSession[self::SESSION_PASSWORD_HASH] = $oPlugin->getPasswordHash($aCredentials['password']);
                }

                phpAds_SessionDataRegister($aSession);
            }
        }

        phpAds_SessionDataStore();
    }

    private static function _checkLoginOld($tableName, $agencySupport)
    {
        if (!isset($_COOKIE['sessionID'])) {
            return new PEAR_Error($GLOBALS['strEnableCookies']);
        }

        $prefix = $GLOBALS['_MAX']['CONF']['table']['prefix'];

        $oDbh = OA_DB::singleton();
        if (!PEAR::isError($oDbh)) {
            $tblPreferences = $oDbh->quoteIdentifier($prefix . $tableName, true);

            $query = "SELECT admin, admin_pw FROM {$tblPreferences}";

            if ($agencySupport) {
                $query .= " WHERE agencyid = 0";
            }
            $aPref = $oDbh->queryRow($query, null, MDB2_FETCHMODE_ASSOC);

            if (is_array($aPref)) {
                $oPlugin = OA_Auth::staticGetAuthPlugin('internal');
                $aCredentials = $oPlugin->_getCredentials(false);

                if (!PEAR::isError($aCredentials)) {
                    phpAds_SessionRegenerateId();

                    if (
                        strtolower($aPref['admin']) == strtolower($aCredentials['username']) &&
                        $aPref['admin_pw'] == md5($aCredentials['password'])
                    ) {
                        /** @var DataObjects_Users $doUser */
                        $doUser = OA_Dal::factoryDO('users');
                        $doUser->user_id = -1;
                        $doUser->username = $aPref['admin'];

                        $aSession = OA_Auth::getSessionData($doUser, true);
                        $aSession['user']->aAccount['account_type'] = OA_ACCOUNT_ADMIN;

                        // Store password hash for later
                        $aSession[self::SESSION_PASSWORD_HASH] = $oPlugin->getPasswordHash($aCredentials['password']);

                        phpAds_SessionDataRegister($aSession);
                    }
                }
            }

            // Openads for PostgreSQL 2.0 session.last_used field is a
            // timestamp with timezone, which gives troubles reading back
            // session data if TZ offset is > 0
            if ($tableName == 'config' && $oDbh->dbsyntax == 'pgsql') {
                // Make sure that session time is loaded as UTC
                $oDbh->exec("SET TIMEZONE TO 'UTC'");
                phpAds_SessionDataStore();
                $oDbh->exec("SET TIMEZONE TO DEFAULT");
                return;
            }

            phpAds_SessionDataStore();
        }
    }

    private static function readSession($panDetected)
    {
        // Openads for PostgreSQL 2.0 session.last_used field is a
        // timestamp with timezone, which gives troubles reading back
        // session data if TZ offset is > 0
        if ($panDetected) {
            $oDbh = OA_DB::singleton();
            if (!PEAR::isError($oDbh)) {
                if ($oDbh->dbsyntax == 'pgsql') {
                    // Make sure that session time is loaded as UTC
                    $oDbh->exec("SET TIMEZONE TO 'UTC'");
                    phpAds_SessionDataFetch();
                    $oDbh->exec("SET TIMEZONE TO DEFAULT");
                    return;
                }
            }
        }

        phpAds_SessionDataFetch();
    }
}
