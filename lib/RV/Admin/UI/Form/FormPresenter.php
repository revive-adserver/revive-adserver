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

namespace RV\Admin\UI\Form;

/**
 * Turns an HTML_QuickForm based admin form into what a template engine needs
 * to render it. Which presenter is used depends on the template the form is
 * assigned to: see FormPresenterFactory.
 */
interface FormPresenter
{
    /**
     * @return array<string, mixed> The form data for the template
     */
    public function present(\OA_Admin_UI_Component_Form $form): array;
}
