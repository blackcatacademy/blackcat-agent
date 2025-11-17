<?php

declare(strict_types=1);

namespace BlackCat\Agent\Application;

use BlackCat\Agent\Config\AgentConfig;
use BlackCat\Agent\Installer\ShoppingListInstaller;
use BlackCat\Agent\Security\ShoppingListValidator;
use BlackCat\Agent\ShoppingList\ShoppingListLoader;
use BlackCat\Agent\Telemetry\AgentTelemetry;
use BlackCat\Agent\Value\ValidationReport;
use RuntimeException;

final class AgentApplication
{
    public function __construct(
        private readonly AgentConfig $config,
        private readonly AgentTelemetry $telemetry,
        private readonly ShoppingListInstaller $installer,
        private readonly ShoppingListValidator $validator,
        private readonly ShoppingListLoader $loader
    ) {
    }

    public function renderTemplate(string $type): string
    {
        $key = match ($type) {
            'shopping-list', 'shopping_list' => 'shopping_list_markdown',
            'json', 'schema' => 'shopping_list_schema',
            default => throw new RuntimeException("Unknown template type '{$type}'"),
        };

        $path = $this->config->templatePath($key);
        $contents = file_get_contents($path);
        if ($contents === false) {
            throw new RuntimeException("Unable to read template {$path}");
        }

        $this->telemetry->record('template.rendered', ['type' => $type]);
        return $contents;
    }

    public function questions(): string
    {
        $path = $this->config->templatePath('questions');
        $contents = file_get_contents($path);
        if ($contents === false) {
            throw new RuntimeException("Unable to read {$path}");
        }

        $decoded = json_decode($contents, true);
        $count = is_array($decoded) ? count($decoded) : 0;
        $this->telemetry->record('questions.requested', ['count' => $count]);
        return $contents;
    }

    /**
     * @return array<int,string>
     */
    public function install(string $shoppingListPath, bool $dryRun = false): array
    {
        return $this->installer->install($shoppingListPath, $dryRun);
    }

    public function validate(string $shoppingListPath): ValidationReport
    {
        $payload = $this->loader->fromFile($shoppingListPath);
        $report = $this->validator->report($payload);
        $this->telemetry->record('shopping_list.validation_request', $report->summary());
        return $report;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function telemetryTail(int $limit = 10): array
    {
        return $this->telemetry->tail($limit);
    }

    /**
     * @return array<string,mixed>
     */
    public function configDump(): array
    {
        return $this->config->export();
    }

    /**
     * @return array<string,mixed>
     */
    public function integrationDiagnostics(): array
    {
        $installer = $this->config->installerBinary();
        $logFile = $this->config->telemetryLogFile();
        $metricsFile = $this->config->telemetryMetricsFile();

        return [
            'installer' => [
                'binary' => $installer,
                'exists' => is_file($installer),
            ],
            'telemetry' => [
                'log_file' => $logFile,
                'log_exists' => is_file($logFile),
                'metrics_file' => $metricsFile,
                'metrics_exists' => $metricsFile ? is_file($metricsFile) : false,
            ],
        ];
    }
}
