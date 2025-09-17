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

class TagCommand extends Command
{
    protected static $defaultName = 'tag';
    protected static $defaultDescription = 'Create and push tags for split repositories';

    protected function configure(): void
    {
        $this->setDescription('Create and push tags for split repositories')
             ->addArgument('repository', InputArgument::REQUIRED, 'Repository name to tag')
             ->addArgument('version', InputArgument::REQUIRED, 'Version to tag (e.g., 1.0.0)')
             ->addOption('config', 'c', InputOption::VALUE_REQUIRED, 'Path to configuration file', 'monorepo-splitter.yaml')
             ->addOption('verbose', 'v', InputOption::VALUE_NONE, 'Enable verbose output');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $configPath = $input->getOption('config');
        $repository = $input->getArgument('repository');
        $version = $input->getArgument('version');
        $verbose = $input->getOption('verbose');

        // Setup logging
        $logger = new Logger('monorepo-splitter');
        $logger->pushHandler(new ConsoleHandler($output, $verbose ? Logger::DEBUG : Logger::INFO));

        try {
            $config = new Config($configPath);
            $gitOps = new GitOperations($logger);
            $fileOps = new FileOperations($logger);
            $splitter = new MonorepoSplitter($config, $gitOps, $fileOps, $logger);

            $output->writeln("<info>Creating tag {$version} for repository: {$repository}</info>");
            $success = $splitter->createTag($repository, $version);
            
            if ($success) {
                $output->writeln("<info>Successfully created and pushed tag {$version} for repository: {$repository}</info>");
                return Command::SUCCESS;
            } else {
                $output->writeln("<error>Failed to create tag {$version} for repository: {$repository}</error>");
                return Command::FAILURE;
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
