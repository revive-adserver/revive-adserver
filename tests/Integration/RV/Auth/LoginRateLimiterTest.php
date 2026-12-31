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

namespace RV\Tests\Integration\RV\Auth;

use DataGenerator;
use DateTimeImmutable;
use DateTimeZone;
use OA_DB;
use OA_Dal;
use PHPUnit\Framework\Attributes\Group;
use RV\Auth\LoginRateLimiter;
use RV\Tests\TestCase;

require_once MAX_PATH . '/lib/OA/Dal/DataGenerator.php';

#[Group('dal')]
class LoginRateLimiterTest extends TestCase
{
    private DateTimeImmutable $now;

    protected function setUp(): void
    {
        $this->now = new DateTimeImmutable('2026-12-31 12:00:00', new DateTimeZone('UTC'));

        foreach (['login_attempts', 'login_blocks', 'users'] as $table) {
            OA_DB::singleton()->exec("DELETE FROM {$this->quoteTable($table)}");
        }

        $doUsers = OA_Dal::factoryDO('users');
        $doUsers->username = 'jnovak';
        DataGenerator::generateOne($doUsers);
    }

    public function testManyAddressesOneUser(): void
    {
        $limiter = $this->getLimiter();

        // The user logs in from home
        $limiter->succeed($limiter->begin('jnovak', '9.9.9.9', $this->now), $this->now);

        for ($i = 1; $i <= 10; $i++) {
            $this->assertFalse($limiter->begin('jnovak', "1.1.1.{$i}", $this->now)->refused, "attempt {$i}");
        }

        $this->assertTrue($limiter->begin('jnovak', '1.1.1.11', $this->now)->refused);
        $this->assertTrue($limiter->begin(' JNovak ', '1.1.1.12', $this->now)->refused);

        // Others can log in, and the user from the known address too
        $this->assertFalse($limiter->begin('other', '1.1.1.1', $this->now)->refused);
        $this->assertFalse($limiter->begin('jnovak', '9.9.9.9', $this->now)->refused);

        $aBlocks = $limiter->getActiveBlocks($this->now);
        $this->assertSame([], $aBlocks['ip']);
        $this->assertCount(1, $aBlocks['user']);
        $this->assertSame('jnovak', $aBlocks['user'][0]['username']);
        $this->assertEquals(2, $aBlocks['user'][0]['rejected']);
        $this->assertStringStartsWith('2026-12-31 12:15:00', $aBlocks['user'][0]['expires']);
    }

    public function testManyUsersOneAddress(): void
    {
        $limiter = $this->getLimiter();
        $limiter->succeed($limiter->begin('jnovak', '1.1.1.1', $this->now), $this->now);

        for ($i = 1; $i <= 20; $i++) {
            $this->assertFalse($limiter->begin("user{$i}", '1.1.1.1', $this->now)->refused, "attempt {$i}");
        }

        // Blocked for everyone, even those known to use the address
        $this->assertTrue($limiter->begin('user21', '1.1.1.1', $this->now)->refused);
        $this->assertTrue($limiter->begin('jnovak', '1.1.1.1', $this->now)->refused);
        $this->assertFalse($limiter->begin('user1', '1.1.1.2', $this->now)->refused);

        $aBlocks = $limiter->getActiveBlocks($this->now);
        $this->assertSame([], $aBlocks['user']);
        $this->assertSame('1.1.1.1', $aBlocks['ip'][0]['subject']);
    }

    public function testKnownAddressIsStillLimited(): void
    {
        $limiter = $this->getLimiter(['loginIpMaxFailures' => 12]);
        $limiter->succeed($limiter->begin('jnovak', '1.1.1.1', $this->now), $this->now);

        $allowed = 0;
        while ($allowed < 50 && !$limiter->begin('jnovak', '1.1.1.1', $this->now)->refused) {
            $allowed++;
        }

        $this->assertSame(12, $allowed);
    }

