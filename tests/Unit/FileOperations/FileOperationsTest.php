<?php

declare(strict_types=1);

namespace PhpMonorepoSplitter\Tests\Unit\FileOperations;

use PHPUnit\Framework\TestCase;
use PhpMonorepoSplitter\FileOperations\FileOperations;
use Monolog\Logger;
use Monolog\Handler\NullHandler;
use Symfony\Component\Filesystem\Filesystem;

class FileOperationsTest extends TestCase
{
    private FileOperations $fileOps;
    private string $tempDir;
    private Filesystem $filesystem;

    protected function setUp(): void
    {
        $logger = new Logger('test');
        $logger->pushHandler(new NullHandler());
        $this->fileOps = new FileOperations($logger);
        
        $this->filesystem = new Filesystem();
        $this->tempDir = sys_get_temp_dir() . '/monorepo-splitter-test-' . uniqid();
        $this->filesystem->mkdir($this->tempDir);
    }

    protected function tearDown(): void
    {
        $this->filesystem->remove($this->tempDir);
    }

    public function testCreateDirectory(): void
    {
        $dirPath = $this->tempDir . '/test-dir';
        $this->assertTrue($this->fileOps->createDirectory($dirPath));
        $this->assertTrue($this->fileOps->isDirectory($dirPath));
    }

    public function testWriteAndReadFile(): void
    {
        $filePath = $this->tempDir . '/test.txt';
        $content = 'Test content';
        
        $this->assertTrue($this->fileOps->writeFile($filePath, $content));
        $this->assertEquals($content, $this->fileOps->readFile($filePath));
        $this->assertTrue($this->fileOps->fileExists($filePath));
    }

    public function testFileExists(): void
    {
        $filePath = $this->tempDir . '/test.txt';
        $this->assertFalse($this->fileOps->fileExists($filePath));
        
        $this->fileOps->writeFile($filePath, 'test');
        $this->assertTrue($this->fileOps->fileExists($filePath));
    }

    public function testCreateGitignore(): void
    {
        $gitignorePath = $this->tempDir . '/.gitignore';
        $patterns = ['*.log', '*.cache'];
        
        $this->assertTrue($this->fileOps->createGitignore($this->tempDir, $patterns));
        $this->assertTrue($this->fileOps->fileExists($gitignorePath));
        
        $content = $this->fileOps->readFile($gitignorePath);
        $this->assertStringContainsString('*.log', $content);
        $this->assertStringContainsString('*.cache', $content);
    }
}
