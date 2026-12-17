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

/**
 * Ajax demo: a page asking demoAjax-data.php for JSON, with fetch()
 */

require_once '../../../../init.php';
require_once '../../config.php';

OA_Permission::enforceAccount(OA_ACCOUNT_ADMIN);

\RV\Admin\UI\Layout::showHeader('demo-ajax-home');

(new \RV\Admin\Template('@demoAjax/demoAjax.html.twig'))->display();

\RV\Admin\UI\Layout::showFooter();
