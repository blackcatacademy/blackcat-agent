<?php

declare(strict_types=1);

namespace BlackCat\Agent\Value;

final class ValidationReport
{
    /** @var list<string> */
    private array $errors;

    /** @var list<string> */
    private array $warnings;

    /** @var list<string> */
    private array $modules;

    public function __construct(array $errors, array $warnings, array $modules)
    {
        $this->errors = array_values($errors);
        $this->warnings = array_values($warnings);
        $this->modules = array_values(array_unique($modules));
    }

    public function isSuccessful(): bool
    {
        return $this->errors === [];
    }

    /**
     * @return list<string>
     */
    public function errors(): array
    {
        return $this->errors;
    }

    /**
     * @return list<string>
     */
    public function warnings(): array
    {
        return $this->warnings;
    }

    /**
     * @return list<string>
     */
    public function modules(): array
    {
        return $this->modules;
    }

    /**
     * @return array<string,mixed>
     */
    public function summary(): array
    {
        return [
            'ok' => $this->isSuccessful(),
            'errors' => $this->errors,
            'warnings' => $this->warnings,
            'modules' => $this->modules,
            'timestamp' => gmdate('c'),
        ];
    }
}
