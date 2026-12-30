<?php

/*
 *    Copyright (c) 2009 Bouncing Minds - Option 3 Ventures Limited
 *
 *    This file is part of the Regions plug-in for Flowplayer.
 *
 *    The Regions plug-in is free software: you can redistribute it
 *    and/or modify it under the terms of the GNU General Public License
 *    as published by the Free Software Foundation, either version 3 of
 *    the License, or (at your option) any later version.
 *
 *    The Regions plug-in is distributed in the hope that it will be
 *    useful, but WITHOUT ANY WARRANTY; without even the implied warranty of
 *    MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 *    GNU General Public License for more details.
 *
 *    You should have received a copy of the GNU General Public License
 *    along with the plug-in.  If not, see <http://www.gnu.org/licenses/>.
 */

use RV\Extension\Api\ApiFieldsInterface;
use RV\Extension\Api\ApiFile;
use RV_Plugins\openXVideoAds\OverlayVideoFields;

require_once RV_PATH . '/lib/RV.php';

require_once MAX_PATH . '/plugins/bannerTypeHtml/vastInlineBannerTypeHtml/common.php';
require_once MAX_PATH . '/plugins/bannerTypeHtml/vastInlineBannerTypeHtml/commonAdmin.php';
require_once MAX_PATH . '/lib/OA.php';
require_once MAX_PATH . '/lib/OA/Creative/File.php';
require_once LIB_PATH . '/Extension/bannerTypeHtml/bannerTypeHtml.php';
require_once MAX_PATH . '/lib/max/Plugin/Common.php';

/**
 * @package    OpenXPlugin
 * @subpackage Plugins_BannerTypes
 *
 * @implements ApiFieldsInterface<OverlayVideoFields>
 */
class Plugins_BannerTypeHTML_vastOverlayBannerTypeHtml_vastOverlayHtml extends Plugins_BannerTypeHTML_vastInlineBannerTypeHtml_vastBase implements ApiFieldsInterface
{
    /** The upload of the form, and the field of the API */
    private const IMAGE_FIELD = VAST_OVERLAY_FORMAT_IMAGE . '_upload';

    public const URL_FLASH_HELP_HTML_SUPPORTED = 'http://livedocs.adobe.com/flash/9.0/ActionScriptLangRefV3/flash/text/TextField.html#htmlText';

    public function getBannerShortName()
    {
        return 'Overlay Video Ad';
    }

    public function getZoneToLinkShortName()
    {
        return $this->getBannerShortName();
    }

    public function getHelpAdTypeDescription()
    {
        return 'An ' . $this->getBannerShortName() . ' is an ad that runs on top of video content during video play. When clicked, an overlay can initiate a video or open a page in a new window.';
    }

    /**
     * Return description of banner type for the dropdown selection on the banner-edit screen
     *
     * @return string A string describing the type of plugin.
     */
    public function getOptionDescription()
    {
        return $this->translate($this->getBannerShortName());
    }

    public function preprocessForm($insert, $bannerid, &$aFields, &$aVariables)
    {
        $this->processNewUploadedFile($aFields, $aVariables);
        parent::preprocessForm($insert, $bannerid, $aFields, $aVariables);
    }

