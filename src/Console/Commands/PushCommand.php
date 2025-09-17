<?php

declare(strict_types=1);

namespace PhpMonorepoSplitter\Console\Commands;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Output\OutputInterface;
use PhpMonorepoSplitter\Config\Config;
use PhpMonorepoSplitter\Git\GitOperations;
use PhpMonorepoSplitter\FileOperations\FileOperations;
use PhpMonorepoSplitter\Splitter\MonorepoSplitter;
use Monolog\Logger;
use Monolog\Handler\ConsoleHandler;

class PushCommand extends Command
{
    protected static $defaultName = 'push';
    protected static $defaultDescription = 'Push split repositories to their remotes';

    protected function configure(): void
    {
        $this->setDescription('Push split repositories to their remotes')
             ->addArgument('repository', InputArgument::OPTIONAL, 'Repository name to push (if not provided, all repositories will be pushed)')
             ->addOption('config', 'c', InputOption::VALUE_REQUIRED, 'Path to configuration file', 'monorepo-splitter.yaml')
             ->addOption('verbose', 'v', InputOption::VALUE_NONE, 'Enable verbose output');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $configPath = $input->getOption('config');
        $repository = $input->getArgument('repository');
        $verbose = $input->getOption('verbose');

        // Setup logging
        $logger = new Logger('monorepo-splitter');
        $logger->pushHandler(new ConsoleHandler($output, $verbose ? Logger::DEBUG : Logger::INFO));

        try {
            $config = new Config($configPath);
            $gitOps = new GitOperations($logger);
            $fileOps = new FileOperations($logger);
            $splitter = new MonorepoSplitter($config, $gitOps, $fileOps, $logger);

            if ($repository) {
                $output->writeln("<info>Pushing repository: {$repository}</info>");
                $success = $splitter->pushRepository($repository);
                
                if ($success) {
                    $output->writeln("<info>Successfully pushed repository: {$repository}</info>");
                    return Command::SUCCESS;
                } else {
                    $output->writeln("<error>Failed to push repository: {$repository}</error>");
                    return Command::FAILURE;
                }
            } else {
                $output->writeln('<info>Pushing all repositories</info>');
                $results = $splitter->pushAllRepositories();
                
                $successCount = 0;
                $failureCount = 0;
                
                foreach ($results as $repoName => $success) {
                    if ($success) {
                        $output->writeln("<info>✓ {$repoName}</info>");
                        $successCount++;
                    } else {
                        $output->writeln("<error>✗ {$repoName}</error>");
                        $failureCount++;
                    }
                }
                
                $output->writeln("\n<info>Push complete: {$successCount} successful, {$failureCount} failed</info>");
                
                return $failureCount > 0 ? Command::FAILURE : Command::SUCCESS;
            }
        } catch (\Exception $e) {
            $output->writeln("<error>Error: {$e->getMessage()}</error>");
            if ($verbose) {
                $output->writeln("<error>Stack trace: {$e->getTraceAsString()}</error>");
            }
            return Command::FAILURE;
        }
    }
}
