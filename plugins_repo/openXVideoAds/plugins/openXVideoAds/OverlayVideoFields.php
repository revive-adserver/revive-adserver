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

namespace RV_Plugins\openXVideoAds;

use RV\Extension\Api\ApiDescription;
use RV\Extension\Api\ApiFile;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * The fields of the overlay video ads in the API: the same as the form, with the names it uses. The
 * destination URL and the HTML are fields of all banners
 */
final class OverlayVideoFields
{
    use VideoFieldsTrait;

    #[Assert\NotBlank]
    #[Assert\Choice(callback: 'getFormats')]
    #[ApiDescription('What the overlay is made of. The HTML is the htmlTemplate of the banner')]
    public ?string $vast_overlay_format = null;

    #[ApiDescription('The image, required for image overlays')]
    public ?ApiFile $image_overlay_upload = null;

    #[ApiDescription('The title of text overlays')]
    public ?string $vast_overlay_text_title = null;

    #[ApiDescription('The description of text overlays, up to two lines')]
    public ?string $vast_overlay_text_description = null;

    #[ApiDescription('The call to action of text overlays')]
    public ?string $vast_overlay_text_call = null;

    #[Assert\NotBlank]
    #[Assert\Choice(choices: [VAST_OVERLAY_CLICK_TO_PAGE, VAST_OVERLAY_CLICK_TO_VIDEO])]
    #[ApiDescription('What a click does: open the url of the banner, or play the video, whose filename, type and duration are then required')]
    public ?string $vast_overlay_action = null;

    #[ApiDescription('The URL of the video, or its filename when it is streamed')]
    public ?string $vast_video_filename = null;

    #[Assert\Choice(callback: 'getVideoTypes')]
    #[ApiDescription('The type of the video')]
    public ?string $vast_video_type = null;

    #[ApiDescription('The duration of the video, in seconds')]
    public ?int $vast_video_duration = null;

    /**
     * @return list<string> The formats that are enabled
     */
    public static function getFormats(): array
    {
        return array_keys(array_filter([
            VAST_OVERLAY_FORMAT_IMAGE => getVideoOverlaySetting('isVastOverlayAsImageEnabled'),
            VAST_OVERLAY_FORMAT_TEXT => getVideoOverlaySetting('isVastOverlayAsTextEnabled'),
            VAST_OVERLAY_FORMAT_HTML => getVideoOverlaySetting('isVastOverlayAsHtmlEnabled'),
        ]));
    }
}
