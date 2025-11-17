<?php

declare(strict_types=1);

namespace BlackCat\Agent\ShoppingList;

use InvalidArgumentException;

final class ShoppingListLoader
{
    /**
     * @return array<string,mixed>
     */
    public function fromFile(string $path): array
    {
        if (!is_file($path)) {
            throw new InvalidArgumentException("Shopping list not found: {$path}");
        }

        $json = file_get_contents($path);
        if ($json === false) {
            throw new InvalidArgumentException("Unable to read {$path}");
        }

        $data = json_decode($json, true);
        if (!is_array($data)) {
            throw new InvalidArgumentException('Shopping list must be JSON.');
        }

        return $data;
    }

    /**
     * @param array<string,mixed> $shoppingList
     * @return list<array<string,mixed>>
     */
    public function modules(array $shoppingList): array
    {
        $modules = $shoppingList['modules'] ?? [];
        if (!is_array($modules)) {
            return [];
        }

        $normalized = [];
        foreach ($modules as $module) {
            if (!is_array($module)) {
                continue;
            }

            $normalized[] = $this->normalizeModule($module);
        }

        return $normalized;
    }

    /**
     * @param array<string,mixed> $shoppingList
     * @return list<string>
     */
    public function moduleIds(array $shoppingList): array
    {
        return array_map(
            static fn (array $module): string => (string) $module['id'],
            $this->modules($shoppingList)
        );
    }

    /**
     * @param array<string,mixed> $shoppingList
     * @return list<string>
     */
    public function integrations(array $shoppingList): array
    {
        $modules = $this->modules($shoppingList);
        $integrations = [];
        foreach ($modules as $module) {
            foreach ($this->normalizeIntegrations($module['integrations']) as $integration) {
                $integrations[$integration] = true;
            }
        }

        return array_keys($integrations);
    }

    /**
     * @param array<string,mixed> $module
     * @return array<string,mixed>
     */
    private function normalizeModule(array $module): array
    {
        $id = (string) ($module['id'] ?? $module['name'] ?? '');
        if ($id === '') {
            throw new InvalidArgumentException('Module missing id or name field.');
        }

        return [
            'id' => $id,
            'integrations' => $this->normalizeIntegrations($module['integrations'] ?? []),
            'security' => $this->normalizeArray($module['security'] ?? []),
            'metadata' => $this->normalizeArray($module['metadata'] ?? []),
            'controls' => $this->normalizeArray($module['controls'] ?? []),
        ];
    }

    /**
     * @param mixed $value
     * @return list<string>
     */
    private function normalizeIntegrations(mixed $value): array
    {
        if (!is_array($value)) {
            return [];
        }

        $list = [];
        foreach ($value as $key => $candidate) {
            if (is_string($candidate)) {
                $list[] = $candidate;
                continue;
            }

            if (is_array($candidate) && isset($candidate['id'])) {
                $list[] = (string) $candidate['id'];
                continue;
            }

            if (is_string($key) && $candidate) {
                $list[] = (string) $key;
            }
        }

        return array_values(array_unique(array_map('strval', $list)));
    }

    /**
     * @param mixed $value
     * @return array<string,string>
     */
    private function normalizeArray(mixed $value): array
    {
        if (!is_array($value)) {
            return [];
        }

        $result = [];
        foreach ($value as $key => $item) {
            $key = (string) $key;
            $item = (string) $item;
            if ($key !== '') {
                $result[$key] = $item;
            }
        }

        return $result;
    }
}
