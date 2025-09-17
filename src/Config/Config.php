<?php

declare(strict_types=1);

namespace PhpMonorepoSplitter\Config;

use Symfony\Component\Yaml\Yaml;

class Config
{
    private array $config = [];
    private string $configPath;

    public function __construct(string $configPath = null)
    {
        $this->configPath = $configPath ?? getcwd() . '/monorepo-splitter.yaml';
        $this->loadConfig();
    }

    public function loadConfig(): void
    {
        if (!file_exists($this->configPath)) {
            $this->createDefaultConfig();
            return;
        }

        $this->config = Yaml::parseFile($this->configPath) ?? [];
    }

    public function saveConfig(): void
    {
        $yaml = Yaml::dump($this->config, 4, 2);
        file_put_contents($this->configPath, $yaml);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $keys = explode('.', $key);
        $value = $this->config;

        foreach ($keys as $k) {
            if (!is_array($value) || !array_key_exists($k, $value)) {
                return $default;
            }
            $value = $value[$k];
        }

        return $value;
    }

    public function set(string $key, mixed $value): void
    {
        $keys = explode('.', $key);
        $config = &$this->config;

        foreach ($keys as $k) {
            if (!isset($config[$k]) || !is_array($config[$k])) {
                $config[$k] = [];
            }
            $config = &$config[$k];
        }

        $config = $value;
    }

    public function getRepositories(): array
    {
        return $this->get('repositories', []);
    }

    public function getRepository(string $name): ?array
    {
        $repositories = $this->getRepositories();
        return $repositories[$name] ?? null;
    }

    public function setRepository(string $name, array $config): void
    {
        $repositories = $this->getRepositories();
        $repositories[$name] = $config;
        $this->set('repositories', $repositories);
    }

    public function getGlobalSettings(): array
    {
        return $this->get('global', [
            'source_path' => '.',
            'output_path' => './splits',
            'preserve_history' => true,
            'include_gitignore' => true,
            'backup_original' => false
        ]);
    }

    private function createDefaultConfig(): void
    {
        $this->config = [
            'global' => [
                'source_path' => '.',
                'output_path' => './splits',
                'preserve_history' => true,
                'include_gitignore' => true,
                'backup_original' => false
            ],
            'repositories' => []
        ];
        $this->saveConfig();
    }
}
