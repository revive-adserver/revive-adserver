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

namespace RV\Tests\Unit\Plugins\ReviveMailer\Mailer\RvMailerSMTP;

use PHPUnit\Framework\Attributes\Group;
use Plugins_Mailer_rvMailerSMTP_Mailer;
use RV\Tests\TestCase;
use Symfony\Component\Mailer\Transport\TransportInterface;

require_once MAX_PATH . '/lib/OX/Plugin/Component.php';
require_once MAX_PATH . '/lib/RV/Extension/Mailer/AbstractMailer.php';
require_once MAX_PATH . '/plugins_repo/reviveMailer/plugins/mailer/rvMailerSMTP/Mailer.class.php';
#[Group('plg')]
class MailerTest extends TestCase
{
    public function testDsnPreservesCredentialsContainingReservedCharacters(): void
    {
        $user = 'alice@example.test';
        $password = 'p@ss:/?+#&=';
        $GLOBALS['_MAX']['CONF']['rvMailerSMTP'] = [
            'tls' => false,
            'user' => $user,
            'password' => $password,
            'hostname' => 'smtp.example.test',
            'port' => 587,
        ];

        $mailer = new class () extends Plugins_Mailer_rvMailerSMTP_Mailer {
            public function createTransport(): TransportInterface
            {
                return $this->getTransport();
            }
        };
        $mailer->group = 'rvMailerSMTP';

        $transport = $mailer->createTransport();

        $this->assertEquals($user, $transport->getUsername());
        $this->assertEquals($password, $transport->getPassword());
    }
}
