<?php

namespace RV\Command\Installer;

use RV\Admin\Install\RedirectException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Exception\RuntimeException;
use Symfony\Component\Console\Formatter\OutputFormatter;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'upgrade', description: 'Upgrade an existing Revive Adserver instance')]
class UpgradeCommand extends AbstractInstallerCommand
{
    protected function configure()
    {
        parent::configure();

        $this->addArgument('previous-path', InputArgument::REQUIRED, 'The path to the previous instance');

        $this->addOption('username', 'u', InputOption::VALUE_REQUIRED, 'The admin username. When none is provided, the env var <info>REVIVE_USERNAME</info> is used');
        $this->addOption('password', 'p', InputOption::VALUE_REQUIRED, 'The admin password. When none is provided, the env var <info>REVIVE_PASSWORD</info> is used');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        parent::execute($input, $output);

        $previousPath = \realpath($input->getArgument('previous-path'));

        if (empty($previousPath)) {
            throw new RuntimeException("Invalid previous path");
        }

        if (\realpath(MAX_PATH) === $previousPath) {
            throw new RuntimeException("Previous path cannot be the same instance being upgraded");
        }

        if (
            !is_dir("{$previousPath}/plugins") ||
            !is_dir("{$previousPath}/www/admin/plugins")
        ) {
            throw new RuntimeException("Previous path does not contain 'plugins' or 'www/admin/plugins' folders");
        }

        $username = $input->getOption('username') ?? \getenv('REVIVE_USERNAME');
        $password = $input->getOption('password') ?? \getenv('REVIVE_PASSWORD');

        if (empty($username) || empty($password)) {
            throw new RuntimeException("Username or password missing. Please use the command options or env vars");
        }

        $this->runChecks();

        $this->oController->checkUpgradeSupported();

        $output->writeln(\sprintf(
            "<info>%s has been found</info>",
            $this->oController->getPreviousVersion(),
        ));

        $this->showCharsetWarning();

        $question = "Continue with the upgrade?";

        if (!$this->askQuestion($input, $output, $question)) {
            return Command::FAILURE;
        }

        $this->runLogin($username, $password);
        if ($this->runDatabase()) {
            $this->runConfiguration($previousPath);
        }
        $this->runJobs();
        $this->runFinish();

        $this->setPermissions();
        $this->showAdminUrl();

        return Command::SUCCESS;
    }

    private function showCharsetWarning(): void
    {
        $aCheck = $this->oController->checkDataCharset();

        if (null === $aCheck) {
            return;
        }

        $this->output->writeln('<error>Some of the existing data is not displayed properly:</error>');
        foreach ($aCheck['samples'] as $sample) {
            $this->output->writeln(' * ' . OutputFormatter::escape(mb_scrub($sample, 'UTF-8')));
        }

        if (null !== $aCheck['suggestion']) {
            $this->output->writeln("The upgrade is going to fix it, by setting <info>clientCharset</info> to <info>{$aCheck['suggestion']}</info> in the configuration file");

            return;
        }

        $this->output->writeln([
            'It was probably stored using different encodings: the upgrade is not going to repair it',
            'After the upgrade, run <info>scripts/console convert-charset</info> for instructions. The command is experimental',
        ]);
    }

    private function runLogin(string $username, string $password): void
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST = [
            'action' => 'login',
            'username' => $username,
            'password' => $password,
        ];
        $_REQUEST = [
            '_qf__adserver-login-form' => '1',
        ];

        $oRequest = new \OX_Admin_UI_Controller_Request();
        $oRequest->setParam('action', $_POST['action']);

        $this->output->writeln("<comment>Running login</comment>");

        try {
            $this->oController->process($oRequest);

            throw new RuntimeException(
                \current(\current($this->oController->getModelProperty('aMessages'))),
            );
        } catch (RedirectException $e) {
            if ('database' !== $e->getAction()) {
                throw new RuntimeException("Unexpected redirect: {$e->getAction()}", $e->getCode(), $e);
            }
        }
    }

    private function runDatabase(): bool
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST = [
            'action' => 'database',
        ];
        $_REQUEST = [
            '_qf__install-db-form' => '1',
        ];

        $oRequest = new \OX_Admin_UI_Controller_Request();
        $oRequest->setParam('action', $_POST['action']);

        $this->output->writeln("<comment>Running database</comment>");

        try {
            $this->oController->process($oRequest);

            throw new RuntimeException(
                \current(\current($this->oController->getModelProperty('aMessages'))),
            );
        } catch (RedirectException $e) {
            return 'configuration' === $e->getAction();
        }
    }

    private function runConfiguration(string $previousPath): void
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST = [
            'action' => 'configuration',
            'previousPath' => $previousPath,
        ];
        $_REQUEST = [
            '_qf__install-config-form' => '1',
        ];

        $oRequest = new \OX_Admin_UI_Controller_Request();
        $oRequest->setParam('action', $_POST['action']);

        $this->output->writeln("<comment>Running configuration</comment>");

        try {
            $this->oController->process($oRequest);

            throw new RuntimeException(
                \current(\current($this->oController->getModelProperty('aMessages'))),
            );
        } catch (RedirectException $e) {
            if ('jobs' !== $e->getAction()) {
                throw new RuntimeException("Unexpected redirect: {$e->getAction()}", $e->getCode(), $e);
            }
        }
    }
}