    public function addVastOverlayFormatsRadioButton($form, $bannerRow, &$overlayFormatValue, &$overlayFormatJs)
    {
        $overlayFormatToHandler = [
            VAST_OVERLAY_FORMAT_IMAGE => 'phpAds_formOverlayIsImageMode();',
            VAST_OVERLAY_FORMAT_TEXT => 'phpAds_formOverlayIsTextMode();',
            VAST_OVERLAY_FORMAT_HTML => 'phpAds_formOverlayIsHtmlMode();',
        ];
        $overlayFormatValue = VAST_OVERLAY_FORMAT_IMAGE;
        $overlayFormatOptionToRunOnPageLoad = $overlayFormatToHandler[$overlayFormatValue];

        if (empty($bannerRow['vast_overlay_format'])) {
            // cover migration of old overlay banners
            $bannerRow['vast_overlay_format'] = $overlayFormatValue;
        }

        if ($bannerRow['vast_overlay_format']) {
            $overlayFormatValue = $bannerRow['vast_overlay_format'];
            $overlayFormatOptionToRunOnPageLoad = $overlayFormatToHandler[$overlayFormatValue];
        }

        if (getVideoOverlaySetting('isVastOverlayAsImageEnabled')) {
            $overlayFormats[] = $form->createElement(
                'radio',
                'vast_overlay_format',
                '',
                "Image Overlay",
                VAST_OVERLAY_FORMAT_IMAGE,
                ['id' => 'vast-overlay-format-image',
                    'onClick' => $overlayFormatToHandler[VAST_OVERLAY_FORMAT_IMAGE] ],
            );
        }

        if (getVideoOverlaySetting('isVastOverlayAsTextEnabled')) {
            $overlayFormats[] = $form->createElement(
                'radio',
                'vast_overlay_format',
                '',
                "Text Overlay",
                VAST_OVERLAY_FORMAT_TEXT,
                ['id' => 'vast-overlay-format-text',
                    'onClick' => $overlayFormatToHandler[VAST_OVERLAY_FORMAT_TEXT] ],
            );
        }
        if (getVideoOverlaySetting('isVastOverlayAsHtmlEnabled')) {
            $overlayFormats[] = $form->createElement(
                'radio',
                'vast_overlay_format',
                '',
                "Html Overlay",
                VAST_OVERLAY_FORMAT_HTML,
                ['id' => 'vast-overlay-format-html',
                    'onClick' => $overlayFormatToHandler[VAST_OVERLAY_FORMAT_HTML] ],
            );
        }

        $form->setDefaults(['vast_overlay_format' => $overlayFormatValue]);
        $form->addGroup($overlayFormats, 'overlayFormat', 'Select the type of Overlay to create', "<br/>");

        // Shows the sections of the overlay format chosen
        $overlayFormatJs = <<<OVERLAY_FORMAT_JS
            <script>
            function phpAds_formOverlayShow(aIds)
            {
                ['div-overlay-format-text', 'div-overlay-format-html', 'div-overlay-format-image', 'div-overlay-size'].forEach(function (id) {
                    var el = document.getElementById(id);
                    if (el) { el.hidden = aIds.indexOf(id) === -1; }
                });
            }
            function phpAds_formOverlayIsTextMode() { phpAds_formOverlayShow(['div-overlay-format-text']); }
            function phpAds_formOverlayIsHtmlMode() { phpAds_formOverlayShow(['div-overlay-format-html', 'div-overlay-size']); }
            function phpAds_formOverlayIsImageMode() { phpAds_formOverlayShow(['div-overlay-format-image', 'div-overlay-size']); }
            document.querySelectorAll('input[type=radio][name=vast_overlay_format]').forEach(function (radio) {
                radio.addEventListener('change', function () {
                    ({ text_overlay: phpAds_formOverlayIsTextMode, html_overlay: phpAds_formOverlayIsHtmlMode, image_overlay: phpAds_formOverlayIsImageMode })[radio.value]();
                });
            });
            {$overlayFormatOptionToRunOnPageLoad}
            </script>
OVERLAY_FORMAT_JS;
    }

