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
use Symfony\Component\Validator\Constraints as Assert;

/**
 * The fields that all the video ads have in the API, with the names of the form. The filename, type
 * and duration are in each class, as they are not always required
 */
trait VideoFieldsTrait
{
    #[Assert\Choice(choices: [VAST_VIDEO_URL_PROGRESSIVE_FORMAT, VAST_VIDEO_URL_STREAMING_FORMAT])]
    #[ApiDescription('Whether the video is downloaded (HTTP) or streamed (RTMP)')]
    public ?string $vast_video_delivery = VAST_VIDEO_URL_PROGRESSIVE_FORMAT;

    #[ApiDescription('The URL of the RTMP server, required when the video is streamed')]
    public ?string $vast_net_connection_url = null;

    #[ApiDescription('The bitrate of the video, in kbps')]
    public ?int $vast_video_bitrate = 400;

    #[ApiDescription('The width of the video')]
    public ?int $vast_video_width = 640;

    #[ApiDescription('The height of the video')]
    public ?int $vast_video_height = 480;

    #[ApiDescription('The destination URL when the video is clicked')]
    public ?string $vast_video_clickthrough_url = null;

    #[ApiDescription('The URL of a third party impression beacon')]
    public ?string $vast_thirdparty_impression = null;

    #[ApiDescription('The ID of the companion banner, from the same campaign')]
    public ?int $vast_companion_banner_id = null;

    /**
     * @return list<string>
     */
    public static function getVideoTypes(): array
    {
        return array_keys(getVastVideoTypes());
    }
}
