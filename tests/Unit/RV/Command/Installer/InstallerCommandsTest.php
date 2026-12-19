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

namespace RV\Tests\Unit\RV\Command\Installer;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use RV\Command\Installer\InstallCommand;
use RV\Command\Installer\UpgradeCommand;
use Symfony\Component\Console\Application;

/**
 * A class for testing that the installer commands can be registered the
 * same way scripts/installer does it.
 *
 * @package    RV_Command
 * @subpackage TestSuite
 */
#[Group('util')]
class InstallerCommandsTest extends TestCase
{
    public function testCommandsAreRegisteredWithNameAndDescription(): void
    {
        $oApplication = new Application();
        $oApplication->add(new InstallCommand());
        $oApplication->add(new UpgradeCommand());

        $this->assertTrue($oApplication->has('install'));
        $this->assertEquals('Install a Revive Adserver instance', $oApplication->get('install')->getDescription());

        $this->assertTrue($oApplication->has('upgrade'));
        $this->assertEquals('Upgrade an existing Revive Adserver instance', $oApplication->get('upgrade')->getDescription());
    }
}