    public function testKnownAddressExpires(): void
    {
        $limiter = $this->getLimiter();
        $limiter->succeed($limiter->begin('jnovak', '9.9.9.9', $this->now), $this->now);
        $this->exhaust($limiter, 'jnovak', $later = $this->now->modify('+31 days'));

        $this->assertTrue($limiter->begin('jnovak', '9.9.9.9', $later)->refused);
        $this->assertFalse($this->getLimiter(['loginKnownIpDays' => 32])->begin('jnovak', '9.9.9.9', $later)->refused);
        $this->assertTrue($this->getLimiter(['loginKnownIpDays' => 0])->begin('jnovak', '9.9.9.9', $later)->refused);
    }

    public function testBlockEnds(): void
    {
        // Shorter and longer than the window
        foreach ([5, 60] as $blockTime) {
            $this->setUp();
            $limiter = $this->getLimiter(['loginUserBlockTime' => $blockTime]);
            $this->exhaust($limiter, 'jnovak', $this->now);

            $this->assertTrue($limiter->begin('jnovak', '2.2.2.2', $this->now->modify('+' . ($blockTime * 60 - 1) . ' seconds'))->refused);

            // All the attempts are available again
            $this->exhaust($limiter, 'jnovak', $this->now->modify('+' . ($blockTime * 60 + 1) . ' seconds'));
        }
    }

    public function testWindow(): void
    {
        $limiter = $this->getLimiter();

        for ($i = 0; $i < 30; $i++) {
            $this->assertFalse($limiter->begin('jnovak', "1.1.1.{$i}", $this->now->modify('+' . (2 * $i) . ' minutes'))->refused);
        }
    }

    public function testRelease(): void
    {
        $limiter = $this->getLimiter(['loginIpMaxFailures' => 5]);
        $this->exhaust($limiter, 'jnovak', $this->now);
        for ($i = 0; $i < 6; $i++) {
            $limiter->begin("user{$i}", '3.3.3.3', $this->now);
        }

        $aBlocks = $limiter->getActiveBlocks($this->now);
        $later = $this->now->modify('+1 minute');
        $this->assertTrue($limiter->release((int) $aBlocks['user'][0]['login_block_id'], $later));
        $this->assertSame([], $limiter->getActiveBlocks($later)['user']);
        $this->assertCount(1, $limiter->getActiveBlocks($later)['ip']);
        $this->assertTrue($limiter->release((int) $aBlocks['ip'][0]['login_block_id'], $later));
        $this->assertFalse($limiter->release((int) $aBlocks['ip'][0]['login_block_id'], $later));

        // Counted from zero, then blocked again
        $later = $later->modify('+1 second');
        $this->assertFalse($limiter->begin('foo', '3.3.3.3', $later)->refused);
        $this->exhaust($limiter, 'jnovak', $later);
    }

    /**
     * Having an account must not help guessing the passwords of the others
     */
    public function testSuccessOnlyForgetsOwnFailures(): void
    {
        $limiter = $this->getLimiter(['loginIpMaxFailures' => 5]);

        for ($i = 0; $i < 5; $i++) {
            $this->assertFalse($limiter->begin("user{$i}", '1.1.1.1', $this->now)->refused);
            $limiter->succeed($this->getLimiter(['loginIpMaxFailures' => 0])->begin('jnovak', '1.1.1.1', $this->now), $this->now);
        }

        $this->assertTrue($limiter->begin('user6', '1.1.1.1', $this->now)->refused);
    }

    public function testSuccessForgetsMistakes(): void
    {
        $limiter = $this->getLimiter();

        for ($i = 0; $i < 9; $i++) {
            $limiter->begin('jnovak', '1.1.1.1', $this->now);
        }
        $limiter->succeed($limiter->begin('jnovak', '1.1.1.1', $this->now), $this->now);

        $this->exhaust($limiter, 'jnovak', $this->now);
    }

    public function testUnknownUsernameIsNotStored(): void
    {
        $limiter = $this->getLimiter();
        $this->exhaust($limiter, 'MySecretPassword', $this->now);

        $aBlocks = $limiter->getActiveBlocks($this->now);
        $this->assertNull($aBlocks['user'][0]['username']);
        $this->assertStringNotContainsStringIgnoringCase('MySecretPassword', serialize($aBlocks));
    }

