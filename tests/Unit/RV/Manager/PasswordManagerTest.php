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

namespace RV\Tests\Unit\RV\Manager;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use DataObjects_Users;
use RV\Manager\PasswordManager;

require_once MAX_PATH . '/lib/max/Dal/DataObjects/Users.php';
#[Group('cor')]
class PasswordManagerTest extends TestCase
{
    public function testPasswordHash(): void
    {
        // Bcrypt len is fixed
        $this->assertEquals(60, strlen(PasswordManager::getPasswordHash('foo')));
    }

    public function testVerifyPassword(): void
    {
        $this->assertFalse(PasswordManager::verifyPassword('foo', '$1a$10$OZe5LhPJaaKGlCZvR8sNteY.aWZXvrLbQRSguIOM1nsqUegaRfgx2'));
        $this->assertFalse(PasswordManager::verifyPassword('foo', '$2y$9$OZe5LhPJaaKGlCZvR8sNteY.aWZXvrLbQRSguIOM1nsqUegaRfgx2'));
        $this->assertFalse(PasswordManager::verifyPassword('foo', '$2y$10$OZe5LhPJaaKGlCZvR8sNteY.aWZXvrLbQRSguIOM1nsqUegaRfgx3'));
        $this->assertFalse(PasswordManager::verifyPassword('bar', '$2y$10$OZe5LhPJaaKGlCZvR8sNteY.aWZXvrLbQRSguIOM1nsqUegaRfgx2'));

        $this->assertTrue(PasswordManager::verifyPassword('foo', '$2y$10$OZe5LhPJaaKGlCZvR8sNteY.aWZXvrLbQRSguIOM1nsqUegaRfgx2'));
    }

    public function testNeedsRehash(): void
    {
        $doUser = $this->createPartialMock(DataObjects_Users::class, ['update']);

        $doUser->password = \password_hash('foo', PASSWORD_BCRYPT);
        $this->assertFalse(PasswordManager::needsRehash($doUser));

        $doUser->password = \password_hash('foo', PASSWORD_BCRYPT, ['cost' => 4]);
        $this->assertTrue(PasswordManager::needsRehash($doUser));
    }

    public function testUpdateHash(): void
    {
        $doUser = $this->createPartialMock(DataObjects_Users::class, ['update']);
        $doUser->expects($this->once())->method('update');

        $doUser->password = \password_hash('foo', PASSWORD_BCRYPT, ['cost' => 4]);
        PasswordManager::updateHash($doUser, 'foo');
    }
}
