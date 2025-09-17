<?php

declare(strict_types=1);

namespace PhpMonorepoSplitter\Tests\Integration\Splitter;

use PHPUnit\Framework\TestCase;
use PhpMonorepoSplitter\Config\Config;
use PhpMonorepoSplitter\Git\GitOperations;
use PhpMonorepoSplitter\FileOperations\FileOperations;
use PhpMonorepoSplitter\Splitter\MonorepoSplitter;
use Monolog\Logger;
use Monolog\Handler\NullHandler;
use Symfony\Component\Filesystem\Filesystem;

class MonorepoSplitterTest extends TestCase
{
    private MonorepoSplitter $splitter;
    private string $tempDir;
    private Filesystem $filesystem;
    private Config $config;

    protected function setUp(): void
    {
        $this->filesystem = new Filesystem();
        $this->tempDir = sys_get_temp_dir() . '/monorepo-splitter-test-' . uniqid();
        $this->filesystem->mkdir($this->tempDir);
        
        // Create test source structure
        $this->createTestSourceStructure();
        
        // Setup config
        $configPath = $this->tempDir . '/config.yaml';
        $this->config = new Config($configPath);
        $this->config->set('global.source_path', $this->tempDir . '/source');
        $this->config->set('global.output_path', $this->tempDir . '/output');
        
        // Setup logger
        $logger = new Logger('test');
        $logger->pushHandler(new NullHandler());
        
        // Setup services
        $gitOps = new GitOperations($logger, $this->tempDir);
        $fileOps = new FileOperations($logger);
        $this->splitter = new MonorepoSplitter($this->config, $gitOps, $fileOps, $logger);
    }

    protected function tearDown(): void
    {
        $this->filesystem->remove($this->tempDir);
    }

    public function testValidateConfiguration(): void
    {
        $errors = $this->splitter->validateConfiguration();
        $this->assertNotEmpty($errors); // Should have errors because no repositories configured
        
        // Add a repository configuration
        $this->config->setRepository('test-package', [
            'name' => 'test/package',
            'description' => 'Test package',
            'paths' => ['packages/test-package']
        ]);
        
        $errors = $this->splitter->validateConfiguration();
        $this->assertEmpty($errors);
    }

    public function testSplitRepository(): void
    {
        // Configure a test repository
        $this->config->setRepository('test-package', [
            'name' => 'test/package',
            'description' => 'Test package',
            'paths' => ['packages/test-package']
        ]);
        
        $result = $this->splitter->splitRepository('test-package');
        $this->assertTrue($result);
        
        // Check if output directory was created
        $outputPath = $this->tempDir . '/output/test-package';
        $this->assertTrue($this->filesystem->exists($outputPath));
        $this->assertTrue($this->filesystem->exists($outputPath . '/composer.json'));
    }

    private function createTestSourceStructure(): void
    {
        $sourceDir = $this->tempDir . '/source';
        $this->filesystem->mkdir($sourceDir);
        
        // Create package structure
        $packageDir = $sourceDir . '/packages/test-package';
        $this->filesystem->mkdir($packageDir);
        
        // Create composer.json
        $composerJson = [
            'name' => 'monorepo/test-package',
            'description' => 'Test package in monorepo',
            'type' => 'library',
            'autoload' => [
                'psr-4' => [
                    'Test\\Package\\' => 'src/'
                ]
            ]
        ];
        
        $this->filesystem->dumpFile(
            $packageDir . '/composer.json',
            json_encode($composerJson, JSON_PRETTY_PRINT)
        );
        
        // Create source files
        $srcDir = $packageDir . '/src';
        $this->filesystem->mkdir($srcDir);
        $this->filesystem->dumpFile($srcDir . '/TestClass.php', '<?php class TestClass {}');
        
        // Create README
        $this->filesystem->dumpFile($packageDir . '/README.md', '# Test Package');
    }
}