    public function addVastOverlayActionRadioButton($form, $bannerRow, &$overlayClickModeValue, &$overlayOptionJs)
    {
        $overlayActionToClickHandler = [
            VAST_OVERLAY_CLICK_TO_PAGE => 'phpAds_formClickToWebPageMode();',
            VAST_OVERLAY_CLICK_TO_VIDEO => 'phpAds_formClickToVideoMode();',
        ];

        $overlayClickModeValue = VAST_OVERLAY_CLICK_TO_PAGE;

        $overlayClickModeValue = $form->getSubmitValue('vast_overlay_action');
        if (empty($overlayClickModeValue)
            && !empty($bannerRow['vast_overlay_action'])) {
            $overlayClickModeValue = $bannerRow['vast_overlay_action'];
        }
        if (empty($overlayActionToClickHandler[$overlayClickModeValue])) {
            // A new banner: opening a page, as the action's first option
            $overlayClickModeValue = VAST_OVERLAY_CLICK_TO_PAGE;
        }
        $overlayOptionToRunOnPageLoad = $overlayActionToClickHandler[$overlayClickModeValue];

        // (For backward compatabilty / migration)
        // we now store the vast_overlay_action explicitely
        // and do not need to derive it from the parameters stored against the banner
        if ($bannerRow['url']) {
            $bannerRow['vast_overlay_action'] = VAST_OVERLAY_CLICK_TO_PAGE;
        }
        if (empty($bannerRow['vast_overlay_action'])) {
            // cover migration of old overlay banners
            $bannerRow['vast_overlay_action'] = $overlayClickModeValue;
        }
        // Shows the fields of the click action chosen, clearing the other's
        $overlayOptionJs = <<<OVERLAY_OPTION_JS
            <script>
            function phpAds_formOverlayAction(toVideo)
            {
                var clear = toVideo ? ['url'] : ['vast_video_outgoing_filename', 'vast_net_connection_url', 'vast_video_filename'];
                clear.forEach(function (id) {
                    var el = document.getElementById(id);
                    if (el) { el.value = ''; }
                });
                if (!toVideo) {
                    document.querySelectorAll('input[type=radio][name=vast_video_delivery]').forEach(function (el) { el.checked = false; });
                }
                var open = document.getElementById('div-overlay-action-open');
                var play = document.getElementById('div-overlay-action-play');
                if (open) { open.hidden = toVideo; }
                if (play) { play.hidden = !toVideo; }
            }
            function phpAds_formClickToWebPageMode() { phpAds_formOverlayAction(false); }
            function phpAds_formClickToVideoMode() { phpAds_formOverlayAction(true); }
            document.querySelectorAll('input[type=radio][name=vast_overlay_action]').forEach(function (radio) {
                radio.addEventListener('change', function () { phpAds_formOverlayAction(radio.value === 'click_to_video'); });
            });
            {$overlayOptionToRunOnPageLoad}
            </script>
OVERLAY_OPTION_JS;


        $form->addElement('header', 'overlay_click_action_header', "Overlay click action");

        $overlayClickActions[] = $form->createElement(
            'radio',
            'vast_overlay_action',
            '',
            "Open a page in a new window",
            VAST_OVERLAY_CLICK_TO_PAGE,
            ['id' => 'overlay-action-open',
                'onClick' => $overlayActionToClickHandler[VAST_OVERLAY_CLICK_TO_PAGE] ],
        );

        $overlayClickActions[] = $form->createElement(
            'radio',
            'vast_overlay_action',
            '',
            "Play a video",
            VAST_OVERLAY_CLICK_TO_VIDEO,
            ['id' => 'overlay-action-play',
                'onClick' => $overlayActionToClickHandler[VAST_OVERLAY_CLICK_TO_VIDEO] ],
        );

        $form->setDefaults(['vast_overlay_action' => $overlayClickModeValue]);
        $form->addGroup($overlayClickActions, 'overlayClickAction', 'When the user clicks the overlay', "<br/>");
    }

    public function addVastOverlayAsHtml($form, $bannerRow)
    {
        $form->addElement('header', 'overlay_html_header', "Overlay HTML");
        $form->addDecorator('overlay_html_header', 'tag', [ 'tag' => 'div', 'attributes' => ['id' => 'div-overlay-format-html'] ]);

        $supportedTags = [
            'br',
            'b',
            'font color="#hexadecimalColorOnly" face="" size=""',
            'i',
            'li',
            'u',
        ];
        foreach ($supportedTags as &$supportedTag) {
            $supportedTag = '&lt;' . $supportedTag . '&gt;';
        }
        $supportedTagString = implode(', ', $supportedTags);
        $form->addElement(
            'html',
            'overlay_html_info1',
            'The following HTML tags are supported: <code>' . $supportedTagString . '</code>. If you need to display an image in your Overlay Ad, we recommend using the Image Overlay instead.
        	<br/>All links <code>&lt;a href=""&gt</code> will be ignored: the flash player will automatically add a click layer on top of the overlay, that will initiate a video or open a page in a new window.
        	<br/>For more information about the supported HTML tags, read the <a href="' . self::URL_FLASH_HELP_HTML_SUPPORTED . '" target="_blank">Adobe ActionScript documentation</a>.

        	',
        );
        $htmlG['textarea'] = $form->createElement(
            'textarea',
            'htmltemplate',
            null,
            [ 'class' => 'code', 'cols' => '45', 'rows' => '10', 'wrap' => 'off', 'dir' => 'ltr', 'style' => 'width:550px;'],
        );
        $form->addGroup($htmlG, 'overlay_html_group', null, ["<br>", ""], false);
    }

