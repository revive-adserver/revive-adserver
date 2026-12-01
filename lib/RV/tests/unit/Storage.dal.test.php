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

use League\Flysystem\Config;
use League\Flysystem\Filesystem;
use League\Flysystem\UnableToCopyFile;
use League\Flysystem\UnableToReadFile;
use RV\Bridge\Flysystem\SqlStoredBannerAdapter;

require_once MAX_PATH . '/www/admin/lib-storage.inc.php';

class Test_RV_Storage extends UnitTestCase
{
    private array $filenames = ['flysystem-test.png', 'flysystem-copy.png', 'flysystem-moved.png'];

    public function tearDown()
    {
        $filesystem = new Filesystem(new SqlStoredBannerAdapter());
        foreach ($this->filenames as $filename) {
            $filesystem->delete($filename);
        }
    }

    public function testSqlImageLifecycle()
    {
        $contents = "image\0bytes\xff";
        $name = phpAds_ImageStore('sql', $this->filenames[0], $contents);
        $this->assertEqual($name, $this->filenames[0]);
        $this->assertEqual(phpAds_ImageRetrieve('sql', $name), $contents);
        $this->assertEqual(phpAds_ImageSize('sql', $name), strlen($contents));

        $duplicate = phpAds_ImageDuplicate('sql', $name);
        $this->assertTrue(is_string($duplicate));
        if (is_string($duplicate)) {
            $this->filenames[] = $duplicate;
            $this->assertNotEqual($duplicate, $name);
            $this->assertEqual(phpAds_ImageRetrieve('sql', $duplicate), $contents);
        }

        $this->assertEqual(phpAds_ImageStore('sql', $name, 'replacement', true), $name);
        $this->assertEqual(phpAds_ImageRetrieve('sql', $name), 'replacement');
        $this->assertTrue(phpAds_ImageDelete('sql', $name));
        $this->assertFalse(phpAds_ImageDelete('sql', $name));
        $this->assertIdentical(phpAds_ImageRetrieve('sql', $name), false);
        $this->assertIdentical(phpAds_ImageSize('sql', $name), false);
        $this->assertIdentical(phpAds_ImageDuplicate('sql', $name), false);
    }

    public function testStoreFailureIsLogged()
    {
        $aConf = &$GLOBALS['_MAX']['CONF'];
        $oContainer = $GLOBALS['_MAX']['DI'];
        $aLogConf = $aConf['log'];
        $logFile = MAX_PATH . '/var/test-image-store.log';
        @unlink($logFile);

        // The images folder can't be created below a regular file
        $oFailing = new Symfony\Component\DependencyInjection\ContainerBuilder();
        $oFailing->set('filesystem', new Filesystem(new League\Flysystem\Local\LocalFilesystemAdapter('/dev/null/images', null, LOCK_EX, League\Flysystem\Local\LocalFilesystemAdapter::DISALLOW_LINKS, null, true)));
        $GLOBALS['_MAX']['DI'] = $oFailing;
        $aConf['log']['enabled'] = true;
        $aConf['log']['type'] = 'file';
        $aConf['log']['name'] = basename($logFile);
        $aConf['log']['priority'] = PEAR_LOG_ERR;

        try {
            $this->assertFalse(phpAds_ImageStore('web', 'banner.png', 'image'));
        } finally {
            $GLOBALS['_MAX']['DI'] = $oContainer;
            $aConf['log'] = $aLogConf;
        }

        $log = (string) @file_get_contents($logFile);
        @unlink($logFile);
        $this->assertPattern('/\[\s*error\]\s+Unable to store web image \w+\.png: /', $log);
    }

    public function testSqlCopyAndMoveOverwriteDestination()
    {
        $filesystem = new Filesystem(new SqlStoredBannerAdapter());
        $filesystem->write($this->filenames[0], 'source');
        $filesystem->write($this->filenames[1], 'old destination');
        $filesystem->copy($this->filenames[0], $this->filenames[1]);
        $this->assertEqual($filesystem->read($this->filenames[1]), 'source');
        $filesystem->write($this->filenames[2], 'old destination');
        $filesystem->move($this->filenames[1], $this->filenames[2]);
        $this->assertFalse($filesystem->fileExists($this->filenames[1]));
        $this->assertEqual($filesystem->read($this->filenames[2]), 'source');
        $filesystem->write($this->filenames[2], 'source');
        $this->assertEqual($filesystem->read($this->filenames[2]), 'source');
    }

    public function testMissingSqlFilesThrowFlysystemExceptions()
    {
        $adapter = new SqlStoredBannerAdapter();
        $this->expectException(UnableToReadFile::class);
        $adapter->read('flysystem-missing.png');
    }

    public function testMissingSqlCopyDoesNotCreateDestination()
    {
        $adapter = new SqlStoredBannerAdapter();
        try {
            $adapter->copy('flysystem-missing.png', $this->filenames[1], new Config());
            $this->fail('Copying a missing image must fail.');
        } catch (UnableToCopyFile) {
            $this->assertFalse($adapter->fileExists($this->filenames[1]));
        }
    }
}
