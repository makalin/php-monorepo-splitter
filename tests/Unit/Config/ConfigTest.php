<?php

declare(strict_types=1);

namespace PhpMonorepoSplitter\Tests\Unit\Config;

use PHPUnit\Framework\TestCase;
use PhpMonorepoSplitter\Config\Config;
use Symfony\Component\Filesystem\Filesystem;

class ConfigTest extends TestCase
{
    private string $tempDir;
    private Filesystem $filesystem;

    protected function setUp(): void
    {
        $this->filesystem = new Filesystem();
        $this->tempDir = sys_get_temp_dir() . '/monorepo-splitter-test-' . uniqid();
        $this->filesystem->mkdir($this->tempDir);
    }

    protected function tearDown(): void
    {
        $this->filesystem->remove($this->tempDir);
    }

    public function testLoadConfigWithNonExistentFile(): void
    {
        $configPath = $this->tempDir . '/non-existent.yaml';
        $config = new Config($configPath);
        
        $this->assertTrue($this->filesystem->exists($configPath));
        $this->assertIsArray($config->getRepositories());
        $this->assertEmpty($config->getRepositories());
    }

    public function testGetSetValue(): void
    {
        $configPath = $this->tempDir . '/config.yaml';
        $config = new Config($configPath);
        
        $config->set('test.value', 'test');
        $this->assertEquals('test', $config->get('test.value'));
        $this->assertEquals('default', $config->get('non.existent', 'default'));
    }

    public function testRepositoryManagement(): void
    {
        $configPath = $this->tempDir . '/config.yaml';
        $config = new Config($configPath);
        
        $repoConfig = [
            'name' => 'test-package',
            'description' => 'Test package',
            'paths' => ['packages/test-package']
        ];
        
        $config->setRepository('test', $repoConfig);
        $this->assertEquals($repoConfig, $config->getRepository('test'));
        $this->assertNull($config->getRepository('non-existent'));
        
        $repositories = $config->getRepositories();
        $this->assertArrayHasKey('test', $repositories);
    }

    public function testGlobalSettings(): void
    {
        $configPath = $this->tempDir . '/config.yaml';
        $config = new Config($configPath);
        
        $settings = $config->getGlobalSettings();
        $this->assertArrayHasKey('source_path', $settings);
        $this->assertArrayHasKey('output_path', $settings);
        $this->assertArrayHasKey('preserve_history', $settings);
    }
}
