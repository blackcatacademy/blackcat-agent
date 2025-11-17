<?php

declare(strict_types=1);

namespace BlackCat\Agent\Security;

use BlackCat\Agent\Catalog\ModuleCatalog;
use BlackCat\Agent\Config\SecurityPolicy;
use BlackCat\Agent\ShoppingList\ShoppingListLoader;
use BlackCat\Agent\Value\ValidationReport;
use RuntimeException;

final class ShoppingListValidator
{
    private ModuleCatalog $catalog;

    private SecurityPolicy $policy;

    private ShoppingListLoader $loader;

    public function __construct(ModuleCatalog $catalog, SecurityPolicy $policy, ?ShoppingListLoader $loader = null)
    {
        $this->catalog = $catalog;
        $this->policy = $policy;
        $this->loader = $loader ?? new ShoppingListLoader();
    }

    /**
     * @param array<string,mixed> $shoppingList
     * @return array<int,string>
     */
    public function validate(array $shoppingList): array
    {
        $report = $this->report($shoppingList);
        if (!$report->isSuccessful()) {
            throw new RuntimeException('Shopping list failed validation: ' . implode('; ', $report->errors()));
        }

        return $report->modules();
    }

    /**
     * @param array<string,mixed> $shoppingList
     */
    public function report(array $shoppingList): ValidationReport
    {
        $modules = $this->loader->modules($shoppingList);
        $errors = [];
        $warnings = [];

        if ($modules === []) {
            $errors[] = 'Shopping list is empty.';
        }

        $integrations = [];
        $controls = $this->policy->minimumControls();

        foreach ($modules as $module) {
            $id = (string) $module['id'];

            if (!$this->catalog->has($id)) {
                $warnings[] = "{$id} not found in catalog.";
            }

            if (!$this->policy->isAllowedModule($id)) {
                $errors[] = "{$id} is not permitted by security policy.";
            }

            foreach ($module['integrations'] as $integration) {
                $integrations[$integration] = true;
            }

            foreach ($controls as $control => $expected) {
                $actual = $module['controls'][$control]
                    ?? $module['security'][$control]
                    ?? null;
                if ($actual !== $expected) {
                    $errors[] = "{$id} missing control {$control}={$expected}.";
                }
            }

            $integrity = $module['metadata']['integrity'] ?? null;
            if (!is_string($integrity) || $integrity === '') {
                $warnings[] = "{$id} missing metadata.integrity.";
            }
        }

        $missingIntegrations = array_values(
            array_diff($this->policy->requiredIntegrations(), array_keys($integrations))
        );
        if ($missingIntegrations !== []) {
            $errors[] = 'Missing required integrations: ' . implode(', ', $missingIntegrations);
        }

        $moduleIds = array_map(static fn (array $module): string => (string) $module['id'], $modules);

        return new ValidationReport($errors, $warnings, $moduleIds);
    }

    public function loader(): ShoppingListLoader
    {
        return $this->loader;
    }
}
