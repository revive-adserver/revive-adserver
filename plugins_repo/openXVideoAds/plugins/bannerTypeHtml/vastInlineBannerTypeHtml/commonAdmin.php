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

require_once LIB_PATH . '/Extension/bannerTypeHtml/bannerTypeHtml.php';
require_once MAX_PATH . '/plugins/bannerTypeHtml/vastInlineBannerTypeHtml/common.php';

abstract class Plugins_BannerTypeHTML_vastInlineBannerTypeHtml_vastBase extends Plugins_BannerTypeHTML
{
    abstract public function getBannerShortName();
    abstract public function getZoneToLinkShortName();
    abstract public function getHelpAdTypeDescription();
    private $requiredElement = [];

    /** What fits in the column */
    private const MAX_DURATION = 8388607;

    /** The banner form, set by buildForm() */
    private $form;

    /** Whether the video is streamed (RTMP), set by addVastParametersToForm() */
    private $isStreaming = false;

    /** The fields to save after the banner, set by prepareVideoApiFields() */
    private array $aApiFormFields = [];

    /**
     * Return the media (content) type
     */
    public function getContentType()
    {
        return 'html';
    }

    /**
     * return the storage type
     *
     */
    public function getStorageType()
    {
        return 'html';
    }



    private $validationFailed = false;

    public function buildForm(&$form, &$bannerRow)
    {
        // Checked with the form's own rules, its errors shown under the fields,
        // and in the browser (see setElementIsRequired())
        $this->form = $form;
        $form->addFormRule($this->checkVideoFields(...));
    }
    /**
     * This method is executed BEFORE the core banners table is written to
     *
     * @param boolean $insert
     * @param integer $bannerid
     * @param array $aFields
     * @param array $aVariables
     * @return boolean
     */
    public function preprocessForm($insert, $bannerid, &$aFields, &$aVariables)
    {
        combineVideoUrl($aFields);
        $aVastVariables = [];
        $aVastVariables['vast_element_type'] = 'singlerow'; //$aFields['vast_element_type'];
        $aVastVariables['vast_video_id'] = $aFields['vast_video_id'];
        $aVastVariables['vast_video_duration'] = $aFields['vast_video_duration'];
        $aVastVariables['vast_video_delivery'] = $aFields['vast_video_delivery'];
        $aVastVariables['vast_video_type'] = $aFields['vast_video_type'];
        $aVastVariables['vast_video_bitrate'] = $aFields['vast_video_bitrate'];
        $aVastVariables['vast_video_height'] = $aFields['vast_video_height'];
        $aVastVariables['vast_video_width'] = $aFields['vast_video_width'];
        $aVastVariables['vast_video_outgoing_filename'] = $aFields['vast_video_outgoing_filename'];
        $aVastVariables['vast_video_clickthrough_url'] = $aFields['vast_video_clickthrough_url'];
        $aVastVariables['vast_overlay_height'] = $aFields['vast_overlay_height'];
        $aVastVariables['vast_overlay_width'] = $aFields['vast_overlay_width'];
        $aVastVariables['vast_overlay_text_title'] = $aFields['vast_overlay_text_title'];
        $aVastVariables['vast_overlay_text_description'] = $aFields['vast_overlay_text_description'];
        $aVastVariables['vast_overlay_text_call'] = $aFields['vast_overlay_text_call'];
        $aVastVariables['vast_overlay_format'] = $aFields['vast_overlay_format'];
        $aVastVariables['vast_overlay_action'] = $aFields['vast_overlay_action'];
        $aVastVariables['vast_companion_banner_id'] = $aFields['vast_companion_banner_id'];
        $aVastVariables['vast_creative_type'] = $aFields['vast_creative_type'];
        $aVastVariables['vast_thirdparty_impression'] = $aFields['vast_thirdparty_impression'];

        // We serialise all the data into an array which is part of the ox_banners table.
        // This is used by the deliveryEngine for serving ads and is faster then all joins
        // plus it gives us automatic caching
        $aVariables['parameters'] = serialize($aVastVariables);

        // attach the parameters to the nomal array to be stored as per normal DataObject technique
        $aVariables = array_merge($aVariables, $aVastVariables);
        return true;
    }

