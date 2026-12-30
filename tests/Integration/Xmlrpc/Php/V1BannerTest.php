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

namespace RV\Tests\Integration\Xmlrpc\Php;

use OA_Dal;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * The tests of the Banner webservice API, through the v1 client
 */
#[Group('api')]
#[RunTestsInSeparateProcesses]
class V1BannerTest extends BannerTestCase
{
    protected const API_VERSION = 1;

    public function testExtFields(): void
    {
        $GLOBALS['_MAX']['CONF']['pluginPaths']['plugins'] = '/tests/data/plugins/';
        $GLOBALS['_MAX']['CONF']['pluginGroupComponents']['testBannerTypes'] = 1;

        $doBanners = OA_Dal::factoryDO('banners');
        $doBanners->campaignid = $this->campaignId;
        $doBanners->storagetype = 'html';
        $doBanners->ext_bannertype = 'bannerTypeHtml:testBannerTypes:fieldsHtml';
        $doBanners->parameters = serialize(['title' => 'foo']);

        // This version doesn't have the fields of plugins
        $oBanner = $this->oApi->getBanner($doBanners->insert());
        $this->assertSame('html', $oBanner->storageType);
        $this->assertNull($oBanner->extFields);
    }
}
