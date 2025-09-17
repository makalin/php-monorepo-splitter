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
use Monolog\Handler\StreamHandler;
use Monolog\Handler\ConsoleHandler;

class SplitCommand extends Command
{
    protected static $defaultName = 'split';
    protected static $defaultDescription = 'Split a monorepo into separate repositories';

    protected function configure(): void
    {
        $this->setDescription('Split a monorepo into separate repositories')
             ->addArgument('repository', InputArgument::OPTIONAL, 'Repository name to split (if not provided, all repositories will be split)')
             ->addOption('config', 'c', InputOption::VALUE_REQUIRED, 'Path to configuration file', 'monorepo-splitter.yaml')
             ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Show what would be done without actually doing it')
             ->addOption('verbose', 'v', InputOption::VALUE_NONE, 'Enable verbose output');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $configPath = $input->getOption('config');
        $repository = $input->getArgument('repository');
        $dryRun = $input->getOption('dry-run');
        $verbose = $input->getOption('verbose');

        // Setup logging
        $logger = new Logger('monorepo-splitter');
        $logger->pushHandler(new ConsoleHandler($output, $verbose ? Logger::DEBUG : Logger::INFO));

        try {
            $config = new Config($configPath);
            $gitOps = new GitOperations($logger);
            $fileOps = new FileOperations($logger);
            $splitter = new MonorepoSplitter($config, $gitOps, $fileOps, $logger);

            if ($dryRun) {
                $output->writeln('<info>Dry run mode - no changes will be made</info>');
                return $this->showDryRun($splitter, $repository, $output);
            }

            // Validate configuration
            $errors = $splitter->validateConfiguration();
            if (!empty($errors)) {
                $output->writeln('<error>Configuration errors:</error>');
                foreach ($errors as $error) {
                    $output->writeln("  - {$error}");
                }
                return Command::FAILURE;
            }

            if ($repository) {
                $output->writeln("<info>Splitting repository: {$repository}</info>");
                $success = $splitter->splitRepository($repository);
                
                if ($success) {
                    $output->writeln("<info>Successfully split repository: {$repository}</info>");
                    return Command::SUCCESS;
                } else {
                    $output->writeln("<error>Failed to split repository: {$repository}</error>");
                    return Command::FAILURE;
                }
            } else {
                $output->writeln('<info>Splitting all repositories</info>');
                $results = $splitter->splitAllRepositories();
                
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
                
                $output->writeln("\n<info>Split complete: {$successCount} successful, {$failureCount} failed</info>");
                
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

    private function showDryRun(MonorepoSplitter $splitter, ?string $repository, OutputInterface $output): int
    {
        // We need to access config through the splitter's private property
        // For now, we'll create a new config instance
        $config = new Config();
        $repositories = $config->getRepositories();
        
        if ($repository) {
            if (!isset($repositories[$repository])) {
                $output->writeln("<error>Repository '{$repository}' not found in configuration</error>");
                return Command::FAILURE;
            }
            
            $this->showRepositoryDryRun($repository, $repositories[$repository], $output);
        } else {
            foreach ($repositories as $repoName => $repoConfig) {
                $this->showRepositoryDryRun($repoName, $repoConfig, $output);
                $output->writeln('');
            }
        }
        
        return Command::SUCCESS;
    }

    private function showRepositoryDryRun(string $repoName, array $repoConfig, OutputInterface $output): void
    {
        $output->writeln("<info>Repository: {$repoName}</info>");
        $output->writeln("  Name: " . ($repoConfig['name'] ?? 'Not specified'));
        $output->writeln("  Description: " . ($repoConfig['description'] ?? 'Not specified'));
        $output->writeln("  Paths: " . implode(', ', $repoConfig['paths'] ?? []));
        $output->writeln("  Remote URL: " . ($repoConfig['remote_url'] ?? 'Not specified'));
        $output->writeln("  Branch: " . ($repoConfig['branch'] ?? 'main'));
        
        if (isset($repoConfig['dependencies'])) {
            $output->writeln("  Dependencies: " . implode(', ', $repoConfig['dependencies']));
        }
        
        if (isset($repoConfig['exclude'])) {
            $output->writeln("  Exclude: " . implode(', ', $repoConfig['exclude']));
        }
    }
}
