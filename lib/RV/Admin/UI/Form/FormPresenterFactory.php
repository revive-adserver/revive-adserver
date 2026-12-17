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

use RV\Admin\Template;

/**
 * Picks the form presenter for the kind of template a form is rendered with:
 * Twig templates (RV\Admin\Template) get the TwigFormPresenter, legacy Smarty
 * templates (OA_Admin_Template) keep the array they have always received.
 *
 * Pages should not need to care: they call assignForm() on whichever
 * template they use, and the template asks this factory for its presenter.
 */
final class FormPresenterFactory
{
    public static function forTemplate(object $template): FormPresenter
    {
        return match (true) {
            $template instanceof Template => new TwigFormPresenter(),
            $template instanceof \OA_Admin_Template => new LegacyFormPresenter(),
            default => throw new \InvalidArgumentException('No form presenter for templates of class ' . $template::class),
        };
    }
}