    /**
     * MySQL finds the user with accents too: it can't be a way around the limit
     */
    public function testEquivalentUsernames(): void
    {
        $limiter = $this->getLimiter();
        $doUsers = OA_Dal::factoryDO('users');
        $doUsers->username = 'jnovák';

        if (!$doUsers->count()) {
            $this->markTestSkipped('The database considers them different');
        }

        $this->exhaust($limiter, 'jnovak', $this->now);
        $this->assertTrue($limiter->begin('jnovák', '2.2.2.2', $this->now)->refused);
    }

    public function testDisabled(): void
    {
        $this->exhaust($this->getLimiter(), 'jnovak', $this->now);
        $limiter = $this->getLimiter(['loginUserMaxFailures' => 0, 'loginIpMaxFailures' => 0]);

        for ($i = 0; $i < 30; $i++) {
            $this->assertFalse($limiter->begin('jnovak', '1.1.1.1', $this->now)->refused);
        }
        $this->assertSame(['user' => [], 'ip' => []], $limiter->getActiveBlocks($this->now));
    }

    public function testInvalidSettingsUseDefaults(): void
    {
        $this->exhaust($this->getLimiter(['loginUserMaxFailures' => 'foo', 'loginUserWindow' => '-1', 'loginUserBlockTime' => '']), 'jnovak', $this->now);
    }

    public function testMissingAddress(): void
    {
        $limiter = $this->getLimiter(['loginIpMaxFailures' => 1]);
        for ($i = 0; $i < 3; $i++) {
            $this->assertFalse($limiter->begin("user{$i}", '', $this->now)->refused);
        }
    }

    public function testPrune(): void
    {
        $limiter = $this->getLimiter();
        $limiter->succeed($limiter->begin('jnovak', '9.9.9.9', $this->now), $this->now);
        $this->exhaust($limiter, 'jnovak', $this->now);

        $limiter->prune($this->now);
        $this->assertSame([11, 1], [$this->countRows('login_attempts'), $this->countRows('login_blocks')]);

        $limiter->prune($this->now->modify('+1 day'));
        $this->assertSame([1, 0], [$this->countRows('login_attempts'), $this->countRows('login_blocks')]);

        $limiter->prune($this->now->modify('+31 days'));
        $this->assertSame(0, $this->countRows('login_attempts'));
    }

    /**
     * As while upgrading, before the tables are created
     */
    public function testMissingTables(): void
    {
        $aTable = $GLOBALS['_MAX']['CONF']['table'];
        $GLOBALS['_MAX']['CONF']['table']['login_attempts'] = 'missing';
        $GLOBALS['_MAX']['CONF']['table']['login_blocks'] = 'missing';

        try {
            $limiter = $this->getLimiter();
            $attempt = $limiter->begin('jnovak', '1.1.1.1', $this->now);
            $this->assertFalse($attempt->refused);
            $limiter->succeed($attempt, $this->now);
            $limiter->prune($this->now);
        } finally {
            $GLOBALS['_MAX']['CONF']['table'] = $aTable;
        }
    }

    /**
     * Checks that ten failures, from as many addresses, are allowed and block the user
     */
    private function exhaust(LoginRateLimiter $limiter, string $username, DateTimeImmutable $now): void
    {
        for ($i = 1; $i <= 10; $i++) {
            $this->assertFalse($limiter->begin($username, "5.5.5.{$i}", $now)->refused, "attempt {$i}");
        }
        $this->assertTrue($limiter->begin($username, '5.5.5.11', $now)->refused);
    }

    private function getLimiter(array $aSettings = []): LoginRateLimiter
    {
        return new LoginRateLimiter(['security' => $aSettings]);
    }

    private function countRows(string $table): int
    {
        return (int) OA_DB::singleton()->queryOne("SELECT COUNT(*) FROM {$this->quoteTable($table)}");
    }

    private function quoteTable(string $table): string
    {
        return OA_DB::singleton()->quoteIdentifier($GLOBALS['_MAX']['CONF']['table']['prefix'] . $table, true);
    }
}
