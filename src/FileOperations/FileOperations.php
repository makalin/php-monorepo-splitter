<?php

declare(strict_types=1);

namespace PhpMonorepoSplitter\FileOperations;

use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Finder\Finder;
use Monolog\Logger;

class FileOperations
{
    private Filesystem $filesystem;
    private Logger $logger;

    public function __construct(Logger $logger)
    {
        $this->filesystem = new Filesystem();
        $this->logger = $logger;
    }

    public function copyDirectory(string $source, string $destination, array $exclude = []): bool
    {
        try {
            $this->logger->info("Copying directory from {$source} to {$destination}");
            
            if (!$this->filesystem->exists($source)) {
                $this->logger->error("Source directory does not exist: {$source}");
                return false;
            }

            // Create destination directory if it doesn't exist
            $this->filesystem->mkdir($destination);

            $finder = new Finder();
            $finder->in($source)
                   ->ignoreDotFiles(false)
                   ->ignoreVCS(false);

            // Apply exclusions
            foreach ($exclude as $pattern) {
                $finder->notPath($pattern);
            }

            foreach ($finder as $file) {
                $relativePath = $file->getRelativePathname();
                $targetPath = $destination . '/' . $relativePath;

                if ($file->isDir()) {
                    $this->filesystem->mkdir($targetPath);
                } else {
                    $this->filesystem->copy($file->getPathname(), $targetPath, true);
                }
            }

            return true;
        } catch (\Exception $e) {
            $this->logger->error("Failed to copy directory: " . $e->getMessage());
            return false;
        }
    }

    public function copyFiles(array $files, string $destination, string $sourceBase = ''): bool
    {
        try {
            $this->logger->info("Copying files to {$destination}");
            
            $this->filesystem->mkdir($destination);

            foreach ($files as $file) {
                $sourcePath = $sourceBase ? $sourceBase . '/' . $file : $file;
                $targetPath = $destination . '/' . $file;

                if ($this->filesystem->exists($sourcePath)) {
                    $this->filesystem->copy($sourcePath, $targetPath, true);
                } else {
                    $this->logger->warning("File not found: {$sourcePath}");
                }
            }

            return true;
        } catch (\Exception $e) {
            $this->logger->error("Failed to copy files: " . $e->getMessage());
            return false;
        }
    }

    public function createDirectory(string $path): bool
    {
        try {
            $this->filesystem->mkdir($path);
            $this->logger->info("Created directory: {$path}");
            return true;
        } catch (\Exception $e) {
            $this->logger->error("Failed to create directory: " . $e->getMessage());
            return false;
        }
    }

    public function removeDirectory(string $path): bool
    {
        try {
            if ($this->filesystem->exists($path)) {
                $this->filesystem->remove($path);
                $this->logger->info("Removed directory: {$path}");
            }
            return true;
        } catch (\Exception $e) {
            $this->logger->error("Failed to remove directory: " . $e->getMessage());
            return false;
        }
    }

    public function findFiles(string $directory, array $patterns = [], array $exclude = []): array
    {
        try {
            $finder = new Finder();
            $finder->in($directory)
                   ->files()
                   ->ignoreDotFiles(false)
                   ->ignoreVCS(false);

            // Apply include patterns
            foreach ($patterns as $pattern) {
                $finder->name($pattern);
            }

            // Apply exclude patterns
            foreach ($exclude as $pattern) {
                $finder->notPath($pattern);
            }

            $files = [];
            foreach ($finder as $file) {
                $files[] = $file->getRelativePathname();
            }

            return $files;
        } catch (\Exception $e) {
            $this->logger->error("Failed to find files: " . $e->getMessage());
            return [];
        }
    }

    public function readFile(string $path): ?string
    {
        try {
            if (!$this->filesystem->exists($path)) {
                return null;
            }

            return file_get_contents($path);
        } catch (\Exception $e) {
            $this->logger->error("Failed to read file: " . $e->getMessage());
            return null;
        }
    }

    public function writeFile(string $path, string $content): bool
    {
        try {
            $this->filesystem->dumpFile($path, $content);
            $this->logger->info("Written file: {$path}");
            return true;
        } catch (\Exception $e) {
            $this->logger->error("Failed to write file: " . $e->getMessage());
            return false;
        }
    }

    public function fileExists(string $path): bool
    {
        return $this->filesystem->exists($path);
    }

    public function isDirectory(string $path): bool
    {
        return is_dir($path);
    }

    public function isFile(string $path): bool
    {
        return is_file($path);
    }

    public function getFileSize(string $path): int
    {
        if (!$this->fileExists($path)) {
            return 0;
        }

        return filesize($path);
    }

    public function getDirectorySize(string $path): int
    {
        if (!$this->isDirectory($path)) {
            return 0;
        }

        $size = 0;
        $finder = new Finder();
        $finder->in($path)->files();

        foreach ($finder as $file) {
            $size += $file->getSize();
        }

        return $size;
    }

    public function createBackup(string $source, string $backupPath): bool
    {
        try {
            $this->logger->info("Creating backup of {$source} to {$backupPath}");
            
            if ($this->isDirectory($source)) {
                return $this->copyDirectory($source, $backupPath);
            } else {
                $this->filesystem->copy($source, $backupPath, true);
                return true;
            }
        } catch (\Exception $e) {
            $this->logger->error("Failed to create backup: " . $e->getMessage());
            return false;
        }
    }

    public function updateComposerJson(string $path, array $packageConfig): bool
    {
        try {
            $composerPath = $path . '/composer.json';
            
            if (!$this->fileExists($composerPath)) {
                $this->logger->warning("composer.json not found at {$composerPath}");
                return false;
            }

            $composerContent = $this->readFile($composerPath);
            if (!$composerContent) {
                return false;
            }

            $composer = json_decode($composerContent, true);
            if (!$composer) {
                $this->logger->error("Invalid JSON in composer.json");
                return false;
            }

            // Update package information
            if (isset($packageConfig['name'])) {
                $composer['name'] = $packageConfig['name'];
            }
            if (isset($packageConfig['description'])) {
                $composer['description'] = $packageConfig['description'];
            }
            if (isset($packageConfig['keywords'])) {
                $composer['keywords'] = $packageConfig['keywords'];
            }

            $updatedContent = json_encode($composer, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
            return $this->writeFile($composerPath, $updatedContent);
        } catch (\Exception $e) {
            $this->logger->error("Failed to update composer.json: " . $e->getMessage());
            return false;
        }
    }

    public function createGitignore(string $path, array $patterns = []): bool
    {
        try {
            $gitignorePath = $path . '/.gitignore';
            $defaultPatterns = [
                '/vendor/',
                'composer.lock',
                '.env',
                '*.log',
                '*.cache',
                '.phpunit.result.cache',
                'coverage/',
                'build/',
                'dist/'
            ];

            $allPatterns = array_merge($defaultPatterns, $patterns);
            $content = implode("\n", $allPatterns) . "\n";

            return $this->writeFile($gitignorePath, $content);
        } catch (\Exception $e) {
            $this->logger->error("Failed to create .gitignore: " . $e->getMessage());
            return false;
        }
    }
}
