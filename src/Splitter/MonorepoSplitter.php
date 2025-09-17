<?php

declare(strict_types=1);

namespace PhpMonorepoSplitter\Splitter;

use PhpMonorepoSplitter\Config\Config;
use PhpMonorepoSplitter\Git\GitOperations;
use PhpMonorepoSplitter\FileOperations\FileOperations;
use Monolog\Logger;

class MonorepoSplitter
{
    private Config $config;
    private GitOperations $gitOps;
    private FileOperations $fileOps;
    private Logger $logger;

    public function __construct(Config $config, GitOperations $gitOps, FileOperations $fileOps, Logger $logger)
    {
        $this->config = $config;
        $this->gitOps = $gitOps;
        $this->fileOps = $fileOps;
        $this->logger = $logger;
    }

    public function splitRepository(string $repositoryName): bool
    {
        $this->logger->info("Starting split for repository: {$repositoryName}");

        $repoConfig = $this->config->getRepository($repositoryName);
        if (!$repoConfig) {
            $this->logger->error("Repository configuration not found: {$repositoryName}");
            return false;
        }

        $globalSettings = $this->config->getGlobalSettings();
        $sourcePath = $globalSettings['source_path'];
        $outputPath = $globalSettings['output_path'];

        // Create output directory
        $repoOutputPath = $outputPath . '/' . $repositoryName;
        if (!$this->fileOps->createDirectory($repoOutputPath)) {
            return false;
        }

        // Copy files
        if (!$this->copyRepositoryFiles($repoConfig, $sourcePath, $repoOutputPath)) {
            return false;
        }

        // Initialize Git repository
        if (!$this->gitOps->initializeRepository($repoOutputPath)) {
            return false;
        }

        // Add remote if specified
        if (isset($repoConfig['remote_url'])) {
            if (!$this->gitOps->addRemote('origin', $repoConfig['remote_url'], $repoOutputPath)) {
                $this->logger->warning("Failed to add remote, continuing without it");
            }
        }

        // Create initial commit
        if (!$this->gitOps->addFiles(['.'], $repoOutputPath)) {
            return false;
        }

        $commitMessage = $this->generateCommitMessage($repositoryName, $repoConfig);
        if (!$this->gitOps->commit($commitMessage, $repoOutputPath)) {
            return false;
        }

        // Create branch if specified
        $branch = $repoConfig['branch'] ?? 'main';
        if ($branch !== 'main') {
            if (!$this->gitOps->createBranch($branch, $repoOutputPath)) {
                $this->logger->warning("Failed to create branch {$branch}, using main");
            }
        }

        $this->logger->info("Successfully split repository: {$repositoryName}");
        return true;
    }

    public function splitAllRepositories(): array
    {
        $repositories = $this->config->getRepositories();
        $results = [];

        foreach (array_keys($repositories) as $repoName) {
            $this->logger->info("Processing repository: {$repoName}");
            $results[$repoName] = $this->splitRepository($repoName);
        }

        return $results;
    }

    public function pushRepository(string $repositoryName): bool
    {
        $this->logger->info("Pushing repository: {$repositoryName}");

        $repoConfig = $this->config->getRepository($repositoryName);
        if (!$repoConfig) {
            $this->logger->error("Repository configuration not found: {$repositoryName}");
            return false;
        }

        $globalSettings = $this->config->getGlobalSettings();
        $outputPath = $globalSettings['output_path'];
        $repoPath = $outputPath . '/' . $repositoryName;

        if (!$this->fileOps->isDirectory($repoPath)) {
            $this->logger->error("Repository directory not found: {$repoPath}");
            return false;
        }

        $branch = $repoConfig['branch'] ?? 'main';
        
        if (!$this->gitOps->push('origin', $branch, $repoPath)) {
            return false;
        }

        // Push tags if any
        $this->gitOps->pushTags('origin', $repoPath);

        $this->logger->info("Successfully pushed repository: {$repositoryName}");
        return true;
    }

    public function pushAllRepositories(): array
    {
        $repositories = $this->config->getRepositories();
        $results = [];

        foreach (array_keys($repositories) as $repoName) {
            $this->logger->info("Pushing repository: {$repoName}");
            $results[$repoName] = $this->pushRepository($repoName);
        }

        return $results;
    }

    public function createTag(string $repositoryName, string $version): bool
    {
        $this->logger->info("Creating tag {$version} for repository: {$repositoryName}");

        $repoConfig = $this->config->getRepository($repositoryName);
        if (!$repoConfig) {
            $this->logger->error("Repository configuration not found: {$repositoryName}");
            return false;
        }

        $globalSettings = $this->config->getGlobalSettings();
        $outputPath = $globalSettings['output_path'];
        $repoPath = $outputPath . '/' . $repositoryName;

        if (!$this->fileOps->isDirectory($repoPath)) {
            $this->logger->error("Repository directory not found: {$repoPath}");
            return false;
        }

        $tagPrefix = $repoConfig['tag_prefix'] ?? '';
        $tagName = $tagPrefix . $version;
        $tagMessage = "Release {$version}";

        if (!$this->gitOps->createTag($tagName, $tagMessage, $repoPath)) {
            return false;
        }

        if (!$this->gitOps->pushTags('origin', $repoPath)) {
            return false;
        }

        $this->logger->info("Successfully created and pushed tag: {$tagName}");
        return true;
    }

