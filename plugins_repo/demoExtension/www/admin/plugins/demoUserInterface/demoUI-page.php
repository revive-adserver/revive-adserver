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

require_once 'demoUI-common.php';

// The demo pages: the accounts allowed, and the menu item, for submenus their parent's
$aPages = [
    '1' => ['accounts' => [], 'menu' => 'demo-menu-1'],
    '2' => ['accounts' => [OA_ACCOUNT_MANAGER, OA_ACCOUNT_ADMIN], 'menu' => 'demo-menu-2'],
    '3' => ['accounts' => [OA_ACCOUNT_MANAGER], 'menu' => 'demo-menu-3'],
    '4' => ['accounts' => [OA_ACCOUNT_ADMIN], 'menu' => 'demo-menu-4'],
    '4-1' => ['accounts' => [OA_ACCOUNT_ADMIN], 'menu' => 'demo-menu-4', 'submenu' => 'demo-menu-4-1', 'message' => 'Dynamic submenu 4-1'],
    '4-2' => ['accounts' => [OA_ACCOUNT_ADMIN], 'menu' => 'demo-menu-4', 'submenu' => 'demo-menu-4-2', 'message' => 'Dynamic submenu 4-2'],
];

$action = (string) ($_REQUEST['action'] ?? '');
if (!isset($aPages[$action])) {
    require_once LIB_PATH . '/Admin/Redirect.php';
    OX_Admin_Redirect::redirect('plugins/demoUserInterface/demoUI-index.php');
}

$aPage = $aPages[$action];
if ([] !== $aPage['accounts']) {
    OA_Permission::enforceAccount(...$aPage['accounts']);
}

// The message is a plugin setting (message1 to message4), the colour an account preference
$message = $aPage['message'] ?? (string) ($GLOBALS['_MAX']['CONF']['demoUserInterface']['message' . $action[0]] ?? '');
$colour = (string) ($GLOBALS['_MAX']['PREF']['demoUserInterface_demopref_' . OA_Permission::getAccountType(true)] ?? '');

addLeftMenuSubItem('demo-menu-4-1', 'demo submenu 4-1', 'plugins/demoUserInterface/demoUI-page.php?action=4-1');
addLeftMenuSubItem('demo-menu-4-2', 'demo submenu 4-2', 'plugins/demoUserInterface/demoUI-page.php?action=4-2');
if (isset($aPage['submenu'])) {
    setCurrentLeftMenuSubItem($aPage['submenu']);
}

\RV\Admin\UI\Layout::showHeader($aPage['menu']);

(new \RV\Admin\Template('@demoUserInterface/demoUI.html.twig'))
    ->assign([
        'message' => $message,
        // Only a hex colour makes it into the page's style
        'colour' => preg_match('/^#[0-9a-f]{3}(?:[0-9a-f]{3})?$/iD', $colour) ? $colour : null,
    ])
    ->display();

\RV\Admin\UI\Layout::showFooter();
