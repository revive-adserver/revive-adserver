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

// Require the initialisation file
require_once '../../init.php';

// Required files
require_once MAX_PATH . '/lib/OA/Dal.php';
require_once MAX_PATH . '/lib/RV/Admin/Languages.php';
require_once MAX_PATH . '/www/admin/config.php';
require_once MAX_PATH . '/www/admin/lib-statistics.inc.php';
require_once MAX_PATH . '/lib/OA/Admin/Menu.php';
require_once MAX_PATH . '/lib/max/other/html.php';
require_once MAX_PATH . '/lib/OA/Admin/UI/component/Form.php';
require_once MAX_PATH . '/lib/OA/Admin/UI/model/InventoryPageHeaderModelBuilder.php';


// Register input variables
phpAds_registerGlobalUnslashed(
    'errormessage',
    'agencyid',
    'name',
    'contact',
    'email',
    'submit',
    'logout_url',
);

// Security check
OA_Permission::enforceAccount(OA_ACCOUNT_ADMIN);
OA_Permission::enforceAccessToObject('agency', $agencyid, true);


/*-------------------------------------------------------*/
/* Initialise data                                    */
/*-------------------------------------------------------*/
if ($agencyid != '') {
    $doAgency = OA_Dal::staticGetDO('agency', $agencyid);
    // Do not get this information if the page
    // is the result of an error message
    if (!isset($agency)) {
        $doAgency = OA_Dal::factoryDO('agency');
        if ($doAgency->get($agencyid)) {
            $aAgency = $doAgency->toArray();
        }
    }
} elseif (!isset($agency)) {
    // Do not set this information if the page
    // is the result of an error message
    $aAgency['name'] = $GLOBALS['strUntitled'];
    $aAgency['contact'] = '';
    $aAgency['email'] = '';
    $aAgency['logout_url'] = '';
    $aAgency['status'] = OA_ENTITY_STATUS_RUNNING;
}


/*-------------------------------------------------------*/
/* MAIN REQUEST PROCESSING                               */
/*-------------------------------------------------------*/
//build agency form
$agencyForm = buildAgencyForm($aAgency);

if ($agencyForm->validate()) {
    //process submitted values
    processForm($aAgency, $agencyForm);
} else { //either validation failed or form was not submitted, display the form
    displayAgencyEditPage($aAgency, $agencyForm);
}

/*-------------------------------------------------------*/
/* Build form                                            */
/*-------------------------------------------------------*/
function buildAgencyForm($aAgency)
{
    $form = new OA_Admin_UI_Component_Form("agencyform", "POST", $_SERVER['SCRIPT_NAME']);
    $form->forceClientValidation(true);

    $form->addElement('hidden', 'agencyid', $aAgency['agencyid']);
    $form->addElement('header', 'header_basic', $GLOBALS['strBasicInformation']);

    $form->addElement('text', 'name', $GLOBALS['strName']);
    $form->addElement('text', 'contact', $GLOBALS['strContact']);
    $form->addElement('text', 'email', $GLOBALS['strEMail']);

    $aRadioStatus = [
        $form->createElement('radio', 'status', '', $GLOBALS['strAgencyStatusRunning'], OA_ENTITY_STATUS_RUNNING),
        $form->createElement('radio', 'status', '', $GLOBALS['strAgencyStatusPaused'], OA_ENTITY_STATUS_PAUSED),
        $form->createElement('radio', 'status', '', $GLOBALS['strAgencyStatusInactive'], OA_ENTITY_STATUS_INACTIVE),
    ];

    $form->addGroup($aRadioStatus, 'agency_status', $GLOBALS['strStatus'], "<br/>");

    //we want submit to be the last element in its own separate section
    $form->addElement('controls', 'form-controls');
    $form->addElement('submit', 'submit', $GLOBALS['strSaveChanges']);


    //Form validation rules
    $translation = new OX_Translation();
    $nameRequiredMsg = $translation->translate($GLOBALS['strXRequiredField'], [$GLOBALS['strName']]);
    $form->addRule('name', $nameRequiredMsg, 'required');

    $emailRequiredMsg = $translation->translate($GLOBALS['strXRequiredField'], [$GLOBALS['strEMail']]);
    $form->addRule('email', $emailRequiredMsg, 'required');
    $form->addRule('email', $GLOBALS['strEmailField'], 'email');
    $form->addRule('email', sprintf($GLOBALS['strEmailTooLong'], OA_Auth::MAX_EMAIL_LENGTH), 'maxlength', OA_Auth::MAX_EMAIL_LENGTH);

    $statusRequiredMsg = $translation->translate($GLOBALS['strXRequiredField'], [$GLOBALS['strStatus']]);
    $form->addRule('agency_status', $statusRequiredMsg, 'required');

    //set form  values
    $form->setDefaults($aAgency);
    return $form;
}

/*-------------------------------------------------------*/
/* Process submitted form                                */
/*-------------------------------------------------------*/
function processForm($aAgency, $form)
{
    $aFields = $form->exportValues();

    // Get previous values
    if (!empty($aFields['agencyid'])) {
        $doAgency = OA_Dal::factoryDO('agency');
        $doAgency->get($aFields['agencyid']);
        $agency = $doAgency->toArray();
    }
    // Name
    $agency['name'] = $aFields['name'];
    // Default fields
    $agency['contact'] = $aFields['contact'];
    $agency['email'] = $aFields['email'];
    $agency['logout_url'] = $aFields['logout_url'];
    $agency['status'] = $aFields['status'];

    // Permissions
    $doAgency = OA_Dal::factoryDO('agency');
    if (empty($aFields['agencyid'])) {
        $doAgency->setFrom($agency);
        $agencyid = $doAgency->insert();
        $message = $GLOBALS['strAgencyHasBeenAdded'];
    } else {
        $agencyid = $aFields['agencyid'];
        $doAgency->get($aFields['agencyid']);
        $doAgency->setFrom($agency);
        $doAgency->update();
        $message = $GLOBALS['strAgencyHasBeenUpdated'];
    }

    // Queue confirmation message
    $translation = new OX_Translation();
    $translated_message = $translation->translate($message, [
        MAX::constructURL(MAX_URL_ADMIN, 'agency-edit.php?agencyid=' . $agencyid),
        htmlspecialchars($agency['name']),
    ]);
    OA_Admin_UI::queueMessage($translated_message, 'local', 'confirm', 0);

    // Go to next page
    OX_Admin_Redirect::redirect('agency-index.php');
}


/*-------------------------------------------------------*/
/* Display page                                          */
/*-------------------------------------------------------*/
function displayAgencyEditPage($aAgency, $form)
{
    $builder = new OA_Admin_UI_Model_InventoryPageHeaderModelBuilder();
    if ($aAgency['agencyid'] != '') {
        OA_Admin_Menu::setAgencyPageContext($aAgency['agencyid'], 'agency-edit.php');
        $oHeaderModel = $builder->buildEntityHeader([["name" => $aAgency['name']]], 'agency', 'edit');
        \RV\Admin\UI\Layout::showHeader(null, $oHeaderModel);
    } else {
        $oHeaderModel = $builder->buildEntityHeader([["name" => '']], 'agency', 'edit-new');
        \RV\Admin\UI\Layout::showHeader('agency-edit_new', $oHeaderModel);
    }

    $oTpl = new \RV\Admin\Template('form-page.html.twig');
    $oTpl->assignForm('form', $form);
    $oTpl->assign('entity_id', $aAgency['agencyid']);
    $oTpl->display();

    \RV\Admin\UI\Layout::showFooter();
}
