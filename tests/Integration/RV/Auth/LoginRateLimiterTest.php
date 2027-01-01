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
use DateTimeInterface;
use DateTimeZone;
use MAX_Dal_Admin_LoginAttempts;
use OA_DB;
use OA_Dal;
use PHPUnit\Framework\Attributes\Group;
use RV\Auth\LoginAttempt;
use RV\Auth\LoginRateLimiter;
use RV\Tests\TestCase;
use RuntimeException;

require_once MAX_PATH . '/lib/OA/Dal/DataGenerator.php';
require_once MAX_PATH . '/lib/max/Dal/Admin/LoginAttempts.php';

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
            $this->assertFalse($this->isRefused($limiter, 'jnovak', "1.1.1.{$i}", $this->now), "attempt {$i}");
        }

        $this->assertTrue($this->isRefused($limiter, 'jnovak', '1.1.1.11', $this->now));
        $this->assertTrue($this->isRefused($limiter, ' JNovak ', '1.1.1.12', $this->now));

        // Others can log in, and the user from the known address too
        $this->assertFalse($this->isRefused($limiter, 'other', '1.1.1.1', $this->now));
        $this->assertFalse($this->isRefused($limiter, 'jnovak', '9.9.9.9', $this->now));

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
            $this->assertFalse($this->isRefused($limiter, "user{$i}", '1.1.1.1', $this->now), "attempt {$i}");
        }

        // Blocked for everyone, even those known to use the address
        $this->assertTrue($this->isRefused($limiter, 'user21', '1.1.1.1', $this->now));
        $this->assertTrue($this->isRefused($limiter, 'jnovak', '1.1.1.1', $this->now));
        $this->assertFalse($this->isRefused($limiter, 'user1', '1.1.1.2', $this->now));

        $aBlocks = $limiter->getActiveBlocks($this->now);
        $this->assertSame([], $aBlocks['user']);
        $this->assertSame('1.1.1.1', $aBlocks['ip'][0]['subject']);
    }

    public function testKnownAddressIsStillLimited(): void
    {
        // By its own limit, by that of the user if it's lower or the only one
        foreach ([5 => 5, 20 => 10, 0 => 10] as $ipLimit => $expected) {
            $this->setUp();
            $limiter = $this->getLimiter(['loginIpMaxFailures' => $ipLimit]);
            $limiter->succeed($limiter->begin('jnovak', '1.1.1.1', $this->now), $this->now);

            $allowed = 0;
            while ($allowed < 50 && !$this->isRefused($limiter, 'jnovak', '1.1.1.1', $this->now)) {
                $allowed++;
            }

            $this->assertSame($expected, $allowed);
        }
    }

    /**
     * Those who attack a user must not use up the attempts of the known addresses
     */
    public function testKnownAddressHasItsOwnCount(): void
    {
        $limiter = $this->getLimiter();
        $limiter->succeed($limiter->begin('jnovak', '9.9.9.9', $this->now), $this->now);
        $this->exhaust($limiter, 'jnovak', $this->now);

        for ($i = 0; $i < 10; $i++) {
            $this->assertFalse($limiter->isBlocked('jnovak', '9.9.9.9', $this->now));
            $this->assertFalse($this->isRefused($limiter, 'jnovak', '9.9.9.9', $this->now), "attempt {$i}");
        }
        $this->assertTrue($this->isRefused($limiter, 'jnovak', '9.9.9.9', $this->now));

        $this->assertEquals(2, $limiter->getActiveBlocks($this->now)['user'][0]['rejected']);

        // Unblocking the user is enough
        $later = $this->now->modify('+1 minute');
        $limiter->release((int) $limiter->getActiveBlocks($later)['user'][0]['login_block_id'], $later);
        $this->assertFalse($this->isRefused($limiter, 'jnovak', '9.9.9.9', $later->modify('+1 second')));
    }

    /**
     * Attempts in progress might fail: no more than the limit can be, but a
     * lasting block needs actual failures
     */
    public function testAttemptsInProgress(): void
    {
        foreach (['unknown', 'known'] as $address) {
            $this->setUp();
            $limiter = $this->getLimiter();

            if ('known' === $address) {
                $limiter->succeed($limiter->begin('jnovak', '1.1.1.1', $this->now), $this->now);
            }

            $aAttempts = [];
            for ($i = 0; $i < 10; $i++) {
                $aAttempts[] = $attempt = $limiter->begin('jnovak', '1.1.1.1', $this->now);
                $this->assertFalse($attempt->refused, "{$address}, attempt {$i}");
            }

            $this->assertTrue($limiter->begin('jnovak', '1.1.1.1', $this->now)->refused);
            $this->assertFalse($limiter->isBlocked('jnovak', '1.1.1.1', $this->now));
            $this->assertSame(['user' => [], 'ip' => []], $limiter->getActiveBlocks($this->now));

            // As soon as one ends, there's room for another
            $limiter->succeed(array_pop($aAttempts), $this->now);
            $aAttempts[] = $attempt = $limiter->begin('jnovak', '1.1.1.1', $this->now);
            $this->assertFalse($attempt->refused);

            foreach ($aAttempts as $attempt) {
                $limiter->fail($attempt);
            }
            $this->assertTrue($limiter->begin('jnovak', '1.1.1.1', $this->now)->refused);
            $this->assertCount(1, $limiter->getActiveBlocks($this->now)['user']);
        }
    }

    public function testManyUsersInProgress(): void
    {
        $limiter = $this->getLimiter(['loginIpMaxFailures' => 3]);
        for ($i = 0; $i < 3; $i++) {
            $this->assertFalse($limiter->begin("user{$i}", '1.1.1.1', $this->now)->refused);
        }

        $this->assertTrue($limiter->begin('user4', '1.1.1.1', $this->now)->refused);
        $this->assertSame([], $limiter->getActiveBlocks($this->now)['ip']);
    }

    public function testWaitsForAttemptsInProgress(): void
    {
        $conf = ['security' => ['loginUserMaxFailures' => 1]];
        $first = (new LoginRateLimiter($conf))->begin('jnovak', '1.1.1.1');
        $dal = new class ($first) extends MAX_Dal_Admin_LoginAttempts {
            public int $added = 0;

            public function __construct(private readonly LoginAttempt $first)
            {
                parent::__construct();
            }

            public function addAttempt(string $usernameHash, string $ip, DateTimeInterface $now): int
            {
                // The first attempt ends while the other one is waiting
                if (3 === ++$this->added) {
                    $this->markSuccessful($this->first->id, $this->first->usernameHash, $this->first->ip, $now);
                }

                return parent::addAttempt($usernameHash, $ip, $now);
            }
        };

        $this->assertFalse((new LoginRateLimiter($conf, $dal))->begin('jnovak', '1.1.1.1')->refused);
        $this->assertSame(3, $dal->added);
    }

    /**
     * If PHP stopped while checking the password, it might have been wrong
     */
    public function testUnfinishedAttemptsAreFailures(): void
    {
        $limiter = $this->getLimiter();
        for ($i = 0; $i < 10; $i++) {
            $limiter->begin('jnovak', "1.1.1.{$i}", $this->now);
        }

        $later = $this->now->modify('+61 seconds');
        $this->assertTrue($this->isRefused($limiter, 'jnovak', '2.2.2.2', $later));
        $this->assertCount(1, $limiter->getActiveBlocks($later)['user']);
    }

    public function testKnownAddressExpires(): void
    {
        $limiter = $this->getLimiter();
        $limiter->succeed($limiter->begin('jnovak', '9.9.9.9', $this->now), $this->now);
        $this->exhaust($limiter, 'jnovak', $later = $this->now->modify('+31 days'));

        $this->assertTrue($this->isRefused($limiter, 'jnovak', '9.9.9.9', $later));
        $this->assertFalse($this->isRefused($this->getLimiter(['loginKnownIpDays' => 32]), 'jnovak', '9.9.9.9', $later));
        $this->assertTrue($this->isRefused($this->getLimiter(['loginKnownIpDays' => 0]), 'jnovak', '9.9.9.9', $later));
    }

    public function testBlockEnds(): void
    {
        // Shorter and longer than the window
        foreach ([5, 60] as $blockTime) {
            $this->setUp();
            $limiter = $this->getLimiter(['loginUserBlockTime' => $blockTime]);
            $this->exhaust($limiter, 'jnovak', $this->now);

            $end = $this->now->modify("+{$blockTime} minutes");
            $this->assertTrue($this->isRefused($limiter, 'jnovak', '2.2.2.2', $end->modify('-1 second')));

            // All the attempts are available again, but only once: those made
            // in the second when it ends count too
            $this->exhaust($limiter, 'jnovak', $end);
            $this->assertTrue($this->isRefused($limiter, 'jnovak', '2.2.2.2', $end->modify('+1 second')));

            $this->exhaust($limiter, 'jnovak', $end->modify("+{$blockTime} minutes")->modify('+1 second'));
        }
    }

    /**
     * The attempts from a known address must not be available again until the
     * block ends, even if it's longer than the window
     */
    public function testKnownAddressDuringLongBlock(): void
    {
        $limiter = $this->getLimiter(['loginUserBlockTime' => 1440]);
        $earlier = $this->now->modify('-20 minutes');
        $limiter->succeed($limiter->begin('jnovak', '9.9.9.9', $earlier), $earlier);

        // Too old to matter when the user is blocked
        for ($i = 0; $i < 5; $i++) {
            $this->isRefused($limiter, 'jnovak', '9.9.9.9', $earlier);
        }
        $this->exhaust($limiter, 'jnovak', $this->now);

        for ($i = 0; $i < 10; $i++) {
            $this->assertFalse($this->isRefused($limiter, 'jnovak', '9.9.9.9', $this->now), "attempt {$i}");
        }

        foreach ([0, 16, 720, 1439] as $minutes) {
            $later = $this->now->modify("+{$minutes} minutes");
            $limiter->prune($later);
            $this->assertTrue($this->isRefused($limiter, 'jnovak', '9.9.9.9', $later), "after {$minutes} minutes");
        }

        $this->assertFalse($this->isRefused($limiter, 'jnovak', '9.9.9.9', $this->now->modify('+1440 minutes')));
    }

    /**
     * Concurrent attempts might block a user twice: those from a known address
     * must not be available again when only one of the blocks ends
     */
    public function testKnownAddressDuringOverlappingBlocks(): void
    {
        $limiter = $this->getLimiter();
        $limiter->succeed($limiter->begin('jnovak', '9.9.9.9', $this->now), $this->now);
        $this->exhaust($limiter, 'jnovak', $this->now);

        // The first block wasn't there yet when this attempt looked for it
        $dal = new class extends MAX_Dal_Admin_LoginAttempts {
            public function isBlocked(string $type, string $subject, DateTimeInterface $now): bool
            {
                return false;
            }
        };
        $this->assertTrue($this->isRefused(new LoginRateLimiter(['security' => []], $dal, 1), 'jnovak', '5.5.5.12', $this->now->modify('+1 second')));
        $this->assertSame(2, $this->countRows('login_blocks'));

        for ($i = 0; $i < 10; $i++) {
            $this->assertFalse($this->isRefused($limiter, 'jnovak', '9.9.9.9', $this->now->modify('+1 minute')), "attempt {$i}");
        }

        $firstEnd = $this->now->modify('+15 minutes');
        $this->assertTrue($this->isRefused($limiter, 'jnovak', '2.2.2.2', $firstEnd));
        $this->assertTrue($this->isRefused($limiter, 'jnovak', '9.9.9.9', $firstEnd));
        $this->assertFalse($this->isRefused($limiter, 'jnovak', '9.9.9.9', $firstEnd->modify('+1 second')));
    }

    public function testWindow(): void
    {
        $limiter = $this->getLimiter();

        for ($i = 0; $i < 30; $i++) {
            $this->assertFalse($this->isRefused($limiter, 'jnovak', "1.1.1.{$i}", $this->now->modify('+' . (2 * $i) . ' minutes')));
        }
    }

    public function testRelease(): void
    {
        $limiter = $this->getLimiter(['loginIpMaxFailures' => 5]);
        $this->exhaust($limiter, 'jnovak', $this->now);
        for ($i = 0; $i < 6; $i++) {
            $this->isRefused($limiter, "user{$i}", '3.3.3.3', $this->now);
        }

        $aBlocks = $limiter->getActiveBlocks($this->now);
        $later = $this->now->modify('+1 minute');
        $this->assertTrue($limiter->release((int) $aBlocks['user'][0]['login_block_id'], $later));
        $this->assertSame([], $limiter->getActiveBlocks($later)['user']);
        $this->assertCount(1, $limiter->getActiveBlocks($later)['ip']);
        $this->assertTrue($limiter->release((int) $aBlocks['ip'][0]['login_block_id'], $later));
        $this->assertFalse($limiter->release((int) $aBlocks['ip'][0]['login_block_id'], $later));

        // Counted from zero, then blocked again
        for ($i = 0; $i < 5; $i++) {
            $this->assertFalse($this->isRefused($limiter, "foo{$i}", '3.3.3.3', $later));
        }
        $this->assertTrue($this->isRefused($limiter, 'foo', '3.3.3.3', $later));
        $this->exhaust($limiter, 'jnovak', $later);
    }

    /**
     * Having an account must not help guessing the passwords of the others
     */
    public function testSuccessOnlyForgetsOwnFailures(): void
    {
        $limiter = $this->getLimiter(['loginIpMaxFailures' => 5]);

        for ($i = 0; $i < 5; $i++) {
            $this->assertFalse($this->isRefused($limiter, "user{$i}", '1.1.1.1', $this->now));
            $limiter->succeed($this->getLimiter(['loginIpMaxFailures' => 0])->begin('jnovak', '1.1.1.1', $this->now), $this->now);
        }

        $this->assertTrue($this->isRefused($limiter, 'user6', '1.1.1.1', $this->now));
    }

    public function testSuccessForgetsMistakes(): void
    {
        $limiter = $this->getLimiter();

        for ($i = 0; $i < 9; $i++) {
            $this->isRefused($limiter, 'jnovak', '1.1.1.1', $this->now);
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
     * Depending on the collation, MySQL finds users in spite of accents or
     * trailing characters: it can't be a way around the limit, nor to find out
     * which users exist
     */
    public function testEquivalentUsernames(): void
    {
        $limiter = $this->getLimiter();
        $this->exhaust($limiter, 'jnovak', $this->now);
        $this->exhaust($limiter, 'nobody', $this->now);

        $aSuffixes = [' ', "\u{A0}", "\u{A0}\u{A0}", "\u{3000}", " \u{200B}", " \u{301}", "\t", "\u{301}", "\u{1F600}"];
        $aVariants = [['jnovák', 'nóbody'], ['jnovaK', 'nobodY']];
        foreach ($aSuffixes as $suffix) {
            $aVariants[] = ["jnovak{$suffix}", "nobody{$suffix}"];
        }

        foreach ($aVariants as [$existing, $unknown]) {
            $doUsers = OA_Dal::factoryDO('users');
            $doUsers->username = strtolower($existing);
            $isFound = $doUsers->count() > 0;
            $isRefused = $this->isRefused($limiter, $existing, '2.2.2.2', $this->now);

            $this->assertTrue($isRefused || !$isFound, 'Not limited: ' . json_encode($existing));
            $this->assertSame($isRefused, $this->isRefused($limiter, $unknown, '2.2.2.3', $this->now), 'Different: ' . json_encode($existing));
        }

        $this->assertFalse($this->isRefused($limiter, 'somebody', '2.2.2.2', $this->now));
    }

    /**
     * It finds them even if two letters aren't the same in lowercase
     */
    public function testEquivalentLetters(): void
    {
        $doUsers = OA_Dal::factoryDO('users');
        $doUsers->username = 'mimi';
        DataGenerator::generateOne($doUsers);

        $limiter = $this->getLimiter();
        $this->exhaust($limiter, 'mimi', $this->now);
        $this->exhaust($limiter, 'nini', $this->now);

        $doUsers = OA_Dal::factoryDO('users');
        $doUsers->username = 'mİmi';
        $isFound = $doUsers->count() > 0;

        $this->assertSame($isFound, $this->isRefused($limiter, 'mİmi', '2.2.2.2', $this->now));
        $this->assertSame($isFound, $this->isRefused($limiter, 'nİni', '2.2.2.3', $this->now));
    }

    /**
     * Longer usernames must not count as the beginning of theirs
     */
    public function testLongUsername(): void
    {
        $limiter = $this->getLimiter();
        for ($i = 0; $i < 10; $i++) {
            $this->isRefused($limiter, 'jnovak' . str_repeat(' ', 250) . 'x', "2.2.2.{$i}", $this->now);
        }

        $this->assertFalse($this->isRefused($limiter, 'jnovak', '3.3.3.3', $this->now));
    }

    /**
     * People might type their password there
     */
    public function testUsernamesCannotBeGuessedFromHashes(): void
    {
        $aHashes = [];
        foreach (['foo', 'bar'] as $secret) {
            $attempt = (new LoginRateLimiter(['delivery' => ['secret' => $secret]]))->begin('jnovak', '1.1.1.1', $this->now);
            $aHashes[] = $attempt->usernameHash;
        }

        $this->assertNotSame($aHashes[0], $aHashes[1]);
        $this->assertNotContains(hash('sha256', 'jnovak'), $aHashes);
    }

    /**
     * Old databases might have a character set without some of the characters,
     * which are an error when looking for the user
     */
    public function testUsernameOutsideTheCharacterSet(): void
    {
        $db = OA_DB::singleton();

        if ('pgsql' === $db->dbsyntax) {
            $this->markTestSkipped('The test needs MySQL');
        }

        $table = $GLOBALS['_MAX']['CONF']['table']['users'];
        $GLOBALS['_MAX']['CONF']['table']['users'] = 'users_latin1';

        try {
            $db->exec("CREATE TEMPORARY TABLE {$this->quoteTable('users_latin1')} (username VARCHAR(64)) CHARACTER SET latin1");
            $limiter = $this->getLimiter();
            $this->exhaust($limiter, 'jeřáb', $this->now);
            $this->assertFalse($this->isRefused($limiter, 'čáp', '2.2.2.2', $this->now));
        } finally {
            $db->exec("DROP TEMPORARY TABLE {$this->quoteTable('users_latin1')}");
            $GLOBALS['_MAX']['CONF']['table']['users'] = $table;
        }
    }

    /**
     * PostgreSQL sequences need to be quoted
     */
    public function testUppercasePrefix(): void
    {
        $db = OA_DB::singleton();
        $prefix = $GLOBALS['_MAX']['CONF']['table']['prefix'];
        $aCreate = 'pgsql' === $db->dbsyntax
            ? ['CREATE TABLE %s (login_attempt_id SERIAL PRIMARY KEY, username_hash VARCHAR(64), ip VARCHAR(45), success SMALLINT, attempted TIMESTAMP)']
            : ['CREATE TABLE %s LIKE ' . $this->quoteTable('login_attempts')];

        $table = $GLOBALS['_MAX']['CONF']['table']['login_attempts'];
        $GLOBALS['_MAX']['CONF']['table']['login_attempts'] = 'Upper_Attempts';
        $qTable = $db->quoteIdentifier("{$prefix}Upper_Attempts", true);

        try {
            $db->exec(sprintf($aCreate[0], $qTable));
            $this->exhaust($this->getLimiter(), 'jnovak', $this->now);
        } finally {
            $db->exec("DROP TABLE {$qTable}");
            $GLOBALS['_MAX']['CONF']['table']['login_attempts'] = $table;
        }
    }

    public function testDisabled(): void
    {
        $this->exhaust($this->getLimiter(), 'jnovak', $this->now);
        $limiter = $this->getLimiter(['loginUserMaxFailures' => 0, 'loginIpMaxFailures' => 0]);

        for ($i = 0; $i < 30; $i++) {
            $this->assertFalse($this->isRefused($limiter, 'jnovak', '1.1.1.1', $this->now));
        }
        $this->assertSame(['user' => [], 'ip' => []], $limiter->getActiveBlocks($this->now));
    }

    public function testInvalidSettingsUseDefaults(): void
    {
        $this->exhaust($this->getLimiter(['loginUserMaxFailures' => 'foo', 'loginUserWindow' => '-1', 'loginUserBlockTime' => '']), 'jnovak', $this->now);

        // Dates that the database doesn't support would disable the limits
        $this->assertFalse(LoginRateLimiter::isValidSetting('loginKnownIpDays', '999999'));

        $this->assertTrue(LoginRateLimiter::isValidSetting('loginUserWindow', '15'));
        $this->assertTrue(LoginRateLimiter::isValidSetting('loginUserWindow', 15));
        $this->assertFalse(LoginRateLimiter::isValidSetting('loginUserWindow', "15\n"));
        $this->assertFalse(LoginRateLimiter::isValidSetting('loginUserWindow', ['15']));
    }

    public function testHighestSettings(): void
    {
        $this->exhaust($this->getLimiter(array_map(
            static fn(array $aSetting) => $aSetting['max'],
            ['loginUserMaxFailures' => ['max' => 10]] + LoginRateLimiter::SETTINGS,
        )), 'jnovak', $this->now);
    }

    public function testMissingAddress(): void
    {
        $limiter = $this->getLimiter(['loginIpMaxFailures' => 1]);
        for ($i = 0; $i < 3; $i++) {
            $this->assertFalse($this->isRefused($limiter, "user{$i}", '', $this->now));
        }
    }

    /**
     * The address sent by what might be a reverse proxy: it's only enough to
     * recognise where the user logs in from
     */
    public function testUnverifiedAddress(): void
    {
        $limiter = $this->getLimiter(['loginIpMaxFailures' => 3]);
        for ($i = 0; $i < 6; $i++) {
            $this->assertFalse($this->isRefused($limiter, "user{$i}", '?1.1.1.1', $this->now));
        }
        // Or it would be a way to have someone else blocked
        $this->assertFalse($this->isRefused($limiter, 'user', '1.1.1.1', $this->now));

        $limiter = $this->getLimiter();
        $limiter->succeed($limiter->begin('jnovak', '?9.9.9.9', $this->now), $this->now);
        $this->exhaust($limiter, 'jnovak', $this->now);

        $this->assertTrue($this->isRefused($limiter, 'jnovak', '?8.8.8.8', $this->now));
        for ($i = 0; $i < 10; $i++) {
            $this->assertFalse($this->isRefused($limiter, 'jnovak', '?9.9.9.9', $this->now));
        }
        $this->assertTrue($this->isRefused($limiter, 'jnovak', '?9.9.9.9', $this->now));
    }

    /**
     * An error when updating the counter must not let a blocked user in
     */
    public function testErrorWhenRefusing(): void
    {
        $this->exhaust($this->getLimiter(), 'jnovak', $this->now);

        $dal = new class extends MAX_Dal_Admin_LoginAttempts {
            public function countRejected(string $type, string $subject, DateTimeInterface $now): void
            {
                throw new RuntimeException('Lock wait timeout exceeded');
            }
        };
        $limiter = new LoginRateLimiter(['security' => []], $dal, 1);

        $this->assertTrue($limiter->isBlocked('jnovak', '1.1.1.1', $this->now));
        $this->assertTrue($limiter->begin('jnovak', '1.1.1.1', $this->now)->refused);
    }

    /**
     * Once the password has been checked, an error must not change the result
     */
    public function testErrorAfterCheckingThePassword(): void
    {
        $dal = new class extends MAX_Dal_Admin_LoginAttempts {
            public function markSuccessful(int $attemptId, string $usernameHash, string $ip, DateTimeInterface $now): void
            {
                throw new RuntimeException('MySQL server has gone away');
            }

            public function markFailed(int $attemptId): void
            {
                throw new RuntimeException('MySQL server has gone away');
            }
        };
        $limiter = new LoginRateLimiter(['security' => []], $dal, 1);

        $attempt = $limiter->begin('jnovak', '9.9.9.9', $this->now);
        $limiter->succeed($attempt, $this->now);
        $this->assertFalse($attempt->refused);

        // Wrong passwords are limited anyway, as the attempts aren't finished
        for ($i = 1; $i <= 9; $i++) {
            $this->assertFalse($this->isRefused($limiter, 'jnovak', "5.5.5.{$i}", $this->now), "attempt {$i}");
        }
        $this->assertTrue($this->isRefused($limiter, 'jnovak', '5.5.5.10', $this->now->modify('+61 seconds')));
    }

    public function testListOfBlocks(): void
    {
        $limiter = $this->getLimiter();
        foreach (['aaa', 'jnovak', 'zzz'] as $i => $username) {
            $this->exhaust($limiter, $username, $this->now->modify("+{$i} seconds"));
        }

        $now = $this->now->modify('+10 seconds');
        $this->assertSame(['user' => 3, 'ip' => 0], $limiter->countActiveBlocks($now));
        $this->assertCount(3, $limiter->getActiveBlocks($now)['user']);

        // Those of existing users first, not to lose them among the others
        $aBlocks = (new MAX_Dal_Admin_LoginAttempts())->getActiveBlocks('user', $now, 2);
        $this->assertSame(['jnovak', null], array_column($aBlocks, 'username'));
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
            $limiter->fail($attempt);
            $this->assertFalse($limiter->isBlocked('jnovak', '1.1.1.1', $this->now));
            $limiter->prune($this->now);

            // Administrators have to know, instead
            try {
                $limiter->getActiveBlocks($this->now);
                $this->fail('No exception');
            } catch (RuntimeException) {
            }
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
            $this->assertFalse($this->isRefused($limiter, $username, "5.5.5.{$i}", $now), "attempt {$i}");
        }
        $this->assertTrue($this->isRefused($limiter, $username, '5.5.5.11', $now));
    }

    /**
     * Tries to log in with a wrong password
     */
    private function isRefused(LoginRateLimiter $limiter, string $username, string $ip, DateTimeImmutable $now): bool
    {
        $attempt = $limiter->begin($username, $ip, $now);
        $limiter->fail($attempt);

        return $attempt->refused;
    }

    private function getLimiter(array $aSettings = []): LoginRateLimiter
    {
        return new LoginRateLimiter(['security' => $aSettings], null, 1);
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