    /**
     * This method is executed AFTER the core banners table is written to
     *
     * @param boolean $insert
     * @param integer $bannerid
     * @param array $aFields
     * @return boolean
     */
    public function processForm($insert, $bannerid, &$aFields, &$aVariables)
    {
        $doBanners = OA_Dal::factoryDO('banner_vast_element');
        $doBanners->banner_id = $bannerid;

        $insert = 0 === $doBanners->find();

        $doBanners->vast_element_type = $aFields['vast_element_type'];
        $doBanners->vast_video_id = $aFields['vast_video_id'];
        $doBanners->vast_video_duration = $aFields['vast_video_duration'];
        $doBanners->vast_video_delivery = $aFields['vast_video_delivery'];
        $doBanners->vast_video_type = $aFields['vast_video_type'];
        $doBanners->vast_video_bitrate = $aFields['vast_video_bitrate'];
        $doBanners->vast_video_height = $aFields['vast_video_height'];
        $doBanners->vast_video_width = $aFields['vast_video_width'];
        $doBanners->vast_video_outgoing_filename = $aFields['vast_video_outgoing_filename'];
        $doBanners->vast_video_clickthrough_url = $aFields['vast_video_clickthrough_url'];
        $doBanners->vast_overlay_height = $aFields['vast_overlay_height'];
        $doBanners->vast_overlay_width = $aFields['vast_overlay_width'];
        $doBanners->vast_overlay_action = $aFields['vast_overlay_action'];
        $doBanners->vast_overlay_format = $aFields['vast_overlay_format'];
        $doBanners->vast_overlay_text_title = $aFields['vast_overlay_text_title'];
        $doBanners->vast_overlay_text_description = $aFields['vast_overlay_text_description'];
        $doBanners->vast_overlay_text_call = $aFields['vast_overlay_text_call'];
        $doBanners->vast_companion_banner_id = $aFields['vast_companion_banner_id'];
        $doBanners->vast_creative_type = $aFields['vast_creative_type'];
        $doBanners->vast_thirdparty_impression = $aFields['vast_thirdparty_impression'];

        if ($insert) {
            return $doBanners->insert();
        }
        return $doBanners->update();
    }


    public function getExtendedBannerInfo($banner)
    {
        /** @var DataObjects_Banner_vast_element $doBanners */
        $doBanners = OA_Dal::factoryDO('banner_vast_element');
        $doBanners->banner_id = $banner['bannerid'];

        if ($doBanners->find()) {
            $doBanners->fetch();

            $banner = array_merge($banner, $doBanners->toArray());

            $aDeliveryFieldsNotUsed = [];
            parseVideoUrl($banner, $aDeliveryFieldsNotUsed, $banner);
        }

        return $banner;
    }