    public function addVastOverlayAsText($form, $bannerRow)
    {
        $form->addElement('header', 'overlay_text_header', "Overlay Text");
        $form->addElement(
            'html',
            'overlay_text_info',
            'A text overlay contains a title, up to two lines of description and a call to action (e.g., display URL). ',
        );
        $form->addDecorator('overlay_text_header', 'tag', [ 'tag' => 'div', 'attributes' => ['id' => 'div-overlay-format-text'] ]);
        $form->addElement('text', 'vast_overlay_text_title', 'Title');
        $form->addElement(
            'textarea',
            'vast_overlay_text_description',
            'Description',
            [ 'class' => 'large', 'cols' => '45', 'rows' => '2', 'wrap' => 'off', 'dir' => 'ltr', 'style' => 'height:50px' ],
        );

        $form->addElement('text', 'vast_overlay_text_call', 'Call to action');
    }

    public function addVastOverlayAsImage($form, $aBanner)
    {
        $form->addElement('header', 'overlay_image_header', "Overlay Image");
        $form->addDecorator('overlay_image_header', 'tag', [ 'tag' => 'div', 'attributes' => ['id' => 'div-overlay-format-image'] ]);
        //$form->addElement('text', 'filename', 'filename');
        $this->addVastFileUploadGroup($form, $aBanner, self::IMAGE_FIELD);
    }

    public function addVastFileUploadGroup($form, $aBanner, $fileFieldName)
    {
        $imageName = null;
        $size = null;
        $filename = null;
        if ($fileFieldName == $aBanner['vast_overlay_format'] . '_upload') {
            $imageName = _getContentTypeIconImageName($aBanner['vast_creative_type']);
            $size = _getBannerSizeText('web', $aBanner['filename']);
            $filename = $aBanner['filename'];
        }

        if (!empty($aBanner['vast_overlay_width'])
            && !empty($aBanner['vast_overlay_height'])) {
            $form->addElement('hidden', 'vast_overlay_width', $aBanner['vast_overlay_width']);
            $form->addElement('hidden', 'vast_overlay_height', $aBanner['vast_overlay_height']);
        }
        addUploadGroup(
            $form,
            $aBanner,
            [
                'uploadName' => $fileFieldName,
                'radioName' => 'replaceimage',
                'imageName' => $imageName,
                'fileName' => $filename,
                'fileSize' => $size,
                'newLabel' => $GLOBALS['strNewBannerFile'],
                'updateLabel' => $GLOBALS['strUploadOrKeep'],
            ],
        );
    }

