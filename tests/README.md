# Revive Adserver tests

The test suite has been migrated from SimpleTest to PHPUnit:

- **PHPUnit** tests live in `tests/Unit`, `tests/Integration` and
  `tests/Functional`, in the `RV\Tests` namespace (PSR-4, autoloaded from
  `tests/`). See [the three suites](#the-three-suites).
- **SimpleTest** stays until the next release, for third-party plugins whose
  tests still use it. The core has no SimpleTest tests left, but the runner
  (`tests/run.php`, `tests/cli_test_runner.php` and the web runner in
  `tests/index.html`) still finds and runs
  `<path>/tests/unit/<Name>.<layer>.test.php` and
  `<path>/tests/integration/<Name>.<layer>.test.php` files under the
  directories `tests/config.php` lists, `plugins_repo` and `plugins`
  included. Their base classes stay too: the SimpleTest library,
  `tests/testClasses/DbTestCase.php` and
  `lib/max/Dal/tests/util/DalUnitTestCase.php`.

This document covers how the PHPUnit suite is organised and run, and how a
SimpleTest test is migrated, for plugins that still have some. It records
the pitfalls the core's migration ran into.

## Contents

1. [Running the tests](#running-the-tests)
2. [Layout and conventions](#layout-and-conventions)
3. [Test layers and the database](#test-layers-and-the-database)
4. [RV\Tests\TestCase](#rvteststestcase)
5. [Migrating SimpleTest tests](#migrating-simpletest-tests)
6. [Converting by hand: rules and recipes](#converting-by-hand-rules-and-recipes)
7. [Pitfalls found so far](#pitfalls-found-so-far)
8. [Migration status and decisions](#migration-status-and-decisions)

## Running the tests

### Setup

1. Install the development dependencies: `composer install`. PHPUnit,
   Rector, ECS and the dev autoloading of `RV\Tests\` all come from
   `require-dev`, under `lib/vendor`.
2. Copy `etc/test.conf.php` to `var/test.conf.php` and set the database
   details. The tests **drop and recreate** the database named there, so
   use a dedicated one.

`tests/bootstrap.php` refuses to run without `var/test.conf.php`.

### PHPUnit

```bash
lib/vendor/bin/phpunit                                   # everything
lib/vendor/bin/phpunit --testsuite unit                  # tests/Unit only (no database needed)
lib/vendor/bin/phpunit --testsuite integration           # tests/Integration
lib/vendor/bin/phpunit --testsuite functional            # tests/Functional
lib/vendor/bin/phpunit tests/Unit/OA/Dll                 # a directory
lib/vendor/bin/phpunit tests/Unit/OA/EmailTest.php       # a file
lib/vendor/bin/phpunit --filter testPutAdmin tests/Unit/OA/Upgrade
lib/vendor/bin/phpunit --group dal                       # one test layer
```

`phpunit.xml.dist` sets `failOnWarning`, `failOnNotice` and
`failOnDeprecation`: a deprecation or notice triggered by the code under test
fails the run. Fix the code, don't silence it. Add `--display-deprecations
--display-notices --display-warnings` to see where they come from.

Useful when something goes wrong:

- `--log-events-text <file>` writes every event as it happens. The PEAR error
  handling in `lib/` **exits the process** on some database errors (for
  example a duplicate key), so PHPUnit never prints its summary. The last
  `Test Prepared` line in the event log tells you which test died.
- `--teamcity` prints each failure, with its expected and actual values,
  as soon as it happens. That's also useful when the run later dies.
- The full suite needs more than PHP's default 128 MB: CI sets
  `memory_limit=-1`, so locally add `-d memory_limit=-1`, or the run dies near
  the end with "Allowed memory size exhausted".
- To find which earlier class breaks one that passes alone, bisect: run the
  first half of the classes before it, plus that class, with a `phpunit.xml`
  listing the files, and keep the half that still breaks it. Don't use
  `--filter` for this: it also stops the earlier classes from running.
- Running one class alone versus the whole suite tells you whether a failure
  depends on the order of the classes. See
  [Pitfalls](#pitfalls-found-so-far).

The delivery-cache integration tests always exercise the bundled file backend.
To also exercise Memcached, load the PHP Memcached or Memcache extension and
set `memcachedServers` under `[oxMemcached]` in `var/test.conf.php` (for example
`memcachedServers = 127.0.0.1:11211`). Use a dedicated test instance because the
tests flush the server's cache.

### In parallel

`tests/Tools/Parallel/run.php` runs the suites in parallel shards, one for
each CPU by default:

```bash
php tests/Tools/Parallel/run.php --shards=4 --log-junit=build/junit.xml
php tests/Tools/Parallel/run.php tests/Integration/OA -- --display-deprecations
```

- Each shard runs in its own copy of the checkout, under `build/parallel/`,
  because the tests write to `var/`, `plugins/` and other folders. The copies
  are removed when the tests pass, or kept with `--keep`.
- Each shard has its own database: the configured name with a `_p<shard>`
  suffix, so the database user must be able to create them.
- The classes are split by the times of the last run, from PHPUnit's result
  cache in `var/cache/tools/phpunit/`, which the runner keeps up to date.
  Test files that share something outside the checkout and its database,
  like the Memcached tests, which flush the server, are kept in one shard:
  see `Runner::TOGETHER`.
- The shards' JUnit logs and PHP coverage files (`--coverage-php`) are merged
  into one, with the checkout's paths. PHPUnit's options go after `--`.

With one shard, PHPUnit runs in the checkout itself.

### Ant / CI

`ant test-all` (via `tests.xsl`) runs PHPUnit first, all three suites in
parallel shards, with coverage when PCOV is loaded and enabled, then
SimpleTest. CI caches PHPUnit's result cache between runs, for the split. SimpleTest is skipped when PHPUnit
fails. With no SimpleTest tests in the checkout, it reports empty layers and
passes.

### Speed

The time goes into the database, not into PHP: `TestEnv::setupEnv()` drops
and rebuilds the test database for every test class. Creating the core
tables one by one, with their indexes, is most of that, so `TestEnv` does it
once per process and then copies a snapshot:

- PostgreSQL creates the database from a template database,
  `<database>_tpl<pid>`, which the process drops when it ends
- MySQL runs the `SHOW CREATE TABLE` statements of the first build, with the
  indexes in them

A rebuild takes about 15 ms on MySQL and 30 ms on PostgreSQL that way,
instead of 240 ms and 400 ms. A class whose tests run in a separate process
leaves the database to them: in PHPUnit 11 they set it up again, and
PostgreSQL won't drop a database that another process is connected to.
Enabling OPcache and JIT for the CLI made no difference. The unit suite doesn't set up a database at all,
so it's much faster: see [the three suites](#the-three-suites).

## Layout and conventions

| SimpleTest file | PHPUnit file |
|---|---|
| `lib/OA/Dll/tests/unit/Agency.dll.test.php` | `tests/Unit/OA/Dll/AgencyTest.php` |
| `lib/OA/tests/integration/Cache.cor.test.php` | `tests/Integration/OA/CacheTest.php` |
| `lib/RV/Admin/tests/unit/Foo.admin.test.php` | `tests/Unit/RV/Admin/FooTest.php` |
| `lib/max/other/tests/unit/lib-acl.mol.test.php` | `tests/Unit/Max/Other/LibAclTest.php` |
| `lib/max/Delivery/tests/unit/limitations.delivery.del.test.php` | `tests/Unit/Max/Delivery/LimitationsDeliveryTest.php` |
| `lib/tests/unit/OA.lib.test.php` | `tests/Unit/OATest.php` |
| `plugins_repo/openXReports/plugins/reports/oxReportsStandard/tests/unit/Foo.plg.test.php` | `tests/Unit/Plugins/OpenXReports/Reports/OxReportsStandard/FooTest.php` |
| `etc/changes/tests/unit/Foo.mig.test.php` | `tests/Unit/Etc/Changes/FooTest.php` |

- The path under `lib/` is mirrored under `tests/Unit`, `tests/Integration`
  or `tests/Functional` (see `mirrorPath()` in `tests/Tools/SimpleTest/move.php` for the mapping).
  Hyphens and dots in a file name mark word breaks: `lib-acl` becomes
  `LibAcl`.
- The namespace follows the path: `tests/Unit/OA/Dll/AgencyTest.php` declares
  `RV\Tests\Unit\OA\Dll\AgencyTest`.
- When two files would get the same name, the layer is appended:
  `<Name><Layer>Test.php`. When a class moves to another suite where the
  name is taken, it gets a name that says what it tests instead
  (`DB_UpgradeScriptsTest`, `SetUpdateRequirementsRunTest`), or its tests
  join the other class when both use the same layer and setup.
- Every test class extends `RV\Tests\TestCase`, directly or through a shared
  abstract base class, and has a `#[Group('<layer>')]` attribute.
- Shared base classes are `abstract` and don't end in `Test`, so PHPUnit
  doesn't try to run them (for example `DalStatisticsUnitTestCase`,
  `DllUnitTestCase`).
- Helper classes (stubs, test doubles, data providers) live next to the
  tests that use them, one class per file, named after the class. A helper
  class whose name ended in `Test` gets a `Double` suffix
  (`OA_UpgradeRollbackTest` → `OA_UpgradeRollbackTestDouble`), so PHPUnit
  doesn't take its file for a test.
- Test data files stay under the old `lib/.../tests/data` directories and are
  referenced with `MAX_PATH`. So do the **global functions** a test used to
  declare in its own file (hooks such as `Plugin_test_fake_Delivery_addUrlParams`,
  the `test_mt_rand()` stub of `_adSelect()`): a namespaced test can't declare
  them, so they're in a data file it requires
  (`lib/max/Delivery/tests/data/*.php`).
- Tests of the DAL that compared DataObjects extend `RV\Tests\DalTestCase`
  (`tests/DalTestCase.php`), the PHPUnit version of `DalUnitTestCase`.
- Assertions put the **expected value first**: `assertEquals($expected,
  $actual)`. SimpleTest mostly had them the other way round; see
  [ExpectedActualOrderRector](#the-rector-rules).
- The code quality tools run on the PHPUnit code: `tests/Unit`,
  `tests/Integration`, `tests/Functional`, `tests/Tools`, `tests/TestCase.php`
  and `tests/bootstrap.php`. Keep all four tools clean:

  ```bash
  lib/vendor/bin/ecs check --fix
  lib/vendor/bin/rector process
  lib/vendor/bin/phpstan analyse --memory-limit=4G
  lib/vendor/bin/phpcs
  ```

  The other shared helpers (`tests/data`, `tests/datasets`, …) aren't
  checked, except `tests/testClasses`, which ECS formats too. PHPStan only scans them, so the classes they declare
  resolve. Review what Rector changes: its
  `InlineArrayReturnAssignRector` once folded `$a = [...]; $a['x'] = $a['y'];
  return $a;` into an array literal that read `$a` before it existed.

## Test layers and the database

The `#[Group]` attribute names a layer defined in `tests/config.php`,
separately for unit and integration tests. For the integration and functional
suites, the layer decides which database environment `TestEnv::setupEnv()`
prepares before the first test of the class:

| Environment | What it means |
|---|---|
| `NO_DB` | no database |
| `DB_NO_TABLES` | an empty database |
| `DB_WITH_TABLES` | the core tables |
| `DB_WITH_DATA` | the core tables and the default data |

Unit layers include `cor`, `db`, `tbl`, `dal`, `dll`, `del`, `ext`, `mtc`,
`mtsdb`, `mtp`, `mtpdb`, `plg`, `admin`, `lib`, `mol`, `up`, `mig`, `oacdb`
and `util`. Integration layers include `cor`, `dal`, `mts`, `mtp`, `mpe`,
`up`, `admin`, `mig`, `del`, `ext`, `plg` and `api`. **The same code can mean
a different environment in the two lists** (for example `mtp` is `NO_DB` for
unit tests but `DB_WITH_DATA` for integration ones). `TestCase` picks the list
from the namespace: `RV\Tests\Unit\…` uses the unit layers, and
`RV\Tests\Integration\…` and `RV\Tests\Functional\…` the integration ones.

**The PHPUnit unit suite never gets a database**, whatever its layer says:
`TestCase` only restores the test configuration. Its layer codes are labels
for `--group`. The unit layers keep their database environments because
the plugins' SimpleTest unit tests may still use them. The integration list also has the
layers of the tests that moved there from the unit suite (`db`, `tbl`,
`dll`, `mtc`, `mtsdb`, `mtpdb`, `mol`), with the environment they had as unit
layers.

Within a class the database is **not** reset between tests, as with
SimpleTest. Tests that add rows must clean up (`DataGenerator::cleanUp()`, or
`TestEnv::restoreEnv()`), and must do it in a `finally` block or in
`tearDown()` when a failure must not leave data behind for the next test.

## RV\Tests\TestCase

`tests/TestCase.php` is the base class. Besides setting up the layer, it
makes up for the fact that SimpleTest ran each file in its own process while
PHPUnit runs everything in one:

- **Per class**: it saves and restores the default time zone,
  `$GLOBALS['_MAX']['CONF']`, the globals listed in `GLOBAL_STATE` (time zone,
  number, date and time formats, and the `$session` with the logged-in user) and the service locator. It also uninstalls any
  plugin packages a failing test left installed. When a test class is found to
  leak another global into the next classes, add it to `GLOBAL_STATE`.
- **Per test**: it saves and restores the superglobals (`$_GET`, `$_POST`,
  `$_REQUEST`, `$_COOKIE`, `$_SERVER`, `$_ENV`, `$_FILES` and `$_SESSION`)
  and `$GLOBALS['_MAX']['CONF']`.
- **`expectCalls($mock, $method, $aCalls)`**: expects a mocked method to be
  called once for each entry, in order, checking the given leading arguments
  (values or constraints, or `null` for any) and returning the given value.
  It replaces SimpleTest's `expectAt()`, `setReturnValueAt()` and
  `expectCallCount()`:

  ```php
  $this->expectCalls($oDal, 'getAdObject', [
      [[1], $oAd1],            // 1st call: argument 0 equals 1, returns $oAd1
      [null, $oAd2],           // 2nd call: any arguments, returns $oAd2
      [[$this->isType('int')]], // 3rd call: returns null
  ]);
  ```

`TestEnv` (`tests/testClasses/TestEnv.php`) does the actual work. On each
database rebuild it also forgets what was cached for the previous database:
the table objects, the WACT connection and the application variables.

## Migrating SimpleTest tests

The migration of a directory is mostly mechanical:

1. **Move** with `move.php`
2. **Convert** with Rector (three passes)
3. **Format** with ECS
4. **Fix by hand** what the tools left
5. **Run** in a separate worktree, then fix the tests, and the code where
   it's at fault.
6. **Sort** the tests into [the three suites](#the-three-suites).

### 1. Move: `tests/Tools/SimpleTest/move.php`

```bash
php tests/Tools/SimpleTest/move.php --dry-run lib/OA
php tests/Tools/SimpleTest/move.php lib/OA
```

- Plans every move and checks it before touching anything; on error nothing
  changes. Always start with `--dry-run`.
- Moves each `*.<layer>.test.php` with `git mv`, renames the class after the
  file and adds `#[\PHPUnit\Framework\Attributes\Group('<layer>')]`.
- Follows the `require_once MAX_PATH . '/…/tests/(unit|integration|util)/…'`
  lines: required helper classes move next to their user, the requires are
  dropped, and the classes are autoloaded instead. A helper that is also
  required by a file that isn't moving stays put and is reported as
  "Staying".
- Renames moved classes in all the moved files (subclasses, `new`, `::`).
- Warns when a test class extends a class that stays behind.

A directory that isn't yet handled by `mirrorPath()` in `move.php` needs a mapping
added first.

### 2. Convert: `tests/Tools/SimpleTest/rector.php`

Rector and its PHPUnit rules need the dev autoloader:

```bash
for i in 1 2 3; do
  lib/vendor/bin/rector process --config tests/Tools/SimpleTest/rector.php \
    tests/Unit/OA tests/Integration/OA
done
```

Run it **three times**: the PHPUnit rules only apply once the earlier pass
has namespaced the class and made it extend `RV\Tests\TestCase`. After
changing a rule, add `--clear-cache`, or Rector skips the files it has
already processed.

#### The Rector rules

All in `tests/Tools/SimpleTest/Rector/`, in the order they run:

| Rule | What it does |
|---|---|
| `NamespaceFromPathRector` | Adds the PSR-4 namespace and fully qualifies the class names, except for the helpers moved alongside. |
| `UnitTestCaseToTestCaseRector` | `UnitTestCase` → `RV\Tests\TestCase`; in any class extending `*Test`/`*TestCase`, makes `setUp()`/`tearDown()` `protected …: void` with normalised names and parent calls, gives test methods `: void`, and adds a missing `parent::setUpBeforeClass()` / `parent::tearDownAfterClass()` call. |
| `AssertionsRector` | SimpleTest assertions → PHPUnit ones, keeping their meaning: `assertTrue/False` of non-booleans get a `(bool)` cast (SimpleTest accepted truthy values); `assertIdentical` → `assertSame`, or `assertEquals` when both sides can be objects (SimpleTest compared objects by value), which includes two values of unknown type: check those by hand, and use `assertSame` unless they are objects, or arrays of objects; `assertIsA` → `assertInstanceOf` or `assertIs<Type>`; etc. |
| `MocksRector` | `Mock::generate()`/`generatePartial()` + `new Mock…` → `createMock()`/`createPartialMock()`; `setReturnValue`/`expectOnce`/`expectCallCount`/… → one `expects()->method()->with()->willReturn()` chain, or `expectCalls()` for call-by-call expectations; drops `tally()`. Leaves anything ambiguous alone, for you to convert by hand. |
| `SetUpBeforeClassRector` | Moves statements a SimpleTest file ran at load time (for example `Language_Loader::load()`) into `setUpBeforeClass()`, because PHPUnit loads every file before setting up any class. |
| `FlipAssertRector` (Rector) | Puts a literal expected value first. |
| `ExpectedActualOrderRector` | Puts the expected value first when it can tell which is which: literals and constants, and variable names such as `$expected`, `$aExpected`, `$correct` or `$aOriginal`, versus `$result`, `$actual`, `$ret` or `$aRow`. Idempotent. |

### 3. Format

```bash
lib/vendor/bin/ecs check --fix tests/Unit/OA tests/Integration/OA
```

### 4. Find what is left

After Rector, search the converted files for SimpleTest leftovers:

```bash
grep -rnE 'Mock::|setReturn(Value|Reference)|expect(At|ArgumentsAt|Once|Never|CallCount|MinimumCallCount|MaximumCallCount|Error)\(|tally\(|assertNoErrors|assertWantedPattern|SimpleTestCompatibility|->skip\(|skipIf|UnitTestCase' tests/Unit/OA tests/Integration/OA tests/Functional/OA
```

Then see [Converting by hand](#converting-by-hand-rules-and-recipes).

### 5. Run in a separate worktree

Run PHPUnit from a **separate git worktree** with its own `composer install`
(not a symlink to another checkout's `lib/vendor`: its autoloader would load
`RV\Tests\…` classes such as `TestCase` from the other checkout)
and its own `var/test.conf.php` pointing at its **own database name**, not in
the checkout you're editing. The tests rewrite `var/test.conf.php`, drop the
database and write caches, and two runs sharing a database corrupt each
other.

```bash
git worktree add --detach ../revive-adserver-phpunit HEAD
cd ../revive-adserver-phpunit && composer install
cp ../revive-adserver/var/test.conf.php var/   # then change the database name
```

To try uncommitted work there, stage it in the main checkout, then apply
`git diff --cached --binary HEAD` to the worktree after a
`git reset --hard && git clean -fd` there.
Never do this while a run is in progress in that worktree: the run would
pick up half-applied files and report errors that aren't there.

The integration and functional suites can run at the same time in two
worktrees, each with its own database name. The unit suite needs no
database: run it in a worktree whose `var/test.conf.php` points at a closed
port (for example `port=1`), which also proves it doesn't use one.

Run a single class first, then its directory, then the whole suite: a class
that passes alone but fails in the suite depends on state another class
leaves behind (see [Pitfalls](#pitfalls-found-so-far)). Then run it with
`--order-by=random` a few times: PHPUnit then also shuffles the tests within
each class, which finds tests that depend on what an earlier one left.

Run the integration and functional suites on **PostgreSQL** as well as MySQL
before pushing: CI runs both, and some failures only show on PostgreSQL (see
the "connection has already been closed" pitfall). The tests always read
`var/test.conf.php`, whatever the host name, so keep a PostgreSQL copy of it
next to the MySQL one and swap them in the worktree.

### 6. Sort into the suites

`move.php` follows the SimpleTest directories: `tests/unit` goes to
`tests/Unit`, `tests/integration` to `tests/Integration`. That's only a
first guess (see [the three suites](#the-three-suites)):

- A class in `tests/Unit` that needs the database fails in the unit suite,
  usually with `No table definition for …` or `No Keys available for …`
  from `DB_DataObject`, or the run dies without a summary. Move it to
  `tests/Integration`, with the helpers only it uses.
- A class in `tests/Integration` that passes with no database reachable
  belongs in `tests/Unit`.
- A class that runs a whole workflow (a maintenance statistics or priority
  run, an install or an upgrade across versions) belongs in
  `tests/Functional`.

To check many classes at once, run each file on its own in a worktree
whose database port is closed and whose layers in `tests/config.php` are all
forced to `NO_DB` (don't commit that). Then look at what passed. A pass that
only skipped its tests, or that comes from a test catching the connection
error, needs a look before it moves. A `DB_DataObject` (`OA_Dal::factoryDO()`) needs the
database set up even when the test never queries it: when that's all a unit
test needs it for, stub the DataObject class instead (see
`tests/Unit/OA/AuthTest.php`). A class that moves keeps its layer code:
add the code to the other list in `tests/config.php` if it's missing, with
the same environment.

Moving a file means changing its namespace, and any `use` of it elsewhere.
The classes are autoloaded from their path, so nothing else needs to change.

## Converting by hand: rules and recipes

### Assertions

- **Keep the meaning, not the letter.** SimpleTest's `assertEqual` is loose
  (`==`), and so is PHPUnit's `assertEquals` for most purposes; but
  `assertEquals` compares strings to numbers differently, and arrays
  strictly by key. If a converted assertion fails, check whether the
  SimpleTest one was really checking something. Some always passed: say so
  in a comment and assert what can be asserted.
- **Assertion messages must be strings.** `getLastError()` and similar can
  return `null` or an object: cast them, `(string) $oObj->getLastError()`.
- **Instance checks**: `assertInstanceOf(Foo::class, $obj)`, not
  `assertTrue(is_a($obj, 'Foo'))`. Mock class names are generated by PHPUnit,
  so don't check them against SimpleTest names like `MockFoo`: assert
  `assertSame($mock, $obj->dependency)` instead. If the code looks objects up
  by class name, name the mock:
  `$this->getMockBuilder(OA_Task::class)->setMockClassName('MockTask0')->onlyMethods(['run'])->getMock()`.
- **References**: `SimpleTestCompatibility::isReference($a, $b)` checked that
  two variables were references; on objects use `assertSame()` /
  `assertNotSame()`.
- **`assertNoErrors()`**: drop it. PHPUnit fails on errors, warnings,
  notices and deprecations anyway.

### Tests that cannot run

- **Skipped by environment** (needs MySQL, a cache plugin, an extension):
  call `$this->markTestSkipped('The tests need MySQL')`, in `setUp()` when
  it's the whole class. Never `return` early: PHPUnit reports a test without
  assertions as risky.
- **Empty or `// TODO` tests**: `$this->markTestIncomplete('Not implemented')`.
- **Disabled tests** (`DISABLED_testFoo`, `XXXtestFoo`, or a body that is
  commented out): rename them to `testFoo` and start with
  `$this->markTestSkipped('Disabled since the SimpleTest suite')`, so they
  stay visible. Otherwise PHPUnit warns about classes with no tests.
- **`$this->skip()` / `skipIf()`**: SimpleTest's per-class skip becomes a
  `markTestSkipped()` at the start of `setUp()`. Make `tearDown()` cope with
  what `setUp()` didn't create (`$this->oCache?->invalidateAll()`).

### Mocks

- Prefer `createMock(Foo::class)` (every method stubbed) and
  `createPartialMock(Foo::class, ['method'])` (only those stubbed, constructor
  not called). For a SimpleTest partial mock whose constructor must run, use
  `getMockBuilder()->onlyMethods([...])->getMock()`.
- A **method configured more than once** in PHPUnit is a second, competing
  configuration: merge the expectations into one `expects()` chain.
- **Return values by call order**: `->willReturnOnConsecutiveCalls(a, b, c)`
  with `expects($this->exactly(3))`.
- **Return values by argument** (SimpleTest's `setReturnValue('m', $v, [$arg])`
  in a loop): build a map and use a callback:

  ```php
  $oDal->method('calculateCampaignEcpm')
      ->willReturnCallback(fn ($campaignId) => $aEcpm[$campaignId] ?? null);
  ```

- **Expectations set after the mock is used**: SimpleTest let a test set the
  return value of call #3 after calls #1 and #2 had happened. PHPUnit needs
  the whole configuration before the first call. Collect it at the top
  (`willReturnOnConsecutiveCalls`). `MocksRector` leaves these alone for you
  to convert by hand.
- A **mock class used as a type** elsewhere (for example a SimpleTest
  `Mock::generatePartial()` in a helper like `TestEnv`) can become an
  anonymous `class extends Foo { … }` overriding the methods with the parent
  signatures.
- **Static methods** can't be mocked. Call the real static method and assert
  on what can be observed, and say why in a comment.

### Test data

- `DataGenerator` and DataObjects set only real columns. SimpleTest tests
  often set columns that were dropped from the schema years ago (for example
  `banners.active`, `campaigns.active`, `data_intermediate_ad.day`/`hour`,
  `users.is_admin`). With `DB_DataObject` they were silently ignored. They're
  now dynamic properties, so remove them; `etc/tables_core.xml` is the list of
  real columns.
- Use **real time zone IDs**: PHP 8.5 rejects the legacy ones (`CET`, `EST`,
  `PST`, `MST`, `EET`, `WET`, …); use `Europe/Paris`, `America/New_York`,
  `America/Los_Angeles`, and so on. `UTC`, `GMT` and `Etc/GMT` are fine.
- `= &Foo::method()` and `=& new` reference assignments trigger notices:
  drop the `&`.

### Library code

Tests run with every deprecation and notice reported, so the migration fixes
the code under test as well. Keep those fixes **minimal and behaviour
preserving**, and commit them separately (see the commit pattern below).
Examples so far:

- `trim()`, `preg_match()`, `strtoupper()` on `null`: cast or check
  `is_string()` first.
- Dynamic properties on legacy PEAR/WACT classes (`DB_DataObject`,
  `Spreadsheet_Excel_Writer_*`): `#[\AllowDynamicProperties]`.
- "Only variable references should be returned by reference": assign to a
  variable before returning it (`$null = null; return $null;`).
- `=&` on function results that aren't references.

## Pitfalls found so far

Most failures that appear only in the full suite come from state that used to
die with each SimpleTest process:

| Symptom | Cause | Fix |
|---|---|---|
| A test passes alone, fails in the suite with a value from another class (a time zone, a number format) | A **static variable cache** in the code under test (`static $aCache` in `OA_Dal_Maintenance_Priority::getTimezoneForCampaign()`), or a **global** another class changed | For globals, add them to `TestCase::GLOBAL_STATE`. For statics that can't be reset, put `#[RunTestsInSeparateProcesses]` on the class, with a comment explaining why. |
| Application variables (`admin_account_id`, …) from a previous class | `OA_Dal_ApplicationVariables` caches them in a static | `TestEnv` calls `OA_Dal_ApplicationVariables::cleanCache()` after each rebuild. |
| "PostgreSQL connection has already been closed", in cascade | `pg_connect()` **reuses** a connection with the same parameters: closing one handle closes everyone's. Cached handles to the dropped database (`$GLOBALS['_OA']['TABLES']`, WACT's `$GLOBALS['DatabaseConnectionObj']`) | `TestEnv` unsets them on teardown. Tests that deliberately close or reconnect should run in a separate process. |
| "mysqli object is already closed" in the delivery code, only in the full suite | `DB_DataObjectCommon` stores the MDB2 connection in `$GLOBALS['_MAX']['ADMIN_DB_LINK']`, which the delivery functions reuse after the database was rebuilt | `TestEnv` unsets `ADMIN_DB_LINK` and `RAW_DB_LINK` on teardown. |
| Delivery limitations come out as `OA_Maintenance_Priority_DeliveryLimitation_Empty`, only in the full suite | A **static cache of the installed plugins** (`OA_Maintenance_Priority_DeliveryLimitation_Factory::$aPlugins`) filled by an earlier class with other plugins installed | `TestEnv::forgetPluginCaches()` resets it when a plugin package is installed or uninstalled: add new caches of that kind there. |
| A unit test fails in CI with a database connection error, but passes locally | It reaches the database (a mocked DAL's real constructor, a DataObject), and CI runs the unit suite before any test database exists | Run the unit suite with the database port closed (see step 5), and don't call constructors the test doesn't need. |
| The run stops with no summary, last output a PEAR "duplicate key" error | The PEAR error handler **exits**, often because an earlier test failed before its cleanup and left rows behind | Find the test with `--log-events-text`. Put the cleanup in `finally` or `tearDown()`. |
| `Class "MockFoo" not found` | A SimpleTest mock class name survived the conversion | See [Mocks](#mocks). |
| "This test did not perform any assertions" | An early `return` for an unsupported environment, or an empty test | `markTestSkipped()` / `markTestIncomplete()`. |
| "No tests found in class" | All its tests were disabled by renaming | See [Tests that cannot run](#tests-that-cannot-run). |
| The run dies as a class starts, with "DB_DataObject Error: No Keys available for session" and `Undefined array key "ini_"` | The class's `setUpBeforeClass()` doesn't call `parent::setUpBeforeClass()`, so the database environment is never set up (the session error comes from the shutdown) | Call the parent first in `setUpBeforeClass()`, and last in `tearDownAfterClass()`. `UnitTestCaseToTestCaseRector` adds the calls. |
| A file or directory not found, or an unrelated error after it | A path built relative to the **old** test file location (`dirname(__FILE__) . '/../data/'`) | Use `MAX_PATH . '/lib/<path>/tests/data/…'`. Search the moved files for `__FILE__` and `__DIR__`. |
| A property set by one test is unset in another (`$this->path`, `$this->prefix`) | SimpleTest ran **all the tests of a class on one instance**, so a value set by an earlier test (often `test_init` or `test_constructor`) was still there. PHPUnit creates an instance per test | Set it in `setUp()`. |
| A test only "cleans up" (`testCleanUp` uninstalling a plugin) | SimpleTest ran the tests in order, so a last test could clean up | Move the cleanup to `tearDown()` or `tearDownAfterClass()`, if it's not already there. |
| "no such table" for a temporary table, only in the full run | Code flags created temporary tables in `$GLOBALS['_OA']['DB_TABLES']`, which outlives the database | `TestEnv` clears it on teardown. |
| A test sets a property the code no longer reads, and always passes | The test is older than the code it tests | Rewrite it against the current API. |
| `Class "Foo" does not exist` for a helper next to the test, from `use Foo;` | The class was named in a string (for example in `Mock::generatePartial('Foo', …)`) and got the global namespace | `MocksRector` now resolves helpers moved alongside; otherwise drop the `use`. |
| Two moved classes end up with the same name, or one without its `#[Group]` | Two SimpleTest files declared the same class name (a unit and an integration test) | `move.php` now renames each file's own class, and refuses ambiguous references. |
| PHPStan reports every assertion as an undefined method | Rector ships an empty stub of `PHPUnit\Framework\TestCase` (`lib/vendor/rector/rector/stubs-rector`), which PHPStan scanned instead of the real class | `phpstan.neon` excludes the stubs. |
| Assertions inside `if ($this->assertEquals(...)) { … }` never run | SimpleTest assertions returned whether they passed; PHPUnit ones return nothing | `AssertionsRector` now moves the statements after the assertion. |
| `Plugin with this name is already installed`, and the run dies, after an earlier run crashed | The crashed run left the plugins it had installed in `var/test.conf.php`, and the bootstrap takes the file as it finds it | Restore `var/test.conf.php` (keep a clean copy next to each worktree) and run again. |
| `Cannot redeclare function Plugin_deliveryLog_…` | A test `require_once`s a plugin's `*.delivery.php` file after another test loaded the same functions from the merged delivery functions in `var/cache` | Load the file only `if (!function_exists(...))`. |
| A test sees a constant (`phpAds_installing`) it expects undefined | Another test file defines it when it's loaded, and PHPUnit loads every test file before running any | `#[RunInSeparateProcess]` on the test, with a comment. |
| Rector "Expected an existing class name" | Rector ran without the dev autoloader | Run it from a checkout with `composer install` done. |
| `Cannot redeclare class Plugins_…`, as an integration test installs a plugin | A unit test `require_once`s the plugin's code from `plugins_repo` when it's loaded, and installing the package loads the same classes from `plugins` | The unit test runs each test in a separate process (`#[RunTestsInSeparateProcesses]`) and requires the plugin's code in `setUp()`, which only runs there: `setUpBeforeClass()` runs in the main process too. See the `openXDeliveryLimitations` unit tests. |
| A unit test dies with "Test was run in child process and ended unexpectedly" | It loads data into the database (`TestEnv::loadData()`), which the unit suite doesn't have | Move it to `tests/Integration`. |
| A test fails when it doesn't run after another test of its class, without what that test left: audit rows, a backup to roll back, a written file | SimpleTest ran the tests of a class in file order, and many are the steps of one scenario | Have each test create what it reads, through a helper the tests share, and drop what the tests create in `setUp()` and `tearDown()` (see `DB_UpgradeTest`, `UpgradeAuditorTest`). To find them, run each class alone with `--order-by=reverse`. |
| The delivery cache classes find nothing cached, after some delivery DAL tests | Those tests set `$GLOBALS['OA_Delivery_Cache']['expiry'] = -1`, which expires every entry | They restore it in `tearDown()`. Don't restore the whole `$GLOBALS['OA_Delivery_Cache']` instead: the cache store plugin sets its `path` there once, when its file is first loaded. |
| An audit insert fails on PostgreSQL with a null `account_id` | Users, preferences, advertisers and websites are audited under the account in the `admin_account_id` application variable, which only inserting an admin account sets | Set the variable in `setUp()` (see `DB_DataObjectAuditTest`). |
| `Class "DataGenerator" not found` when a class runs alone | The test never required it: SimpleTest's `DbTestCase` loaded it for every database test | `tests/bootstrap.php` loads it. |
| A test passes in the file order and fails in random order | It relies on what an earlier test of the class left: a cached language (`Language_Loader`), a configuration setting, a postscript class loaded by `runScript()`, `$_SERVER['REMOTE_ADDR']` | Set up what it needs itself, and restore what it changes in `tearDown()`. Run each converted directory with `--order-by=random` a few times. |
| The delivery cache stores nothing (`OA_Delivery_Cache_store()` returns `false`), only after some delivery or plugin tests | `_includeDeliveryPluginFile()` remembers every plugin file it **looked for**, even one that didn't exist because the plugin wasn't installed yet, and never looks again | `TestEnv::forgetPluginCaches()` forgets the files that weren't included when a plugin package is installed or uninstalled. |
| "no such table" for a plugin's table (`banners_demo`) while deleting rows, after a test uninstalled the plugin | `DB_DataObject` reads the schema and links files once, and deleting a row cascades to the tables that link to it: the plugin's table stays among them after the plugin manager rewrote the files without it | `TestEnv::forgetPluginCaches()` drops the parsed schema and links. `TestCase` calls it after each class too, as the plugin manager tests install and uninstall their test plugins without `TestEnv`. |
| An ownership or permission check (`OA_Permission::hasAccessToObject()`) fails, only after other DAL tests | `DB_DataObjectCommon` caches the owning accounts and the linked rows **by row ID**, and the IDs start again with each database | `TestEnv` clears both caches on each rebuild. |
| A test with `#[RunTestsInSeparateProcesses]` dies on PostgreSQL with "Test was run in child process and ended unexpectedly" | PHPUnit runs `setUpBeforeClass()` and `tearDownAfterClass()` **in each separate process too**, so data the class loads there is loaded again on top of what the main process loaded, and the PEAR handler exits on the duplicate key | In an isolated class, load the data in `setUp()` and remove it in `tearDown()` (`TestEnv::restoreEnv()`). To see why a separate process died, write `error_get_last()` to a file from a shutdown function registered at the top of the test file, and read `var/test.log`. |
| A smoke test (`MAX_adSelect(...); assertTrue(true)`) warns, depending on the order | It reads whatever the previous tests left in the database or the delivery cache, and asserts nothing | Mark it `markTestIncomplete('Not implemented')`, like the other empty tests. |

## Migration status and decisions

### Status

Every SimpleTest test of the core and of `plugins_repo` is converted:
`git ls-files '*.test.php'` lists nothing. Three directories were converted
by hand, as the tools couldn't:

| Code | How |
|---|---|
| `lib/xmlrpc/php` | The API v1 and v2 clients declare the same class, `OA_Api_Xmlrpc`. The tests of each service are an abstract `*TestCase` with a test class for each version (`V1BannerTest`, `V2BannerTest`), which runs each test in a separate process and loads its version's client in `setUp()`. |
| `etc/changes` | `MigrationTestCase` replaces `MigrationTest`. |
| `lib/tests`, `lib/util` | `move.php`, with the paths to their data fixed. |

SimpleTest itself goes in the next release, with `tests/run.php`,
`tests/cli_test_runner.php`, the web runner, `DbTestCase`,
`DalUnitTestCase` and the SimpleTest step in `tests.xsl`.

### Commit pattern

Each directory's migration has gone in as:

1. *Fix the deprecations the lib/X tests report*: library fixes only.
2. *Convert the lib/X tests to PHPUnit*: the move, the Rector output and the
   hand fixes to the tests.

Changes to the tooling (`move.php`, the Rector rules) belong with the commit
that introduced the tooling, or in their own commit, not mixed into a
conversion.

### Decisions

#### Expected value first

PHPUnit's comparison assertions take the expected value first. The rules swap
SimpleTest's order wherever they can tell which argument is which. Keep that
order in new and hand-converted code.

#### The three suites

The SimpleTest split between `tests/unit` and `tests/integration` doesn't
match what the tests do. Most SimpleTest "unit" layers set up a database,
and many SimpleTest "integration" tests run whole workflows. Since the
`lib/OA` conversion the PHPUnit tests are sorted by what they need:

| Suite | What belongs there |
|---|---|
| `tests/Unit` | no database. Reading the files in the repository, and writing in `var/`, is fine |
| `tests/Integration` | one class or component against a real database (most of the old database-using unit tests: `dal`, `dll`, `up`, …) |
| `tests/Functional` | whole workflows: the maintenance statistics and priority runs, installs and upgrades across versions |

`tests/Unit` was checked by running every class with no database reachable.
`TestCase` doesn't set up a database for it, so a unit test that starts
using one fails. Don't make it pass by giving the unit suite a database:
move the test.

#### Isolation

Use `#[RunTestsInSeparateProcesses]` (or `#[RunInSeparateProcess]` on a single
test) for tests of database connectivity, code with static state that can't
be reset, or code that two tests would declare twice (two versions of a class,
a plugin loaded from both `plugins_repo` and `plugins`, a script `include`d
more than once). Each one adds a process start and a bootstrap, so prefer resetting
the state in `TestEnv`/`TestCase` when it can be done.
