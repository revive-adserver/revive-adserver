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

namespace RV\Admin\Install;

use RV\Admin\Template;
use RV\Admin\UI\Layout;

require_once MAX_PATH . '/lib/OX/Admin/UI/Install/InstallController.php';
require_once MAX_PATH . '/lib/OX/Admin/UI/Controller/Request.php';

/**
 * The installation and upgrade wizard of install.php: the controller's
 * step, drawn by its template (lib/templates/twig/install/*-step.html.twig)
 * in the installer layout.
 */
final class WebInstaller
{
    public function run(): void
    {
        $oController = new \OX_Admin_UI_Install_InstallController();

        ob_start();
        $oController->process(new \OX_Admin_UI_Controller_Request());
        $actionContent = ob_get_clean();

        $view = $oController->hasViewScript() ? $this->createView($oController) : null;

        if ($oController->hasLayout()) {
            Layout::showHeader('install', $oController->getModelProperty('pageHeader'), false, false);
        }
        $view?->display();
        echo $actionContent;
        if ($oController->hasLayout()) {
            Layout::showFooter();
            // Do not remove. This is a marker that AJAX response parsers look for to
            // determine whether the response did not redirect to the installer.
            echo '<!-- install -->';
        }
    }

    private function createView(\OX_Admin_UI_Install_InstallController $oController): Template
    {
        $view = new Template('install/' . $oController->getAction() . '-step.html.twig');
        $oController->assignModelToView($view);

        $form = $view->getTemplateVars('form');
        if ($form instanceof \OA_Admin_UI_Component_Form) {
            $view->assignForm('form', $form);
        }

        $oWizard = $view->getTemplateVars('oWizard');
        if ($oWizard instanceof \OX_Admin_UI_Wizard) {
            $view->assign('steps', WizardSteps::build($oWizard->getSteps(), $oWizard->getCurrentStep()));
        }

        return $view;
    }
}
