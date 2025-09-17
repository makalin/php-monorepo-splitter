<?php

declare(strict_types=1);

namespace PhpMonorepoSplitter\Console\Commands;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use PhpMonorepoSplitter\Config\Config;
use PhpMonorepoSplitter\Git\GitOperations;
use PhpMonorepoSplitter\FileOperations\FileOperations;
use PhpMonorepoSplitter\Splitter\MonorepoSplitter;
use Monolog\Logger;
use Monolog\Handler\ConsoleHandler;

class ValidateCommand extends Command
{
    protected static $defaultName = 'validate';
    protected static $defaultDescription = 'Validate configuration and repository structure';

    protected function configure(): void
    {
        $this->setDescription('Validate configuration and repository structure')
             ->addOption('config', 'c', InputOption::VALUE_REQUIRED, 'Path to configuration file', 'monorepo-splitter.yaml')
             ->addOption('verbose', 'v', InputOption::VALUE_NONE, 'Enable verbose output');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $configPath = $input->getOption('config');
        $verbose = $input->getOption('verbose');

        // Setup logging
        $logger = new Logger('monorepo-splitter');
        $logger->pushHandler(new ConsoleHandler($output, $verbose ? Logger::DEBUG : Logger::INFO));

        try {
            $config = new Config($configPath);
            $gitOps = new GitOperations($logger);
            $fileOps = new FileOperations($logger);
            $splitter = new MonorepoSplitter($config, $gitOps, $fileOps, $logger);

            $output->writeln('<info>Validating configuration...</info>');
            
            $errors = $splitter->validateConfiguration();
            
            if (empty($errors)) {
                $output->writeln('<info>✓ Configuration is valid</info>');
                
                // Additional validations
                $this->validateRepositoryStructure($config, $fileOps, $output);
                
                return Command::SUCCESS;
            } else {
                $output->writeln('<error>✗ Configuration has errors:</error>');
                foreach ($errors as $error) {
                    $output->writeln("  - {$error}");
                }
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

    private function validateRepositoryStructure(Config $config, FileOperations $fileOps, OutputInterface $output): void
    {
        $output->writeln('<info>Validating repository structure...</info>');
        
        $globalSettings = $config->getGlobalSettings();
        $sourcePath = $globalSettings['source_path'];
        
        if (!$fileOps->isDirectory($sourcePath)) {
            $output->writeln("<error>✗ Source path does not exist: {$sourcePath}</error>");
            return;
        }
        
        $repositories = $config->getRepositories();
        $allValid = true;
        
        foreach ($repositories as $repoName => $repoConfig) {
            $output->writeln("  <comment>Validating {$repoName}...</comment>");
            
            $paths = $repoConfig['paths'] ?? [];
            foreach ($paths as $path) {
                $fullPath = $sourcePath . '/' . $path;
                if (!$fileOps->fileExists($fullPath)) {
                    $output->writeln("    <error>✗ Path not found: {$path}</error>");
                    $allValid = false;
                } else {
                    $output->writeln("    <info>✓ {$path}</info>");
                }
            }
            
            // Check dependencies
            if (isset($repoConfig['dependencies'])) {
                foreach ($repoConfig['dependencies'] as $depPath) {
                    $fullPath = $sourcePath . '/' . $depPath;
                    if (!$fileOps->fileExists($fullPath)) {
                        $output->writeln("    <error>✗ Dependency not found: {$depPath}</error>");
                        $allValid = false;
                    } else {
                        $output->writeln("    <info>✓ Dependency: {$depPath}</info>");
                    }
                }
            }
        }
        
        if ($allValid) {
            $output->writeln('<info>✓ All repository paths are valid</info>');
        } else {
            $output->writeln('<error>✗ Some repository paths are invalid</error>');
        }
    }
}
