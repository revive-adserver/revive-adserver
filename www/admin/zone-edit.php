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

use RV\ZoneType\ZoneTypes;

// Require the initialisation file
require_once '../../init.php';

// Required files
require_once MAX_PATH . '/lib/OA/Dal.php';
require_once MAX_PATH . '/www/admin/config.php';
require_once MAX_PATH . '/www/admin/lib-statistics.inc.php';
require_once MAX_PATH . '/www/admin/lib-zones.inc.php';
require_once MAX_PATH . '/www/admin/lib-size.inc.php';
require_once MAX_PATH . '/lib/max/Admin_DA.php';
require_once MAX_PATH . '/lib/max/other/html.php';
require_once MAX_PATH . '/lib/OA/Admin/UI/component/Form.php';
require_once MAX_PATH . '/lib/OA/Admin/NumberFormat.php';


// Register input variables
phpAds_registerGlobalUnslashed(
    'zonename',
    'description',
    'delivery',
    'sizetype',
    'size',
    'width',
    'height',
    'submit',
    'comments',
);

/*-------------------------------------------------------*/
/* Affiliate interface security                          */
/*-------------------------------------------------------*/

OA_Permission::enforceAccount(OA_ACCOUNT_MANAGER, OA_ACCOUNT_TRAFFICKER);
OA_Permission::enforceAccessToObject('affiliates', $affiliateid);
OA_Permission::enforceAccessToObject('zones', $zoneid, true);

if (OA_Permission::isAccount(OA_ACCOUNT_TRAFFICKER)) {
    if (!empty($zoneid)) {
        OA_Permission::enforceAllowed(OA_PERM_ZONE_EDIT);
    } else {
        OA_Permission::enforceAllowed(OA_PERM_ZONE_ADD);
    }
}

/*-------------------------------------------------------*/
/* Store preferences									 */
/*-------------------------------------------------------*/
$session['prefs']['inventory_entities'][OA_Permission::getEntityId()]['affiliateid'] = $affiliateid;
phpAds_SessionDataStore();

/*-------------------------------------------------------*/
/* Initialise data                                       */
/*-------------------------------------------------------*/
if (!empty($zoneid)) {
    $doZones = OA_Dal::factoryDO('zones');
    $doZones->zoneid = $zoneid;
    if ($doZones->find() && $doZones->fetch()) {
        $zone = $doZones->toArray();
    }

    if ($zone['width'] == -1) {
        $zone['width'] = '*';
    }
    if ($zone['height'] == -1) {
        $zone['height'] = '*';
    }
} else {
    $doAffiliates = OA_Dal::factoryDO('affiliates');
    $doAffiliates->affiliateid = $affiliateid;

    if ($doAffiliates->find() && $doAffiliates->fetch() && $affiliate = $doAffiliates->toArray()) {
        $zone["zonename"] = $affiliate['name'] . ' - ';
    } else {
        $zone["zonename"] = '';
    }

    $zone['zonename'] .= $GLOBALS['strDefault'];
    $zone['description'] = '';
    $zone['width'] = '468';
    $zone['height'] = '60';
    $zone['delivery'] = phpAds_ZoneBanner;
    $zone['comments'] = null;
}
$zone['affiliateid'] = $affiliateid;


/*-------------------------------------------------------*/
/* MAIN REQUEST PROCESSING                               */
/*-------------------------------------------------------*/
//build form, with the fields added by the plugin of the zone type
$oComponent = ZoneTypes::getForZone($zone);
$zoneForm = buildZoneForm($zone, $oComponent);

if ($zoneForm->validate()) {
    //process submitted values
    $errors = processForm($zoneForm, $zone);

    if (!empty($errors)) {
    }
}
//display the page - show any validation errors that may have occurred
displayZoneEditPage($zone, $zoneForm, $errors);


