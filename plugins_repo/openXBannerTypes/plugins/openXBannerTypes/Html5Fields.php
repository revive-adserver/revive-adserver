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

namespace RV_Plugins\openXBannerTypes;

use RV\Extension\Api\ApiDescription;
use RV\Extension\Api\ApiFile;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * The fields of the HTML5 banners in the API
 */
final class Html5Fields
{
    #[Assert\NotBlank]
    #[ApiDescription('The ZIP package: the banner needs a width and a height when it has no size')]
    public ?ApiFile $html5zip = null;
}