    private function copyRepositoryFiles(array $repoConfig, string $sourcePath, string $destinationPath): bool
    {
        $paths = $repoConfig['paths'] ?? [];
        $exclude = $repoConfig['exclude'] ?? [];

        if (empty($paths)) {
            $this->logger->error("No paths specified for repository");
            return false;
        }

        // Copy each specified path
        foreach ($paths as $path) {
            $sourceFullPath = $sourcePath . '/' . $path;
            $destFullPath = $destinationPath . '/' . basename($path);

            if (!$this->fileOps->fileExists($sourceFullPath)) {
                $this->logger->warning("Path not found: {$sourceFullPath}");
                continue;
            }

            if ($this->fileOps->isDirectory($sourceFullPath)) {
                if (!$this->fileOps->copyDirectory($sourceFullPath, $destFullPath, $exclude)) {
                    $this->logger->error("Failed to copy directory: {$sourceFullPath}");
                    return false;
                }
            } else {
                if (!$this->fileOps->copyFiles([$path], $destinationPath, $sourcePath)) {
                    $this->logger->error("Failed to copy file: {$sourceFullPath}");
                    return false;
                }
            }
        }

        // Copy dependencies if specified
        if (isset($repoConfig['dependencies'])) {
            foreach ($repoConfig['dependencies'] as $depPath) {
                $sourceFullPath = $sourcePath . '/' . $depPath;
                $destFullPath = $destinationPath . '/dependencies/' . basename($depPath);

                if ($this->fileOps->fileExists($sourceFullPath)) {
                    if ($this->fileOps->isDirectory($sourceFullPath)) {
                        $this->fileOps->copyDirectory($sourceFullPath, $destFullPath);
                    } else {
                        $this->fileOps->copyFiles([$depPath], dirname($destFullPath), $sourcePath);
                    }
                }
            }
        }

        // Update composer.json if it exists
        $composerPath = $destinationPath . '/composer.json';
        if ($this->fileOps->fileExists($composerPath)) {
            $this->updateComposerForSplit($composerPath, $repoConfig);
        }

        // Create .gitignore
        $gitignorePatterns = $repoConfig['gitignore_patterns'] ?? [];
        $this->fileOps->createGitignore($destinationPath, $gitignorePatterns);

        return true;
    }

    private function updateComposerForSplit(string $composerPath, array $repoConfig): void
    {
        $composerContent = $this->fileOps->readFile($composerPath);
        if (!$composerContent) {
            return;
        }

        $composer = json_decode($composerContent, true);
        if (!$composer) {
            return;
        }

        // Update package name
        if (isset($repoConfig['name'])) {
            $composer['name'] = $repoConfig['name'];
        }

        // Update description
        if (isset($repoConfig['description'])) {
            $composer['description'] = $repoConfig['description'];
        }

        // Update keywords
        if (isset($repoConfig['keywords'])) {
            $composer['keywords'] = $repoConfig['keywords'];
        }

        // Update autoload paths if needed
        if (isset($composer['autoload']['psr-4'])) {
            $newAutoload = [];
            foreach ($composer['autoload']['psr-4'] as $namespace => $path) {
                // Adjust paths for split structure
                $newAutoload[$namespace] = $path;
            }
            $composer['autoload']['psr-4'] = $newAutoload;
        }

        $updatedContent = json_encode($composer, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        $this->fileOps->writeFile($composerPath, $updatedContent);
    }

    private function generateCommitMessage(string $repositoryName, array $repoConfig): string
    {
        $description = $repoConfig['description'] ?? "Split from monorepo";
        return "Initial commit for {$repositoryName}\n\n{$description}";
    }

    public function validateConfiguration(): array
    {
        $errors = [];
        $repositories = $this->config->getRepositories();

        if (empty($repositories)) {
            $errors[] = "No repositories configured";
            return $errors;
        }

        foreach ($repositories as $name => $config) {
            if (!isset($config['paths']) || empty($config['paths'])) {
                $errors[] = "Repository '{$name}' has no paths specified";
            }

            if (!isset($config['name'])) {
                $errors[] = "Repository '{$name}' has no name specified";
            }
        }

        $globalSettings = $this->config->getGlobalSettings();
        if (!isset($globalSettings['source_path']) || !$this->fileOps->isDirectory($globalSettings['source_path'])) {
            $errors[] = "Invalid or missing source_path in global settings";
        }

        return $errors;
    }
}
