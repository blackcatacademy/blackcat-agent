<?php

declare(strict_types=1);

namespace BlackCat\Agent\Installer;

use BlackCat\Agent\Config\AgentConfig;
use BlackCat\Agent\Security\ShoppingListValidator;
use BlackCat\Agent\ShoppingList\ShoppingListLoader;
use BlackCat\Agent\Telemetry\AgentTelemetry;
use RuntimeException;

final class ShoppingListInstaller
{
    public function __construct(
        private readonly AgentConfig $config,
        private readonly ShoppingListValidator $validator,
        private readonly AgentTelemetry $telemetry,
        private readonly ?ShoppingListLoader $loader = null
    ) {
    }

    /**
     * @return array<int,string>
     */
    public function install(string $shoppingListPath, bool $dryRun = false): array
    {
        $payload = $this->loader()->fromFile($shoppingListPath);
        $report = $this->validator->report($payload);
        if (!$report->isSuccessful()) {
            $this->telemetry->record('shopping_list.invalid', $report->summary());
            throw new RuntimeException('Shopping list failed validation: ' . implode('; ', $report->errors()));
        }

        $modules = $report->modules();
        $this->telemetry->record('shopping_list.validated', [
            'path' => $shoppingListPath,
            'module_count' => count($modules),
            'warnings' => $report->warnings(),
        ]);

        if ($dryRun) {
            $this->telemetry->record('install.dry_run', ['modules' => $modules]);
            return $modules;
        }

        $command = $this->buildCommand($modules, $payload);
        $this->telemetry->record('install.start', ['command' => $command]);

        $descriptors = [
            0 => STDIN,
            1 => STDOUT,
            2 => STDERR,
        ];

        $process = proc_open($command, $descriptors, $pipes);
        if (!is_resource($process)) {
            $this->telemetry->record('install.error', ['reason' => 'proc_open_failed']);
            throw new RuntimeException('Unable to start installer process');
        }
        $status = proc_close($process);
        if ($status !== 0) {
            $this->telemetry->record('install.error', ['status' => $status]);
            throw new RuntimeException("Installer exited with status {$status}");
        }

        $this->telemetry->record('install.success', ['modules' => $modules]);
        return $modules;
    }

    private function loader(): ShoppingListLoader
    {
        return $this->loader ?? new ShoppingListLoader();
    }

    /**
     * @param array<int,string> $modules
     * @param array<string,mixed> $payload
     */
    private function buildCommand(array $modules, array $payload): string
    {
        $installer = $this->config->installerBinary();
        if (!is_file($installer)) {
            throw new RuntimeException("Installer binary not found: {$installer}");
        }

        $parts = ['php', $installer, 'install', '--modules=' . implode(',', $modules)];
        $flags = $payload['install']['flags'] ?? [];
        if (is_array($flags)) {
            foreach ($flags as $flag) {
                $flag = trim((string) $flag);
                if ($flag !== '') {
                    $parts[] = $flag;
                }
            }
        }

        return implode(' ', array_map('escapeshellarg', $parts));
    }
}
