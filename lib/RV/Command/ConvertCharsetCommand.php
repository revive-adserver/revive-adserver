<?php

namespace RV\Command;

use RV\Dal\Charset\Driver;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Exception\MissingInputException;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'convert-charset', description: '(Experimental) Convert the database to utf8mb4 (MySQL and MariaDB only) or repair its text')]
class ConvertCharsetCommand extends AbstractReviveCommand
{
    private const REPAIR_HINT = 'The <info>--repair</info> option can repair text that was stored using different charsets: try it together with <info>--dry-run</info>';

    protected function configure()
    {
        parent::configure();

        $this
            ->addOption('force', 'f', InputOption::VALUE_NONE, 'Do not request permission to proceed')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Only check if the database can be converted or repaired')
            ->addOption('repair', null, InputOption::VALUE_NONE, 'Repair the text that was stored using different charsets. Use it with --dry-run to review the changes')
            ->addOption('drop-backup', null, InputOption::VALUE_NONE, 'Delete the original tables, kept by a previous conversion')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->initRevive($input, $output);

        require_once MAX_PATH . '/lib/OA/DB.php';
        require_once MAX_PATH . '/lib/OA/DB/Charset.php';
        require_once MAX_PATH . '/lib/OA/DB/AdvisoryLock.php';
        require_once MAX_PATH . '/lib/OA/Admin/Settings.php';

        $oDbh = \OA_DB::singleton();

        if (\PEAR::isError($oDbh)) {
            $output->writeln("<error>{$oDbh->getMessage()}</error>");

            return self::FAILURE;
        }

        $driver = Driver::factory($oDbh, (bool) $input->getOption('repair'));

        $aInstructions = $driver->getInstructions();
        if ($aInstructions !== []) {
            $output->writeln($aInstructions);

            return self::INVALID;
        }

        if ($input->getOption('drop-backup')) {
            return $this->dropBackup($input, $output, $driver);
        }

        $oLock = \OA_DB_AdvisoryLock::factory();
        if (!$oLock->get(OA_DB_ADVISORYLOCK_MAINTENANCE)) {
            $output->writeln('<error>The maintenance script is running, please try again later</error>');

            return self::FAILURE;
        }

        try {
            return $this->convert($input, $output, $driver);
        } catch (\RuntimeException $e) {
            $output->writeln('<error>' . self::escape($e->getMessage()) . '</error>');

            return self::FAILURE;
        } finally {
            $oLock->release();
        }
    }

