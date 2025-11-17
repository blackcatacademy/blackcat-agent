<?php

declare(strict_types=1);

namespace BlackCat\Agent\Config;

final class SecurityPolicy
{
    /** @var array<string,bool> */
    private array $allowedModules;
    /** @var array<int,string> */
    private array $requiredIntegrations;
    /** @var array<string,string> */
    private array $minimumControls;

    /**
     * @param array<int,string> $allowedModules
     * @param array<int,string> $requiredIntegrations
     * @param array<string,string> $minimumControls
     */
    public function __construct(array $allowedModules, array $requiredIntegrations, array $minimumControls)
    {
        $this->allowedModules = [];
        foreach ($allowedModules as $module) {
            $module = trim((string) $module);
            if ($module !== '') {
                $this->allowedModules[$module] = true;
            }
        }
        $this->requiredIntegrations = array_values(array_filter(array_map('strval', $requiredIntegrations)));
        $this->minimumControls = [];
        foreach ($minimumControls as $control => $value) {
            if ($control !== '' && $value !== '') {
                $this->minimumControls[(string) $control] = (string) $value;
            }
        }
    }

    public function isAllowedModule(string $id): bool
    {
        return isset($this->allowedModules[$id]);
    }

    /**
     * @return array<int,string>
     */
    public function requiredIntegrations(): array
    {
        return $this->requiredIntegrations;
    }

    /**
     * @return array<string,string>
     */
    public function minimumControls(): array
    {
        return $this->minimumControls;
    }
}