    /**
     * The fields that are required depending on others (see setElementIsRequired()),
     * which QuickForm's "required" rule can't express: a form rule, added by
     * buildForm(), run by the form's validate() with the other rules.
     *
     * @param array $aValues The submitted values
     * @return true|array<string, string> True, or the errors by field
     */
    public function checkVideoFields($aValues)
    {
        $aErrors = [];
        foreach ($this->requiredElement as [$fieldName, $fieldNameWhenRequired, $fieldValueWhenRequired]) {
            if (($aValues[$fieldNameWhenRequired] ?? null) == $fieldValueWhenRequired && empty($aValues[$fieldName])) {
                $aErrors[$fieldName] = $this->getRequiredMessage($fieldName, ($aValues['vast_video_delivery'] ?? null) == VAST_VIDEO_URL_STREAMING_FORMAT);
            }
        }

        $duration = $aValues['vast_video_duration'] ?? null;
        if (!empty($duration) && !filter_var($duration, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => self::MAX_DURATION]])) {
            $aErrors['vast_video_duration'] ??= 'The video duration must be a number of seconds';
        }

        if (($aValues['vast_video_type'] ?? null) == 'video/webm' && ($aValues['vast_video_delivery'] ?? null) != 'progressive') {
            $aErrors['vast_video_type'] ??= 'WEBM video type is not compatible with streaming delivery';
        }

        return [] === $aErrors ? true : $aErrors;
    }

    /**
     * Validated with the form's rules: see checkVideoFields()
     *
     * @param object $form
     * @return boolean
     */
    public function validateForm(&$form)
    {
        return true;
    }

    protected function readVideoApiFields(array $aEntity): array
    {
        $aFields = $this->getStoredFields($aEntity);
        if (isset($aFields['vast_video_outgoing_filename'])) {
            $aDeliveryFields = [];
            parseVideoUrl($aFields, $aDeliveryFields, $aFields);
        }

        // Zero is no companion
        $aFields['vast_companion_banner_id'] = ($aFields['vast_companion_banner_id'] ?? null) ?: null;

        return $aFields;
    }

    /**
     * @return array<string, string> The errors by field
     */
    protected function validateVideoApiFields(array $aValues, array $aEntity): array
    {
        $this->setElementIsRequired('vast_net_connection_url', 'vast_video_delivery', VAST_VIDEO_URL_STREAMING_FORMAT);
        $aErrors = $this->checkVideoFields($aValues);
        if (true === $aErrors) {
            $aErrors = [];
        }

        $companionId = $aValues['vast_companion_banner_id'];
        if ($companionId
            && $companionId !== (int) ($this->getStoredFields($aEntity)['vast_companion_banner_id'] ?? 0)
            && !isset($this->getPossibleCompanions($aEntity)[$companionId])) {
            $aErrors['vast_companion_banner_id'] = 'The banner is a video or is not in the same campaign';
        }

        return $aErrors;
    }

    /**
     * Changes the row of the banner as the form does
     *
     * @param array $aValues The fields of the API, and those of the form that it doesn't have
     */
    protected function prepareVideoApiFields(array $aValues, array &$aEntity, int $dimensions): void
    {
        $aFields = $aValues + array_fill_keys([
            'vast_video_id',
            'vast_video_outgoing_filename',
            'vast_overlay_height',
            'vast_overlay_width',
            'vast_overlay_action',
            'vast_overlay_format',
            'vast_overlay_text_title',
            'vast_overlay_text_description',
            'vast_overlay_text_call',
            'vast_creative_type',
        ], null);
        $aFields['vast_element_type'] = 'singlerow';
        $aFields['vast_companion_banner_id'] ??= 0;
        // Empty as in the form: null would leave the current value in the table of the plugin
        $aFields = array_map(static fn(mixed $value): mixed => $value ?? '', $aFields);

        // Not the one of overlays, which deals with the files uploaded by the form
        self::preprocessForm(!isset($aEntity['bannerid']), $aEntity['bannerid'] ?? null, $aFields, $aEntity);

        $aEntity['width'] = $aEntity['height'] = $dimensions;
        $aEntity['iframe_friendly'] = 0;

        $this->aApiFormFields = $aFields;
    }

    /**
     * @throws RuntimeException
     */
    protected function saveVideoApiFields(int $id): void
    {
        $aVariables = [];
        if (false === $this->processForm(false, $id, $this->aApiFormFields, $aVariables)) {
            throw new RuntimeException('The video could not be saved');
        }
    }

    /**
     * The copy of the fields for the delivery, to avoid a query for each banner
     */
    protected function getStoredFields(array $aEntity): array
    {
        $aFields = empty($aEntity['parameters']) ? null : unserialize($aEntity['parameters'], ['allowed_classes' => false]);

        return is_array($aFields) ? $aFields : [];
    }

    public function getPossibleCompanions($aBannerRow)
    {
        $aParams = [ 'placement_id' => $aBannerRow['campaignid'] ];
        $possibleCompanions = Admin_DA::_getEntities('ad', $aParams, true);
        $selectableCompanions = [ 0 => 'none' ];
        foreach ($possibleCompanions as $currentCompanion) {
            // Only allow linking to banners that are not of type "vast"
            if (!str_contains($currentCompanion['ext_bannertype'], 'vast')) {
                $strNameToDisplay = $currentCompanion['name'] . " (" . $currentCompanion['width'] . "x" . $currentCompanion['height'] . " )";
                $selectableCompanions[$currentCompanion['ad_id'] ] = $strNameToDisplay;
            }
        }
        return $selectableCompanions;
    }


    public function getAllFieldsLabels()
    {
        $labels = [
            'vast_video_type' => "Video type",
            'vast_video_duration' => "Video duration in seconds",
            'vast_net_connection_url' => "RTMP server URL",
            'vast_video_filename' => 'Video filename',
            'vast_video_filename_http' => 'Video URL', // not submitted in the form itself, but string is displayed to
            'vast_video_delivery' => 'Video delivery method',
        ];
        return $labels;
    }

    /**
     * The error of an empty required field, naming it as its label does:
     * the video filename is a URL unless the video is streamed.
     */
    private function getRequiredMessage(string $fieldName, bool $isStreaming): string
    {
        $label = 'vast_video_filename' === $fieldName && !$isStreaming
            ? $this->getFieldLabel('vast_video_filename_http')
            : $this->getFieldLabel($fieldName);

        return (new OX_Translation())->translate($GLOBALS['strXRequiredField'], [$label]);
    }

    public function getFieldLabel($fieldName)
    {
        $labels = $this->getAllFieldsLabels();
        return $labels[$fieldName];
    }

    /**
     * Set a given form field "required". We can't use the required feature of quickform,
     * because this form is JS based, and depending on the selection, fields might not be required.
     *
     *  This function is used to define which fields are required ($element)
     *  and when they are required: when $fieldNameWhenRequired == $fieldValueWhenRequired
     *
     * @param $form
     * @param $element array of info that is being passed to QuickForm->addElement
     * @param $fieldNameWhenRequired string
     * @param $fieldValueWhenRequired string
     */
    public function addFormRequiredElement(&$form, $element, $fieldNameWhenRequired = null, $fieldValueWhenRequired = null)
    {
        // add the red star in the name
        $element[2] = $this->getLabelWithRequiredStar($element[2]);

        // we do not add the element as "required" in the form, as we need to test which fields
        // are required depending on overlay types, video delivery types, etc.
        call_user_func_array([$form, 'addElement'], $element);

        $fieldName = $element[1];
        $this->setElementIsRequired($fieldName, $fieldNameWhenRequired, $fieldValueWhenRequired);
    }

    public function getLabelWithRequiredStar($label)
    {
        return $label . ' <font color="red">*</font>';
    }
    public function setElementIsRequired($fieldName, $fieldNameWhenRequired, $fieldValueWhenRequired)
    {
        $this->requiredElement[] = [ $fieldName, $fieldNameWhenRequired, $fieldValueWhenRequired];

        // The same check in the browser, which skips the fields hidden for the options chosen
        if ($this->form instanceof OA_Admin_UI_Component_Form) {
            $this->form->addClientRule(
                $fieldName,
                $this->getRequiredMessage($fieldName, $this->isStreaming),
                'required',
                null,
                $fieldNameWhenRequired,
                $fieldValueWhenRequired,
            );
        }
    }

    public function addVastParametersToForm(&$form, &$bannerRow, $isNewBanner)
    {
        $form->addElement('hidden', 'vast_element_type', "singlerow");

        $this->addVastVideoUrlFields($form, $bannerRow, $isNewBanner);

        // hide these for now - the player ignores them anyway - atm
        $form->addElement('hidden', 'vast_video_bitrate', "vast_video_bitrate");
        $form->addElement('hidden', 'vast_video_width', "vast_video_width");
        $form->addElement('hidden', 'vast_video_height', "vast_video_height");

        if ($isNewBanner) {
            $bannerRow['vast_video_bitrate'] = '400';
            $bannerRow['vast_video_width'] = '640';
            $bannerRow['vast_video_height'] = '480';
        }
    }

    public function addThirdPartyImpressionTracking(&$form)
    {
        $form->addElement('header', 'thirdpartyimp_title', 'Third party impression tracking');
        $form->addElement('html', 'thirdpartyimp_help', '
        	When a video ad is displayed, Revive Adserver will record the ad impression.
        	You can also specify a URL to a third party 1x1 transparent pixel.
        	The URL can contain any of the supported <a href="http://documentation.revive-adserver.com/display/DOCS/Magic+Macros" target="_blank">magic macros</a>.
        					');

        $form->addElement(
            'text',
            'vast_thirdparty_impression',
            'Impression tracking beacon URL <br>(incl. http://)',
        );
    }


    public function addVastCompanionsToForm(&$form, $selectableCompanions)
    {
        $form->addElement('header', 'companion_status', "Companion banner");
        $doCampaigns = OA_Dal::factoryDO('campaigns');
        $doCampaigns->campaignid = $GLOBALS['campaignid'];
        $doCampaigns->find();
        $doCampaigns->fetch();
        if (OX_Util_Utils::getCampaignType($doCampaigns->priority) == OX_CAMPAIGN_TYPE_CONTRACT_NORMAL) {
            $form->addElement(
                'html',
                'companion_help_contract',
                '<br/><b>Note:</b> Revive Adserver currently doesn\'t support the display of a companion banner for "Contract" campaigns.
                             <br/>If you wish to display a companion banner, please select a "Remnant" or "Override" campaign.',
            );

            return;
        }
        $helpLinkPlayer = VideoAdsHelper::getHelpLinkVideoPlayerConfig();

        $form->addElement('html', 'companion_help', 'To associate a companion banner to this video ad, select a banner from the companion banner dropdown. This banner will appear for the duration of the video ad. <br/>
        					You will need to specify where this companion banner appears on the page while setting up your video ad in the video player plugin configuration. <a href="' . $helpLinkPlayer . '" target="_blank">Learn more</a>
        					');

        $form->addElement('select', 'vast_companion_banner_id', 'Companion banner', $selectableCompanions);
    }


    public function addVastHardcodedDimensionsToForm(&$form, &$bannerRow, $dimension)
    {
        $bannerRow['width'] = $dimension;
        $bannerRow['height'] = $dimension;
        $form->addElement('hidden', 'width');
        $form->addElement('hidden', 'height');
    }

    public function addIntroductionInlineHelp(&$form)
    {
        $helpString = $this->getHelpAdTypeDescription();
        $crossdomainUrl = MAX_commonConstructDeliveryUrl('crossdomain.xml');
        // because flash apps look at http://domain/crossdomain.xml, we need to construct this URL and keep only the hostname
        $crossdomainUrl = parse_url($crossdomainUrl);
        $crossdomainUrl = $crossdomainUrl['scheme'] . '://' . $crossdomainUrl['host'] . '/crossdomain.xml';

        $helpString .= "<br/><br/>To setup your " . $this->getBannerShortName() . ", you will need to:
        <ul style='list-style-type:decimal;padding-left:20px;padding-top:5px'>
        <li>Enter the information about your ad in the form below.</li>
        <li><a href='" . VideoAdsHelper::getHelpLinkOpenXPlugin() . "' target='_blank'>Link this " . $this->getBannerShortName() . " to the desired zone.</a> The zone must be of the type \"" . $this->getZoneToLinkShortName() . "\".</li>
        <li><a href='" . VideoAdsHelper::getHelpLinkVideoPlayerConfig() . "' target='_blank'>Include the zone in the ad schedule of the video player plugin configuration in your webpage.</a></li>
    	</ul>";
        $form->addElement('html', 'video_status_info1', '<span style="font-size:100%;">' . $helpString . '</span>');
    }

    public function addVastVideoUrlFields(&$form, &$bannerRow, $isNewBanner)
    {
        $vastVideoDelivery = $form->getSubmitValue('vast_video_delivery');
        if (empty($vastVideoDelivery)
            && !empty($bannerRow['vast_video_delivery'])) {
            $vastVideoDelivery = $bannerRow['vast_video_delivery'];
        }
        $this->isStreaming = VAST_VIDEO_URL_STREAMING_FORMAT === $vastVideoDelivery;

        if (VAST_VIDEO_URL_STREAMING_FORMAT === $vastVideoDelivery) {
            $videoUrlFormatOptionToRunOnPageLoad = " phpAds_formRtmpStreamingVideoUrlMode();";
            $showVideoDelivery = true;
        } else {
            $showVideoDelivery = false;
            $videoUrlFormatOptionToRunOnPageLoad = " phpAds_formHttpProgressiveVideoUrlMode();";
        }

        $httpVideoUrlString = $this->getLabelWithRequiredStar($this->getFieldLabel('vast_video_filename_http'));
        $videoFilenameString = $this->getLabelWithRequiredStar($this->getFieldLabel('vast_video_filename'));

        // The RTMP server URL only applies to streaming: its row is shown for it alone
        $videoUrlFomatOptionJs = <<<VIDEO_FORMAT_OPTION_JS
            <script>
            function phpAds_formVideoUrlMode(streaming)
            {
                var delivery = document.querySelector('input[type=hidden][name=vast_video_delivery]');
                var url = document.getElementById('vast_net_connection_url');
                var label = document.querySelector('label[for=vast_video_filename]');
                if (delivery) { delivery.value = streaming ? 'streaming' : 'progressive'; }
                if (url) {
                    if (!streaming) { url.value = ''; }
                    (document.querySelector('label[for=vast_net_connection_url]') || url).parentElement.hidden = !streaming;
                }
                if (label) { label.innerHTML = streaming ? '{$videoFilenameString}' : '{$httpVideoUrlString}'; }
            }
            function phpAds_formRtmpStreamingVideoUrlMode() { phpAds_formVideoUrlMode(true); }
            function phpAds_formHttpProgressiveVideoUrlMode() { phpAds_formVideoUrlMode(false); }
            document.querySelectorAll('input[type=radio][name=vast_video_delivery]').forEach(function (radio) {
                radio.addEventListener('change', function () { phpAds_formVideoUrlMode(radio.value === 'streaming'); });
            });
            {$videoUrlFormatOptionToRunOnPageLoad}
            </script>
VIDEO_FORMAT_OPTION_JS;

        if ($showVideoDelivery) {
            $videoUrlFormats[] = $form->createElement(
                'radio',
                'vast_video_delivery',
                '',
                'streaming (RTMP)',
                VAST_VIDEO_URL_STREAMING_FORMAT,
                ['id' => 'video-url-format-streaming', 'onClick' => 'phpAds_formRtmpStreamingVideoUrlMode();' ],
            );

            $videoUrlFormats[] = $form->createElement(
                'radio',
                'vast_video_delivery',
                '',
                'progressive (HTTP)',
                VAST_VIDEO_URL_PROGRESSIVE_FORMAT,
                ['id' => 'video-url-format-progressive', 'onClick' => 'phpAds_formHttpProgressiveVideoUrlMode();' ],
            );
            $this->setElementIsRequired('vast_video_delivery', 'vast_overlay_action', VAST_OVERLAY_CLICK_TO_VIDEO);
            $form->addGroup($videoUrlFormats, 'VideoFormatAction', $this->getLabelWithRequiredStar($this->getFieldLabel('vast_video_delivery')), "<br/>");
        } else {
            $form->addElement('hidden', 'vast_video_delivery', VAST_VIDEO_URL_PROGRESSIVE_FORMAT);
        }

        $this->addFormRequiredElement(
            $form,
            ['text', 'vast_net_connection_url', $this->getFieldLabel('vast_net_connection_url')],
            'vast_video_delivery',
            VAST_VIDEO_URL_STREAMING_FORMAT,
        );
        $this->addFormRequiredElement(
            $form,
            ['text', 'vast_video_filename', $this->getFieldLabel('vast_video_filename')],
            'vast_overlay_action',
            VAST_OVERLAY_CLICK_TO_VIDEO,
        );
        $form->addElement('html', 'jsForVideoFormat', $videoUrlFomatOptionJs);

        $vastVideoType = getVastVideoTypes($bannerRow['vast_video_type'] ?? '');
        // adding empty SELECT entry to ensure users make a decision and select the right Video type
        $vastVideoType = array_merge([ '' => ''], $vastVideoType);

        $this->addFormRequiredElement(
            $form,
            ['select', 'vast_video_type', $this->getFieldLabel('vast_video_type'), $vastVideoType],
            'vast_overlay_action',
            VAST_OVERLAY_CLICK_TO_VIDEO,
        );
        $this->addFormRequiredElement(
            $form,
            ['text', 'vast_video_duration', $this->getFieldLabel('vast_video_duration')],
            'vast_overlay_action',
            VAST_OVERLAY_CLICK_TO_VIDEO,
        );
        $form->addElement('text', 'vast_video_clickthrough_url', "Destination URL (incl. http://) <br />when user clicks on the video");
    }
}