    private function convert(InputInterface $input, OutputInterface $output, Driver $driver): int
    {
        $aConf = $GLOBALS['_MAX']['CONF'];
        $repair = (bool) $input->getOption('repair');
        $target = $driver->getTargetCharset();
        $aMessages = $driver->getMessages();
        $log = static fn (string $message) => $output->writeln($message, OutputInterface::VERBOSITY_VERBOSE);

        $oDbh = \OA_DB::singleton();
        $oCharset = \OA_DB_Charset::factory($oDbh);
        $source = (string) $oCharset->getClientCharset();

        $aCheck = $oCharset->checkData(PHP_INT_MAX);
        $canRepair = $driver->canRepairNames($aCheck['status']);
        if (!($repair && $canRepair) && !$this->checkData($output, $aCheck, $source, $canRepair)) {
            return self::FAILURE;
        }

        $aCharset = ($aConf['databaseCharset'] ?? []) + ['checkComplete' => '', 'clientCharset' => ''];
        $saveConfiguration = empty($aCharset['checkComplete']) || 0 !== strcasecmp((string) $aCharset['clientCharset'], $target);

        if ($saveConfiguration && !\OA_Admin_Settings::isConfigWritable()) {
            $output->writeln('<error>The configuration file is not writable</error>');

            return self::FAILURE;
        }

        if ($driver->isUpToDate()) {
            $output->writeln("<info>{$aMessages['upToDate']}</info>");

            return $saveConfiguration ? $this->fixConfiguration($input, $output, $target) : self::SUCCESS;
        }

        $output->writeln(sprintf(
            '<comment>Checking %d tables, about %d MB. The current client charset is %s</comment>',
            count($driver->getTables()),
            ceil($driver->getSize() / 1048576),
            $source,
        ));

        $applied = false;

        try {
            $aProblems = $driver->check();
            if ($aProblems !== []) {
                $output->writeln("<error>The database cannot be {$aMessages['action']}</error>");
                foreach ($aProblems as $problem) {
                    $output->writeln(' * ' . self::escape($problem));
                }
                if (!$repair && $driver->canRepairProblems($aProblems)) {
                    $output->writeln(self::REPAIR_HINT);
                }

                return self::FAILURE;
            }

            $output->writeln("<info>The database can be {$aMessages['action']}</info>");

            if ($repair) {
                $this->showRepairs($output, $driver);
            }

            if ($input->getOption('dry-run')) {
                return self::SUCCESS;
            }

            $this->showWarnings($output, $driver, $aConf);

            if (!$this->askQuestion($input, $output, 'Are you sure you want to proceed?')) {
                return self::INVALID;
            }

            $output->writeln("<comment>{$aMessages['running']}</comment>");
            $driver->prepare($log);

            $question = $driver->getApplyQuestion();
            if (null !== $question && !$this->askQuestion($input, $output, $question)) {
                return self::INVALID;
            }

            $warning = $driver->apply($log);
            $applied = true;
        } finally {
            if (!$applied) {
                $driver->cancel();
            }
        }

        if ($saveConfiguration && !$this->saveConfiguration('1', $target)) {
            $output->writeln("<error>Unable to save the configuration file. {$driver->rollback()}</error>");

            return self::FAILURE;
        }

        try {
            $driver->commit();
        } catch (\RuntimeException $e) {
            if ($saveConfiguration) {
                $this->saveConfiguration((string) $aCharset['checkComplete'], (string) $aCharset['clientCharset']);
            }

            throw $e;
        }

        $this->clearCache($output);
        $output->writeln("<info>{$aMessages['done']}</info>");
        if (null !== $warning) {
            $output->writeln('<error>' . self::escape($warning) . '</error>');
        }

        try {
            $aChanged = $driver->catchUp();
        } catch (\RuntimeException $e) {
            $aChanged = [];
            $output->writeln('<error>Unable to add the last changes: ' . self::escape($e->getMessage()) . '</error>');
        }

        if ($aChanged !== []) {
            $output->writeln('<error>Some tables were changed at the last moment, please compare them with their backup:</error>');
            foreach ($aChanged as $table => $backup) {
                $output->writeln(" * {$table}: {$backup}");
            }
        }

        if (!\OA_DB_Charset::isUtf8($source)) {
            $this->waitForOtherServers($input, $output, $target);

            // Requests that were already running could still use the old charset
            sleep(2);
            $log("Fixed {$driver->fixLateVariables()} variables logged using the old charset");
            $this->clearCache($output);
        }

        $note = $driver->getFinalNote();
        if (null !== $note) {
            $output->writeln($note);
        }

        return self::SUCCESS;
    }

    /**
     * The data is fine, but the configuration isn't
     */
    private function fixConfiguration(InputInterface $input, OutputInterface $output, string $charset): int
    {
        $output->writeln("<comment>clientCharset needs to be set to {$charset}</comment>");

        if ($input->getOption('dry-run')) {
            return self::SUCCESS;
        }

        if (!$this->askQuestion($input, $output, 'Do you want to save it to the configuration file?')) {
            return self::INVALID;
        }

        if (!$this->saveConfiguration('1', $charset)) {
            $output->writeln('<error>Unable to save the configuration file</error>');

            return self::FAILURE;
        }

        $this->clearCache($output);
        $output->writeln('<info>The configuration file has been saved</info>');

        return self::SUCCESS;
    }

    /**
     * @param array{status: string, suggestion: ?string, samples: string[]} $aCheck
     */
    private function checkData(OutputInterface $output, array $aCheck, string $source, bool $canRepair): bool
    {
        if (\OA_DB_Charset::DATA_WRONG === $aCheck['status']) {
            $output->writeln([
                "<error>The existing data is not displayed properly using {$source}</error>",
                "It looks like it was stored using <info>{$aCheck['suggestion']}</info>: please fix <info>clientCharset</info> in the configuration file first",
            ]);
            if ($canRepair) {
                $output->writeln(self::REPAIR_HINT);
            }

            return false;
        }

        if (\OA_DB_Charset::DATA_MIXED !== $aCheck['status']) {
            return true;
        }

        // Invalid text is dealt with later
        $aGarbled = array_filter($aCheck['samples'], static fn (string $name): bool => preg_match('//u', $name) && !\OA_DB_Charset::isReadable($name));
        if ([] === $aGarbled) {
            return true;
        }

        $output->writeln('<error>Some of the existing names are not displayed properly, please fix them first:</error>');
        foreach (array_slice($aGarbled, 0, 20) as $name) {
            $output->writeln(' * ' . self::escape($name));
        }

        $output->writeln(self::REPAIR_HINT);

        return false;
    }