/*-------------------------------------------------------*/
/* Build form                                            */
/*-------------------------------------------------------*/
function buildZoneForm($zone, $oComponent = null)
{
    $newZone = empty($zone['zoneid']);

    $form = new OA_Admin_UI_Component_Form("zoneform", "POST", $_SERVER['SCRIPT_NAME']);
    $form->forceClientValidation(true);
    $form->addElement('hidden', 'zoneid', $zone['zoneid']);
    $form->addElement('hidden', 'affiliateid', $zone['affiliateid']);

    $form->addElement('header', 'zone_basic_info', $GLOBALS['strBasicInformation']);
    $form->addElement('text', 'zonename', $GLOBALS['strName']);
    $form->addElement('text', 'description', $GLOBALS['strDescription']);

    //zone type group
    $zoneTypes = [];
    foreach (ZoneTypes::getSelectable($zone) as $typeId => $oZoneType) {
        $aAttributes = ['id' => 'delivery-' . strtr($typeId, ':', '-')];
        // The sizes are used by rv-admin-zone.js
        $aFixedSize = $oZoneType->getFixedSize();
        $aTypeSizes = ZoneTypes::getSizes($oZoneType, $newZone ? null : $zone);
        if (null !== $aFixedSize) {
            $aAttributes['data-rv-fixed-size'] = $aFixedSize[0] > 0 ? implode('x', $aFixedSize) : '';
        } elseif (null !== $aTypeSizes) {
            $aAttributes['data-rv-sizes'] = getSizesAttribute($aTypeSizes);
        }
        $zoneTypes[] = $form->createElement(
            'radio',
            'delivery',
            '',
            htmlspecialchars($oZoneType->getName()),
            $typeId,
            $aAttributes,
        );
    }
    $form->addGroup($zoneTypes, 'zone_types', $GLOBALS['strZoneType'], "<br/>");

    //size
    global $phpAds_IAB;
    // The sizes are those of the submitted type, if any
    $oSizeType = ZoneTypes::getSelectable($zone)[$_POST['delivery'] ?? ''] ?? ZoneTypes::getForZone($zone);
    $aFixedSize = $oSizeType->getFixedSize();
    $aTypeSizes = ZoneTypes::getSizes($oSizeType, $newZone ? null : $zone);
    $sizeDisabled = null !== $aFixedSize;
    if ($sizeDisabled) {
        [$zone['width'], $zone['height']] = $aFixedSize[0] > 0 ? $aFixedSize : ['*', '*'];
    }

    $aDefaultSize['radio'] = $form->createElement(
        'radio',
        'sizetype',
        '',
        '',
        'default',
        ['id' => 'size-d'],
    );
    foreach (array_keys($phpAds_IAB) as $key) {
        $iabSizes[$phpAds_IAB[$key]['width'] . "x" . $phpAds_IAB[$key]['height']] =
            $GLOBALS['strIab'][$key];
    }
    $iabSizes['-'] = $GLOBALS['strCustom'];
    $aDefaultSize['select'] = $form->createElement(
        'select',
        'size',
        null,
        $aTypeSizes ?? $iabSizes,
        [
            'onchange' => 'phpAds_formSelectSize(this); oa_sizeChangeUpdateMessage("warning_change_zone_size");',
            'class' => 'medium',
            'data-rv-standard-sizes' => getSizesAttribute($iabSizes),
        ],
    );


    $aCustomSize['radio'] = $form->createElement(
        'radio',
        'sizetype',
        '',
        '',
        'custom',
        ['id' => 'size-c'],
    );

    $aCustomSize['width'] = $form->createElement(
        'text',
        'width',
        $GLOBALS['strWidth'] . ':',
        ['onkeydown' => 'phpAds_formEditSize();',
            'onChange' => 'oa_sizeChangeUpdateMessage("warning_change_zone_size");'],
    );
    $aCustomSize['width']->setSize(5);
    $aCustomSize['height'] = $form->createElement(
        'text',
        'height',
        $GLOBALS['strHeight'] . ':',
        ['onkeydown' => 'phpAds_formEditSize();',
            'onChange' => 'oa_sizeChangeUpdateMessage("warning_change_zone_size");'],
    );
    $aCustomSize['height']->setSize(5);

    $sizeTypes['default'] = $form->createElement('group', 'defaultSizeG', null, $aDefaultSize, null, false);
    $sizeTypes['custom'] = $form->createElement('group', 'customSizeG', null, $aCustomSize, null, false);

    //disable fields if necessary
    if ($sizeDisabled) {
        $aDefaultSize['radio']->setAttribute('disabled', $sizeDisabled);
        $aDefaultSize['select']->setAttribute('disabled', $sizeDisabled);
        $aCustomSize['radio']->setAttribute('disabled', $sizeDisabled);
        $aCustomSize['width']->setAttribute('disabled', $sizeDisabled);
        $aCustomSize['height']->setAttribute('disabled', $sizeDisabled);
    }

    $form->addGroup($sizeTypes, 'size_types', $GLOBALS['strSize'], "<br/>");

    $form->addElement('textarea', 'comments', $GLOBALS['strComments']);

    if ($oComponent && method_exists($oComponent, 'extendZoneForm')) {
        $oComponent->extendZoneForm($form, $zone, $newZone);
    }

    $form->addElement('controls', 'form-controls');
    $form->addElement('submit', 'submit', $GLOBALS['strSaveChanges']);


    //validation rules
    $translation = new OX_Translation();
    $urlRequiredMsg = $translation->translate($GLOBALS['strXRequiredField'], [$GLOBALS['strName']]);
    $form->addRule('zonename', $urlRequiredMsg, 'required');


    /*
    TODO
    max_formSetRequirements('width', '<?php echo addslashes($strWidth); ?>', true, 'number*');
    max_formSetRequirements('height', '<?php echo addslashes($strHeight); ?>', true, 'number*');
    */

    //set form values
    $form->setDefaults($zone);
    $form->setDefaults(['delivery' => ZoneTypes::getForZone($zone)->getTypeId()]);

    //sizes radio
    if (null !== $aTypeSizes) {
        $size = ZoneTypes::getSizeKey($zone['width'], $zone['height']);
        $sizeType = 'default';
    } elseif (phpAds_sizeExists($zone['width'], $zone['height'])) {
        $size = $zone['width'] . "x" . $zone['height'];
        $sizeType = 'default';
    } else {
        $size = "-";
        $sizeType = 'custom';
    }
    $form->setDefaults(['size' => $size, 'sizetype' => $sizeType]);


    return $form;
}

