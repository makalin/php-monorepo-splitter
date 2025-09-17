<?php

declare(strict_types=1);

namespace PhpMonorepoSplitter\Console\Commands;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use PhpMonorepoSplitter\Config\Config;

class ConfigCommand extends Command
{
    protected static $defaultName = 'config';
    protected static $defaultDescription = 'Manage configuration';

    protected function configure(): void
    {
        $this->setDescription('Manage configuration')
             ->addOption('config', 'c', InputOption::VALUE_REQUIRED, 'Path to configuration file', 'monorepo-splitter.yaml')
             ->addOption('show', null, InputOption::VALUE_NONE, 'Show current configuration')
             ->addOption('init', null, InputOption::VALUE_NONE, 'Initialize default configuration file');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $configPath = $input->getOption('config');
        $show = $input->getOption('show');
        $init = $input->getOption('init');

        try {
            if ($init) {
                $config = new Config($configPath);
                $output->writeln("<info>Initialized configuration file: {$configPath}</info>");
                return Command::SUCCESS;
            }

            if ($show) {
                $config = new Config($configPath);
                $this->showConfiguration($config, $output);
                return Command::SUCCESS;
            }

            $output->writeln('<info>Use --show to display configuration or --init to create default configuration</info>');
            return Command::SUCCESS;
        } catch (\Exception $e) {
            $output->writeln("<error>Error: {$e->getMessage()}</error>");
            return Command::FAILURE;
        }
    }

    private function showConfiguration(Config $config, OutputInterface $output): void
    {
        $output->writeln('<info>Configuration:</info>');
        
        $globalSettings = $config->getGlobalSettings();
        $output->writeln('  <comment>Global Settings:</comment>');
        foreach ($globalSettings as $key => $value) {
            $output->writeln("    {$key}: " . (is_bool($value) ? ($value ? 'true' : 'false') : $value));
        }
        
        $repositories = $config->getRepositories();
        $output->writeln('  <comment>Repositories:</comment>');
        
        if (empty($repositories)) {
            $output->writeln('    No repositories configured');
        } else {
            foreach ($repositories as $name => $repoConfig) {
                $output->writeln("    <info>{$name}:</info>");
                foreach ($repoConfig as $key => $value) {
                    if (is_array($value)) {
                        $output->writeln("      {$key}: " . implode(', ', $value));
                    } else {
                        $output->writeln("      {$key}: {$value}");
                    }
                }
            }
        }
    }
}
