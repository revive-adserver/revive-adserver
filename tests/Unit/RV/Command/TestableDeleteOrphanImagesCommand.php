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

namespace RV\Tests\Unit\RV\Command;

use RV\Command\DeleteOrphanImagesCommand;

class TestableDeleteOrphanImagesCommand extends DeleteOrphanImagesCommand
{
    public static function appendBannerImageReferencesForTest(array &$references, array $banner): void
    {
        parent::appendBannerImageReferences($references, $banner);
    }
}