/**
 * The sizes as a list, as the order of the keys of an object is up to the browser
 *
 * @param array<string, string> $aSizes
 */
function getSizesAttribute(array $aSizes): string
{
    return json_encode(array_map(null, array_keys($aSizes), array_values($aSizes)), JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);
}


/*-------------------------------------------------------*/
/* Process submitted form                                */
/*-------------------------------------------------------*/
/**
 * Processes submit values of zone form
 *
 * @param OA_Admin_UI_Component_Form $form form to process
 * @param array $zone the zone being edited
 */
function processForm($form, array $zone)
{
    $aFields = $form->exportValues();

    // The current type is kept when none was submitted
    $oZoneType = ZoneTypes::getSelectable($zone)[$aFields['delivery'] ?? ''] ?? ZoneTypes::getForZone($zone);
    $aFields['delivery'] = $oZoneType->getDelivery();
    $aFields['ext_zonetype'] = $oZoneType->getExtZoneType();

    if (null !== $oZoneType->getFixedSize()) {
        [$aFields['width'], $aFields['height']] = $oZoneType->getFixedSize();
    } elseif (null !== $aTypeSizes = ZoneTypes::getSizes($oZoneType, empty($zone['zoneid']) ? null : $zone)) {
        if (!isset($aTypeSizes[$aFields['size'] ?? ''])) {
            return [['message' => $GLOBALS['strZoneSizeNotAllowed']]];
        }
        [$aFields['width'], $aFields['height']] = explode('x', $aFields['size']);
    } elseif ($aFields['sizetype'] == 'custom') {
        if (isset($aFields['width']) && $aFields['width'] == '*') {
            $aFields['width'] = -1;
        }
        if (isset($aFields['height']) && $aFields['height'] == '*') {
            $aFields['height'] = -1;
        }
    } else {
        [$aFields['width'], $aFields['height']] = explode('x', $aFields['size']);
    }

    // Edit
    if (!empty($aFields['zoneid'])) {
        // before we commit any changes to db, store whether the size has changed
        $aZone = Admin_DA::getZone($aFields['zoneid']);
        $size_changed = $aFields['width'] != $aZone['width'] || $aFields['height'] != $aZone['height'];
        $oOldZoneType = ZoneTypes::getForZone($aZone);
        $type_changed = $oZoneType->getTypeId() !== $oOldZoneType->getTypeId();
        // The types of plugins can refuse banners which have the right size
        $plugin_type_changed = $type_changed
            && (null !== $oZoneType->getExtZoneType() || null !== $oOldZoneType->getExtZoneType());

        $doZones = OA_Dal::factoryDO('zones');
        $doZones->zonename = $aFields['zonename'];
        $doZones->description = $aFields['description'];
        $doZones->width = $aFields['width'];
        $doZones->height = $aFields['height'];
        $doZones->comments = $aFields['comments'];
        $doZones->delivery = $aFields['delivery'];
        $doZones->ext_zonetype = $aFields['ext_zonetype'] ?? OX_DATAOBJECT_NULL;
        if (!$oZoneType->supportsAppend()) {
            $doZones->prepend = '';
            $doZones->append = '';
        }
        if (!$oZoneType->supportsChaining()) {
            $doZones->chain = '';
        }

        $doZones->zoneid = $aFields['zoneid'];
        $doZones->update();

        // Reset append codes which called this zone
        $doZones = OA_Dal::factoryDO('zones');
        $doZones->appendtype = phpAds_ZoneAppendZone;

        if (OA_Permission::isAccount(OA_ACCOUNT_MANAGER)) {
            $doZones->addReferenceFilter('agency', OA_Permission::getEntityId());
        } elseif (OA_Permission::isAccount(OA_ACCOUNT_TRAFFICKER)) {
            $doZones->addReferenceFilter('affiliates', OA_Permission::getEntityId());
        }
        $doZones->find();

        while ($doZones->fetch() && $row = $doZones->toArray()) {
            $append = phpAds_ZoneParseAppendCode($row['append']);

            if ($append[0]['zoneid'] == $aFields['zoneid']) {
                $doZonesClone = clone ($doZones);
                $doZonesClone->appendtype = phpAds_ZoneAppendRaw;
                $doZonesClone->append = '';
                $doZonesClone->update();
            }
        }

        if ($type_changed && $aFields['delivery'] == MAX_ZoneEmail) {
            // Unlink all campaigns/banners linked to this zone
            $aPlacementZones = Admin_DA::getPlacementZones(['zone_id' => $aFields['zoneid']], true, 'placement_id');
            if (!empty($aPlacementZones)) {
                foreach ($aPlacementZones as $placementId => $aPlacementZone) {
                    Admin_DA::deletePlacementZones(['zone_id' => $aFields['zoneid'], 'placement_id' => $placementId]);
                }
            }
            $aAdZones = Admin_DA::getAdZones(['zone_id' => $aFields['zoneid']], false, 'ad_id');
            if (!empty($aAdZones)) {
                foreach ($aAdZones as $adId => $aAdZone) {
                    Admin_DA::deleteAdZones(['zone_id' => $aFields['zoneid'], 'ad_id' => $adId]);
                }
            }
        } elseif ($size_changed || $plugin_type_changed) {
            $aZone = Admin_DA::getZone($aFields['zoneid']);

            // Loop through all appended banners and make sure that they still fit...
            $aAds = Admin_DA::getAdZones(['zone_id' => $aFields['zoneid']], false, 'ad_id');
            if (!empty($aAds)) {
                foreach ($aAds as $adId => $aAd) {
                    $aAd = Admin_DA::getAd($adId);
                    if (!$oZoneType->acceptsBanner($aAd)
                    || (($aZone['type'] == phpAds_ZoneText) && ($aAd['type'] != 'txt'))
                    || (($aAd['width'] != $aZone['width']) && ($aZone['width'] != -1))
                    || (($aAd['height'] != $aZone['height']) && ($aZone['height'] != -1))) {
                        Admin_DA::deleteAdZones(['zone_id' => $aFields['zoneid'], 'ad_id' => $adId]);
                    }
                }
            }

            // Check if any campaigns linked to this zone have ads that now fit.
            // If so, link them to the zone.
            $aPlacementZones = Admin_DA::getPlacementZones(['zone_id' => $aFields['zoneid']], true);
            if (!empty($aPlacementZones)) {
                foreach ($aPlacementZones as $aPlacementZone) {
                    // get ads in this campaign
                    $aAds = Admin_DA::getAds(['placement_id' => $aPlacementZone['placement_id']], true);
                    foreach ($aAds as $adId => $aAd) {
                        Admin_DA::addAdZone(['zone_id' => $aFields['zoneid'], 'ad_id' => $adId]);
                    }
                }
            }
        }
        if (method_exists($oZoneType, 'processZoneForm')) {
            $oZoneType->processZoneForm($aFields);
        }

        // Queue confirmation message
        $translation = new OX_Translation();
        $translated_message = $translation->translate(
            $GLOBALS['strZoneHasBeenUpdated'],
            [
                MAX::constructURL(MAX_URL_ADMIN, "zone-edit.php?affiliateid=" . $aFields['affiliateid'] . "&zoneid=" . $aFields['zoneid']),
                htmlspecialchars($aFields['zonename']),
            ],
        );
        OA_Admin_UI::queueMessage($translated_message, 'local', 'confirm', 0);

        OX_Admin_Redirect::redirect("zone-edit.php?affiliateid=" . $aFields['affiliateid'] . "&zoneid=" . $aFields['zoneid']);
    }
    // Add
    else {
        $doZones = OA_Dal::factoryDO('zones');
        $doZones->affiliateid = $aFields['affiliateid'];
        $doZones->zonename = $aFields['zonename'];
        $doZones->zonetype = phpAds_ZoneCampaign;
        $doZones->description = $aFields['description'];
        $doZones->comments = $aFields['comments'];
        $doZones->width = $aFields['width'];
        $doZones->height = $aFields['height'];
        $doZones->delivery = $aFields['delivery'];
        $doZones->ext_zonetype = $aFields['ext_zonetype'] ?? OX_DATAOBJECT_NULL;

        // The following fields are NOT NULL but do not get values set in the form.
        // Should these fields be changed to NULL in the schema or should they have a default value?
        $doZones->ad_selection = '';
        $doZones->chain = '';
        $doZones->prepend = '';
        $doZones->append = '';

        $doZones->show_capped_no_cookie = 0;

        $aFields['zoneid'] = $doZones->insert();

        if (method_exists($oZoneType, 'processZoneForm')) {
            $oZoneType->processZoneForm($aFields);
        }

        // Queue confirmation message
        $translation = new OX_Translation();
        $translated_message = $translation->translate($GLOBALS['strZoneHasBeenAdded'], [
            MAX::constructURL(MAX_URL_ADMIN, 'zone-edit.php?affiliateid=' . $aFields['affiliateid'] . '&zoneid=' . $aFields['zoneid']),
            htmlspecialchars($aFields['zonename']),
        ]);
        OA_Admin_UI::queueMessage($translated_message, 'local', 'confirm', 0);

        OX_Admin_Redirect::redirect("affiliate-zones.php?affiliateid=" . $aFields['affiliateid']);
    }
}