    private function showRepairs(OutputInterface $output, Driver $driver): void
    {
        [$count, $aRepairs] = $driver->getRepairs();

        $output->writeln("<comment>Values to repair: {$count}</comment>");
        foreach ($aRepairs as $repair) {
            $output->writeln(' * ' . self::escape($repair));
        }
        if ($count > count($aRepairs)) {
            $output->writeln(' * ...');
        }
    }

    private function showWarnings(OutputInterface $output, Driver $driver, array $aConf): void
    {
        $output->writeln([
            '',
            '<error>This command is experimental: please try it on a copy of the database first</error>',
            '',
            '<comment>Before proceeding:</comment>',
            ...array_map(static fn (string $warning): string => " * {$warning}", $driver->getWarnings()),
        ]);
        if (!empty($aConf['ui']['enabled'])) {
            $output->writeln(' * <error>The user interface is enabled</error>: turn it off by setting <info>enabled</info> to 0 in the <info>[ui]</info> section of the configuration file, on all the servers');
        }
        $output->writeln(' * If there are other servers using this database, be ready to change their configuration');
        if (!empty($aConf['lb']['enabled'])) {
            $output->writeln(' * Distributed statistics are enabled: the databases of the delivery servers need to be converted too');
        }
        $output->writeln('');
    }

    private function waitForOtherServers(InputInterface $input, OutputInterface $output, string $charset): void
    {
        $output->writeln([
            '',
            '<comment>If there are other servers using this database, change their configuration file now and clear their delivery cache:</comment>',
            '',
            '[databaseCharset]',
            'checkComplete=1',
            "clientCharset={$charset}",
            '',
        ]);

        try {
            do {
                $done = $this->askQuestion($input, $output, 'Are all the servers using the new configuration?');
            } while (!$done && $input->isInteractive());
        } catch (MissingInputException) {
            // There's nobody to wait for
            $output->writeln('');
        }
    }

    private function saveConfiguration(string $checkComplete, string $charset): bool
    {
        $oSettings = new \OA_Admin_Settings();
        $oSettings->settingChange('databaseCharset', 'checkComplete', $checkComplete);
        $oSettings->settingChange('databaseCharset', 'clientCharset', $charset);

        return $oSettings->writeConfigChange();
    }

    private function clearCache(OutputInterface $output): void
    {
        require_once LIB_PATH . '/Plugin/Component.php';
        require_once MAX_PATH . '/lib/OA/Cache/DeliveryCacheCommon.php';

        if (!(new \OA_Cache_DeliveryCacheCommon())->invalidateAll()) {
            $output->writeln('<error>Unable to clear the delivery cache, please do it from the maintenance page</error>');
        }
    }

    private function dropBackup(InputInterface $input, OutputInterface $output, Driver $driver): int
    {
        $aBackups = $driver->getBackups();

        if ([] === $aBackups) {
            $output->writeln('<info>There is no backup to delete</info>');

            return self::SUCCESS;
        }

        foreach ($aBackups as $table) {
            $output->writeln(" * {$table}");
        }

        if ($input->getOption('dry-run')) {
            return self::SUCCESS;
        }

        if (!$this->askQuestion($input, $output, 'Are you sure you want to delete these tables?')) {
            return self::INVALID;
        }

        try {
            $driver->dropBackups();
        } catch (\RuntimeException $e) {
            $output->writeln('<error>' . self::escape($e->getMessage()) . '</error>');

            return self::FAILURE;
        }

        $output->writeln('<info>The original tables have been deleted</info>');

        return self::SUCCESS;
    }

    private static function escape(string $text): string
    {
        return \Symfony\Component\Console\Formatter\OutputFormatter::escape($text);
    }
}
