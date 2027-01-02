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
use OA_Dll_BannerInfo;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * The tests of the Banner webservice API, through the v2 client
 */
#[Group('api')]
#[RunTestsInSeparateProcesses]
class V2BannerTest extends BannerTestCase
{
    protected const API_VERSION = 2;

    public function testExtBannerType(): void
    {
        $type = 'bannerTypeHtml:testBannerTypes:customHtml';
        $GLOBALS['_MAX']['CONF']['pluginPaths']['plugins'] = '/tests/data/plugins/';
        $GLOBALS['_MAX']['CONF']['pluginGroupComponents']['testBannerTypes'] = 1;

        $oBanner = new OA_Dll_BannerInfo();
        $oBanner->campaignId = $this->campaignId;
        $oBanner->storageType = 'html';
        $oBanner->extBannerType = $type;
        $oBanner->htmlTemplate = 'foobar';
        $bannerId = $this->oApi->addBanner($oBanner);
        $this->assertNotEmpty($bannerId);

        // What is read can be sent back
        $oBanner = $this->oApi->getBanner($bannerId);
        $this->assertSame($type, $oBanner->extBannerType);
        $this->assertTrue($this->oApi->modifyBanner($oBanner));
        $this->assertSame($type, $this->oApi->getBanner($bannerId)->extBannerType);

        $oBanner->extBannerType = 'foo';
        $this->assertApiFault(fn () => $this->oApi->modifyBanner($oBanner), 'is not an available type of html banners: foo');
    }

    public function testExtFields(): void
    {
        $type = 'bannerTypeHtml:testBannerTypes:fieldsHtml';
        $GLOBALS['_MAX']['CONF']['pluginPaths']['plugins'] = '/tests/data/plugins/';
        $GLOBALS['_MAX']['CONF']['pluginGroupComponents']['testBannerTypes'] = 1;

        $aTypes = array_column($this->oApi->getBannerTypes(), null, 'extBannerType');
        $this->assertEquals(
            ['name' => 'colour', 'type' => 'string', 'required' => false, 'options' => ['red', 'green'], 'default' => 'red'],
            $aTypes[$type]['extFields'][1],
        );

        $content = random_bytes(100) . "\0";
        $oBanner = new OA_Dll_BannerInfo();
        $oBanner->campaignId = $this->campaignId;
        $oBanner->storageType = 'html';
        $oBanner->width = 100;
        $oBanner->extBannerType = $type;
        $oBanner->extFields = [
            'title' => 'àè <b>&amp;',
            'count' => 3,
            'loop' => true,
            'video' => ['filename' => 'foo.mp4', 'content' => $content],
        ];
        $bannerId = $this->oApi->addBanner($oBanner);
        $this->assertNotEmpty($bannerId);
        $this->assertSame(md5($content), OA_Dal::staticGetDO('banners', $bannerId)->htmltemplate);

        // What is read can be sent back
        $oBanner = $this->oApi->getBanner($bannerId);
        $aExpected = ['title' => 'àè <b>&amp;', 'colour' => 'red', 'count' => 3, 'loop' => true, 'video' => ['filename' => 'foo.mp4']];
        $this->assertEquals($aExpected, $oBanner->extFields);
        $this->assertTrue($this->oApi->modifyBanner($oBanner));
        $this->assertEquals($aExpected, $this->oApi->getBanner($bannerId)->extFields);

        $oBanner->extFields = ['colour' => 'blue'];
        $this->assertApiFault(fn () => $this->oApi->modifyBanner($oBanner), 'must be one of the enum: red, green');
    }
}