    /**
     * Append type-specific form elements to the base form
     *
     * @param object form
     * @param array $bannerRow
     */
    public function buildForm(&$form, &$bannerRow)
    {
        parent::buildForm($form, $bannerRow);

        $selectableCompanions = $this->getPossibleCompanions($bannerRow);

        $bannerRow = $this->getExtendedBannerInfo($bannerRow);
        $isNewBanner = false;
        if (!isset($bannerRow['vast_element_type'])) {
            $isNewBanner = true;
        }
        //parent::buildForm($form, $bannerId);
        $header = $form->createElement('header', 'header_txt', "Create an Overlay Video Ad");


        $header->setAttribute('icon', 'icon-banner-text.gif');
        $form->addElement($header);

        $this->addIntroductionInlineHelp($form);
        $form->addElement('hidden', 'ext_bannertype', $this->getComponentIdentifier());

        $this->addVastHardcodedDimensionsToForm($form, $bannerRow, VAST_OVERLAY_DIMENSIONS);

        $overlayFormatValue = null;
        $overlayClickModeValue = null;

        $overlayFormatJs = null;
        $overlayOptionJs = null;

        $this->addVastOverlayFormatsRadioButton($form, $bannerRow, $overlayFormatValue, $overlayFormatJs);

        $this->addVastOverlayAsImage($form, $bannerRow);
        $this->addVastOverlayAsText($form, $bannerRow);
        $this->addVastOverlayAsHtml($form, $bannerRow);

        $this->addVastOverlayActionRadioButton($form, $bannerRow, $overlayClickModeValue, $overlayOptionJs);

        $form->addElement('header', 'video_status1', "When the user clicks the above overlay, the browser will open a page in a new window");
        $form->addDecorator('video_status1', 'tag', [ 'tag' => 'div', 'attributes' => ['id' => 'div-overlay-action-open' ] ]);
        $this->addFormRequiredElement($form, ['text', 'url', $this->getFieldLabel('url')], 'vast_overlay_action', VAST_OVERLAY_CLICK_TO_PAGE);
        // Need to just open page in a new window - OXPL-344
        //$form->addElement('text', 'target', $GLOBALS['strTarget']);

        $form->addElement('header', 'video_status2', "When the user clicks the above overlay, the following video ad will play");
        $form->addDecorator('video_status2', 'tag', [ 'tag' => 'div', 'attributes' => ['id' => 'div-overlay-action-play'] ]);

        $this->addVastParametersToForm($form, $bannerRow, $isNewBanner);
        $this->addThirdPartyImpressionTracking($form);
        $this->addVastCompanionsToForm($form, $selectableCompanions);

        $form->addElement('html', 'jsForOverlayFormat', $overlayFormatJs);
        $form->addElement('html', 'jsForOverlayAction', $overlayOptionJs);
    }

    public function getApiFieldsClass(): string
    {
        return OverlayVideoFields::class;
    }

    public function readApiFields(array $aEntity): array
    {
        $aFields = $this->readVideoApiFields($aEntity);

        // Old banners might not have them
        $aFields['vast_overlay_format'] = ($aFields['vast_overlay_format'] ?? null) ?: VAST_OVERLAY_FORMAT_IMAGE;
        if (!empty($aEntity['url']) || empty($aFields['vast_overlay_action'])) {
            $aFields['vast_overlay_action'] = VAST_OVERLAY_CLICK_TO_PAGE;
        }

        if (VAST_OVERLAY_FORMAT_IMAGE === $aFields['vast_overlay_format'] && !empty($aEntity['filename'])) {
            $aFields[self::IMAGE_FIELD] = ['filename' => $aEntity['filename']];
        }

        return $aFields;
    }

    public function validateApiFields(object $fields, array $aEntity): array
    {
        $aValues = $this->clearUnusedVideo(get_object_vars($fields));
        foreach (['vast_video_filename', 'vast_video_type', 'vast_video_duration'] as $fieldName) {
            $this->setElementIsRequired($fieldName, 'vast_overlay_action', VAST_OVERLAY_CLICK_TO_VIDEO);
        }
        $aErrors = $this->validateVideoApiFields($aValues, $aEntity);

        if (VAST_OVERLAY_CLICK_TO_PAGE === $aValues['vast_overlay_action'] && empty($aEntity['url'])) {
            $aErrors['vast_overlay_action'] = 'The url of the banner is required to open a page';
        }

        switch ($aValues['vast_overlay_format']) {
            case VAST_OVERLAY_FORMAT_IMAGE:
                if (null === $fields->image_overlay_upload) {
                    $aErrors[self::IMAGE_FIELD] = 'The image is required for image overlays';
                }
                break;

            case VAST_OVERLAY_FORMAT_TEXT:
                if (empty($aValues['vast_overlay_text_title'])
                    && empty($aValues['vast_overlay_text_description'])
                    && empty($aValues['vast_overlay_text_call'])) {
                    $aErrors['vast_overlay_text_title'] = 'The text is required for text overlays';
                }
                break;

            case VAST_OVERLAY_FORMAT_HTML:
                if (empty($aEntity['htmltemplate'])) {
                    $aErrors['vast_overlay_format'] = 'The htmlTemplate of the banner is required for HTML overlays';
                }
                break;
        }

        if (isset($fields->image_overlay_upload->content)) {
            if (VAST_OVERLAY_FORMAT_IMAGE !== $aValues['vast_overlay_format']) {
                $aErrors[self::IMAGE_FIELD] = 'Only image overlays have an image';
            } else {
                $oFile = $this->createImage($fields->image_overlay_upload);
                if (PEAR::isError($oFile)) {
                    $aErrors[self::IMAGE_FIELD] = $oFile->getMessage();
                }
            }
        }

        return $aErrors;
    }

