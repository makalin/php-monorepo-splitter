<?php

declare(strict_types=1);

namespace PhpMonorepoSplitter\Git;

use Symfony\Component\Process\Process;
use Monolog\Logger;

class GitOperations
{
    private Logger $logger;
    private string $workingDirectory;

    public function __construct(Logger $logger, string $workingDirectory = '.')
    {
        $this->logger = $logger;
        $this->workingDirectory = $workingDirectory;
    }

    public function isGitRepository(): bool
    {
        return is_dir($this->workingDirectory . '/.git');
    }

    public function initializeRepository(string $path): bool
    {
        $this->logger->info("Initializing Git repository at: {$path}");
        
        $process = new Process(['git', 'init'], $path);
        $process->run();
        
        if (!$process->isSuccessful()) {
            $this->logger->error("Failed to initialize Git repository: " . $process->getErrorOutput());
            return false;
        }
        
        return true;
    }

    public function addRemote(string $name, string $url, string $path = null): bool
    {
        $workingDir = $path ?? $this->workingDirectory;
        $this->logger->info("Adding remote '{$name}' with URL: {$url}");
        
        $process = new Process(['git', 'remote', 'add', $name, $url], $workingDir);
        $process->run();
        
        if (!$process->isSuccessful()) {
            $this->logger->error("Failed to add remote: " . $process->getErrorOutput());
            return false;
        }
        
        return true;
    }

    public function addFiles(array $files, string $path = null): bool
    {
        $workingDir = $path ?? $this->workingDirectory;
        $this->logger->info("Adding files to Git: " . implode(', ', $files));
        
        $process = new Process(['git', 'add', ...$files], $workingDir);
        $process->run();
        
        if (!$process->isSuccessful()) {
            $this->logger->error("Failed to add files: " . $process->getErrorOutput());
            return false;
        }
        
        return true;
    }

    public function commit(string $message, string $path = null): bool
    {
        $workingDir = $path ?? $this->workingDirectory;
        $this->logger->info("Creating commit: {$message}");
        
        $process = new Process(['git', 'commit', '-m', $message], $workingDir);
        $process->run();
        
        if (!$process->isSuccessful()) {
            $this->logger->error("Failed to create commit: " . $process->getErrorOutput());
            return false;
        }
        
        return true;
    }

    public function createBranch(string $branchName, string $path = null): bool
    {
        $workingDir = $path ?? $this->workingDirectory;
        $this->logger->info("Creating branch: {$branchName}");
        
        $process = new Process(['git', 'checkout', '-b', $branchName], $workingDir);
        $process->run();
        
        if (!$process->isSuccessful()) {
            $this->logger->error("Failed to create branch: " . $process->getErrorOutput());
            return false;
        }
        
        return true;
    }

    public function push(string $remote = 'origin', string $branch = 'main', string $path = null): bool
    {
        $workingDir = $path ?? $this->workingDirectory;
        $this->logger->info("Pushing to {$remote}/{$branch}");
        
        $process = new Process(['git', 'push', '-u', $remote, $branch], $workingDir);
        $process->run();
        
        if (!$process->isSuccessful()) {
            $this->logger->error("Failed to push: " . $process->getErrorOutput());
            return false;
        }
        
        return true;
    }

    public function createTag(string $tagName, string $message = null, string $path = null): bool
    {
        $workingDir = $path ?? $this->workingDirectory;
        $this->logger->info("Creating tag: {$tagName}");
        
        $args = ['git', 'tag', '-a', $tagName];
        if ($message) {
            $args[] = '-m';
            $args[] = $message;
        }
        
        $process = new Process($args, $workingDir);
        $process->run();
        
        if (!$process->isSuccessful()) {
            $this->logger->error("Failed to create tag: " . $process->getErrorOutput());
            return false;
        }
        
        return true;
    }

    public function pushTags(string $remote = 'origin', string $path = null): bool
    {
        $workingDir = $path ?? $this->workingDirectory;
        $this->logger->info("Pushing tags to {$remote}");
        
        $process = new Process(['git', 'push', $remote, '--tags'], $workingDir);
        $process->run();
        
        if (!$process->isSuccessful()) {
            $this->logger->error("Failed to push tags: " . $process->getErrorOutput());
            return false;
        }
        
        return true;
    }

    public function getCurrentBranch(string $path = null): ?string
    {
        $workingDir = $path ?? $this->workingDirectory;
        
        $process = new Process(['git', 'branch', '--show-current'], $workingDir);
        $process->run();
        
        if (!$process->isSuccessful()) {
            return null;
        }
        
        return trim($process->getOutput());
    }

    public function getBranches(string $path = null): array
    {
        $workingDir = $path ?? $this->workingDirectory;
        
        $process = new Process(['git', 'branch', '-a'], $workingDir);
        $process->run();
        
        if (!$process->isSuccessful()) {
            return [];
        }
        
        $branches = [];
        $output = $process->getOutput();
        $lines = explode("\n", trim($output));
        
        foreach ($lines as $line) {
            $line = trim($line);
            if (str_starts_with($line, '*')) {
                $line = substr($line, 2);
            }
            if (!empty($line)) {
                $branches[] = $line;
            }
        }
        
        return $branches;
    }

    public function getTags(string $path = null): array
    {
        $workingDir = $path ?? $this->workingDirectory;
        
        $process = new Process(['git', 'tag', '-l'], $workingDir);
        $process->run();
        
        if (!$process->isSuccessful()) {
            return [];
        }
        
        $tags = [];
        $output = $process->getOutput();
        $lines = explode("\n", trim($output));
        
        foreach ($lines as $line) {
            $line = trim($line);
            if (!empty($line)) {
                $tags[] = $line;
            }
        }
        
        return $tags;
    }

    public function cloneRepository(string $url, string $path, string $branch = null): bool
    {
        $this->logger->info("Cloning repository from: {$url} to: {$path}");
        
        $args = ['git', 'clone', $url, $path];
        if ($branch) {
            $args[] = '--branch';
            $args[] = $branch;
        }
        
        $process = new Process($args);
        $process->run();
        
        if (!$process->isSuccessful()) {
            $this->logger->error("Failed to clone repository: " . $process->getErrorOutput());
            return false;
        }
        
        return true;
    }

    public function filterBranch(array $paths, string $branch = 'main', string $path = null): bool
    {
        $workingDir = $path ?? $this->workingDirectory;
        $this->logger->info("Filtering branch with paths: " . implode(', ', $paths));
        
        $filterCommand = 'git filter-branch --prune-empty --subdirectory-filter ' . implode(' ', $paths);
        $process = new Process(['bash', '-c', $filterCommand], $workingDir);
        $process->run();
        
        if (!$process->isSuccessful()) {
            $this->logger->error("Failed to filter branch: " . $process->getErrorOutput());
            return false;
        }
        
        return true;
    }
}
