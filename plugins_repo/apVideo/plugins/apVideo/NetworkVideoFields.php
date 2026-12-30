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

namespace RV_Plugins\apVideo;

use RV\Extension\Api\ApiDescription;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * The fields of the network video ads in the API
 */
final class NetworkVideoFields
{
    #[Assert\NotBlank]
    #[ApiDescription('The VAST URL of the ad network')]
    public ?string $vast_url = null;
}
