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

namespace RV\Tests\Unit\OA\Admin;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use Language_Loader;
use OA_ServiceLocator;
use DataObjects_Users;

require_once MAX_PATH . '/lib/max/language/Loader.php';
require_once MAX_PATH . '/lib/OA/Admin/PasswordRecovery.php';
require_once MAX_PATH . '/lib/max/Dal/DataObjects/Users.php';
#[Group('admin')]
class PasswordRecoveryTest extends TestCase
{
    private $previousDal;
    private $dal;
    private $page;

    protected function setUp(): void
    {
        Language_Loader::load();
        $locator = OA_ServiceLocator::instance();
        $this->previousDal = $locator->get('OA_Dal_PasswordRecovery');
        $this->dal = new OA_Dal_PasswordRecovery_TestDouble();
        $locator->register('OA_Dal_PasswordRecovery', $this->dal);
        $this->page = new OA_Admin_PasswordRecovery_TestDouble();
    }

    protected function tearDown(): void
    {
        $locator = OA_ServiceLocator::instance();
        $locator->remove('OA_Dal_PasswordRecovery');
        if ($this->previousDal !== false) {
            $locator->register('OA_Dal_PasswordRecovery', $this->previousDal);
        }
        Language_Loader::load();
    }

    public function testMissingIdDisplaysRequestFormWithoutLookingUpUser(): void
    {
        $this->page->handleGet([]);

        $this->assertEquals([['header', false], ['request', ''], ['footer']], $this->page->events);
        $this->assertEquals([], $this->dal->ids);
    }

    public function testUnknownOrExpiredIdDisplaysErrorWithoutReadingNullUser(): void
    {
        $this->page->handleGet(['id' => 'expired']);

        $this->assertEquals(['expired'], $this->dal->ids);
        $this->assertEquals(
            [['header', false], ['request', $GLOBALS['strPwdRecWrongExpired']], ['footer']],
            $this->page->events,
        );
    }

    public function testValidIdDisplaysResetFormForUser(): void
    {
        $user = new DataObjects_Users();
        $user->language = 'en';
        $user->password = 'existing-hash';
        $this->dal->user = $user;

        $this->page->handleGet(['id' => 'valid']);

        $this->assertEquals(
            [['header', false], ['reset', 'valid', $user], ['footer']],
            $this->page->events,
        );
    }

    public function testUserWithoutPasswordDisplaysWelcomeAndResetForm(): void
    {
        $user = new DataObjects_Users();
        $user->language = 'en';
        $user->password = '';
        $this->dal->user = $user;

        ob_start();
        try {
            $this->page->handleGet(['id' => 'welcome']);
        } finally {
            ob_end_clean();
        }

        $this->assertEquals(
            [['header', true], ['message', $GLOBALS['strWelcomeSetPassword']], ['reset', 'welcome', $user], ['footer']],
            $this->page->events,
        );
    }
}
