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
 * The fields of the inline video ads in the API
 */
final class InlineVideoFields
{
    use VideoFieldsTrait;

    #[Assert\NotBlank]
    #[ApiDescription('The URL of the video, or its filename when it is streamed')]
    public ?string $vast_video_filename = null;

    #[Assert\NotBlank]
    #[Assert\Choice(callback: 'getVideoTypes')]
    #[ApiDescription('The type of the video')]
    public ?string $vast_video_type = null;

    #[Assert\NotBlank]
    #[ApiDescription('The duration of the video, in seconds')]
    public ?int $vast_video_duration = null;
}