/*-------------------------------------------------------*/
/* Display page                                          */
/*-------------------------------------------------------*/
function displayZoneEditPage($zone, $form, $zoneErrors = null)
{
    //header and breadcrumbs
    $pageName = basename($_SERVER['SCRIPT_NAME']);
    $agencyId = OA_Permission::getAgencyId();
    $aEntities = ['affiliateid' => $zone['affiliateid'], 'zoneid' => $zone['zoneid']];

    $aOtherPublishers = Admin_DA::getPublishers(['agency_id' => $agencyId]);
    $aOtherZones = Admin_DA::getZones(['publisher_id' => $zone['affiliateid']]);
    MAX_displayNavigationZone($pageName, $aOtherPublishers, $aOtherZones, $aEntities, \RV\Admin\UI\Layout::CONTENT_TWIG);

    //get template and display form
    $oTpl = new \RV\Admin\Template('zone-edit.html.twig');
    $oTpl->assign('zoneid', $zone['zoneid']);
    $oTpl->assign('zoneHeight', $zone["height"]);
    $oTpl->assign('zoneWidth', $zone["width"]);

    $oTpl->assign('zoneTypeMissing', ZoneTypes::getForZone($zone)->isMissing());

    $oTpl->assign('zoneErrors', $zoneErrors);
    $oTpl->assignForm('form', $form);

    $oTpl->display();

    //footer
    \RV\Admin\UI\Layout::showFooter();
}