    public function prepareApiFields(object $fields, array &$aEntity): void
    {
        // What the form has about the current image
        $aStored = $this->getStoredFields($aEntity);
        $aFields = $this->clearUnusedVideo(get_object_vars($fields));
        foreach (['vast_creative_type', 'vast_overlay_width', 'vast_overlay_height'] as $fieldName) {
            $aFields[$fieldName] = $aStored[$fieldName] ?? null;
        }

        if (isset($fields->image_overlay_upload->content)) {
            $oFile = $this->createImage($fields->image_overlay_upload);
            if (!PEAR::isError($oFile)) {
                $this->storeImage($oFile, $aFields, $aEntity);
            }
            if (PEAR::isError($oFile) || empty($aEntity['filename'])) {
                throw new RuntimeException($GLOBALS['strErrorStoringFile']);
            }
        }
        unset($aFields[self::IMAGE_FIELD]);

        $this->prepareVideoApiFields($aFields, $aEntity, VAST_OVERLAY_DIMENSIONS);

        if (VAST_OVERLAY_CLICK_TO_VIDEO === $aFields['vast_overlay_action']) {
            // Otherwise the click would open it
            $aEntity['url'] = '';
        }
    }

    public function saveApiFields(int $id, object $fields): void
    {
        $this->saveVideoApiFields($id);
    }

    /**
     * Overlays that open a page have no video: the form empties these fields too
     */
    private function clearUnusedVideo(array $aValues): array
    {
        if (VAST_OVERLAY_CLICK_TO_VIDEO !== $aValues['vast_overlay_action']) {
            $aValues['vast_video_filename'] = $aValues['vast_net_connection_url'] = null;
            $aValues['vast_video_delivery'] = VAST_VIDEO_URL_PROGRESSIVE_FORMAT;
        }

        return $aValues;
    }

    /**
     * @return OA_Creative_File|PEAR_Error
     */
    private function createImage(ApiFile $oApiFile): object
    {
        return OA_Creative_File::factoryString($oApiFile->filename, $oApiFile->content);
    }

    public function getFieldLabel($fieldName)
    {
        $labels = [
            'url' => $GLOBALS['strURL'],

        ];
        return $labels[$fieldName] ?? parent::getFieldLabel($fieldName);
    }

    public function processNewUploadedFile(&$aFields, &$aVariables)
    {
        $incomingFieldName = null;
        if ($aFields['vast_overlay_format'] === VAST_OVERLAY_FORMAT_IMAGE) {
            $incomingFieldName = self::IMAGE_FIELD;
        }
        if (empty($_FILES[$incomingFieldName]['name'])) {
            return;
        }
        $oFile = OA_Creative_File::factoryUploadedFile($incomingFieldName);
        checkForErrorFileUploaded($oFile);
        $this->storeImage($oFile, $aFields, $aVariables);
    }

    private function storeImage(OA_Creative_File $oFile, array &$aFields, array &$aVariables): void
    {
        $oFile->store('web'); // store file on webserver
        $aFile = $oFile->getFileDetails();

        if (!empty($aFile)) {
            // using $aVariables here - as this is an attribute of the base class banner row
            $aVariables['filename'] = $aFile['filename'];
            $aFields['vast_creative_type'] = $aFile['contenttype'];
            $aFields['vast_overlay_width'] = $aFile['width'];
            $aFields['vast_overlay_height'] = $aFile['height'];
        }
    }
}
