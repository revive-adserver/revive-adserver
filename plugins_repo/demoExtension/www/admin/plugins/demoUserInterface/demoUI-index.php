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

\RV\Admin\UI\Layout::showHeader('demo-menu-i');

(new \RV\Admin\Template('@demoUserInterface/demoUI.html.twig'))
    ->assign('message', 'User Interface Demonstration')
    ->display();

\RV\Admin\UI\Layout::showFooter();
