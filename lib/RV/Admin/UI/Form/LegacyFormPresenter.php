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
 * Presenter for Smarty templates (OA_Admin_Template): the array that
 * lib/templates/admin/form/form.html has always been given.
 */
final class LegacyFormPresenter implements FormPresenter
{
    public function present(\OA_Admin_UI_Component_Form $form): array
    {
        return $form->serialize();
    }
}
