<?php

declare(strict_types=1);

namespace BlackCat\Agent\Catalog;

use RuntimeException;

final class ModuleCatalog
{
    /** @var array<string,array<string,mixed>> */
    private array $modules;

    /** @param array<string,array<string,mixed>> $modules */
    private function __construct(array $modules)
    {
        $this->modules = $modules;
    }

    public static function fromFile(?string $file): self
    {
        $data = null;
        if ($file && is_file($file)) {
            $json = file_get_contents($file);
            if ($json === false) {
                throw new RuntimeException("Unable to read catalog file: {$file}");
            }

            $decoded = json_decode($json, true);
            if (!is_array($decoded)) {
                throw new RuntimeException('Catalog must be JSON array');
            }
            $data = $decoded;
        } else {
            $data = self::defaultModules();
        }

        $modules = [];
        foreach ($data as $item) {
            if (!is_array($item)) {
                continue;
            }
            $id = trim((string) ($item['id'] ?? ''));
            if ($id === '') {
                continue;
            }
            $modules[$id] = [
                'tags' => is_array($item['tags'] ?? null) ? array_values($item['tags']) : [],
                'integrations' => is_array($item['integrations'] ?? null) ? array_values($item['integrations']) : [],
            ];
        }

        return new self($modules);
    }

    public function has(string $id): bool
    {
        return isset($this->modules[$id]);
    }

    /**
     * @return array<string,mixed>
     */
    public function metadata(string $id): array
    {
        return $this->modules[$id] ?? [];
    }

    /**
     * @return array<int,string>
     */
    public function moduleIds(): array
    {
        return array_keys($this->modules);
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    private static function defaultModules(): array
    {
        return [
            ['id' => 'blackcat-core.api', 'tags' => ['core'], 'integrations' => ['blackcat-database']],
            ['id' => 'blackcat-auth.gateway', 'tags' => ['security'], 'integrations' => ['blackcat-auth']],
            ['id' => 'blackcat-analytics.pipeline', 'tags' => ['analytics'], 'integrations' => ['blackcat-data']],
        ];
    }
}
