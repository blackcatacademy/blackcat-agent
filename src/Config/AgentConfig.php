<?php

declare(strict_types=1);

namespace BlackCat\Agent\Config;

use InvalidArgumentException;

final class AgentConfig
{
    /** @var array<string,mixed> */
    private array $payload;
    private SecurityPolicy $securityPolicy;

    private function __construct(array $payload)
    {
        $this->payload = $payload;
        $security = $payload['security'] ?? [];
        $this->securityPolicy = new SecurityPolicy(
            self::stringList($security['allowed_modules'] ?? []),
            self::stringList($security['require_integrations'] ?? []),
            self::stringMap($security['min_controls'] ?? [])
        );
    }

    public static function fromFile(string $path): self
    {
        if (!is_file($path)) {
            throw new InvalidArgumentException("Agent config missing: {$path}");
        }

        $payload = require $path;
        if (!is_array($payload)) {
            throw new InvalidArgumentException('Agent config must return array payload');
        }

        $profileEnv = self::loadProfileEnv($payload);
        $resolved = self::resolve($payload, $profileEnv);
        return new self($resolved);
    }

    public function installerBinary(): string
    {
        $bin = $this->payload['installer_bin'] ?? __DIR__ . '/../../blackcat-installer/bin/installer';
        return (string) $bin;
    }

    public function catalogFile(): ?string
    {
        $file = $this->payload['catalog_file'] ?? null;
        if ($file === null) {
            return null;
        }

        return (string) $file;
    }

    public function telemetryLogFile(): string
    {
        $file = $this->payload['telemetry']['log_file'] ?? __DIR__ . '/../var/telemetry.ndjson';
        return (string) $file;
    }

    public function telemetryMetricsFile(): ?string
    {
        $file = $this->payload['telemetry']['metrics_file'] ?? null;
        return $file ? (string) $file : null;
    }

    public function templatePath(string $key): string
    {
        $templates = $this->payload['templates'] ?? [];
        $path = $templates[$key] ?? null;
        if (!$path) {
            throw new InvalidArgumentException("Template '{$key}' not configured");
        }

        return (string) $path;
    }

    public function securityPolicy(): SecurityPolicy
    {
        return $this->securityPolicy;
    }

    /**
     * @return array<string,mixed>
     */
    public function export(): array
    {
        return $this->payload;
    }

    /**
     * @param mixed $value
     * @return mixed
     */
    private static function resolve(mixed $value, array $profileEnv): mixed
    {
        if (is_string($value)) {
            if (preg_match('/^\$\{env:([^}]+)}/', $value, $matches)) {
                $variable = $matches[1];
                return $profileEnv[$variable] ?? getenv($variable) ?: '';
            }

            if (preg_match('/^\$\{file:([^}]+)}/', $value, $matches)) {
                $file = $matches[1];
                if (!is_string($file) || !is_file($file)) {
                    return '';
                }

                return trim((string) file_get_contents($file));
            }

            return $value;
        }

        if (is_array($value)) {
            $resolved = [];
            foreach ($value as $key => $inner) {
                $resolved[$key] = self::resolve($inner, $profileEnv);
            }

            return $resolved;
        }

        return $value;
    }

    /**
     * @param array<string,mixed> $payload
     * @return array<string,string>
     */
    private static function loadProfileEnv(array $payload): array
    {
        $profile = $payload['config_profile'] ?? null;
        if (!is_array($profile)) {
            return [];
        }

        $file = $profile['file'] ?? null;
        if (!is_string($file) || !is_file($file)) {
            return [];
        }

        $targetEnv = $profile['environment'] ?? null;
        $targetName = $profile['name'] ?? null;

        $autoload = dirname(__DIR__, 3) . '/blackcat-config/src/autoload.php';
        if (is_file($autoload)) {
            require_once $autoload;
        }

        if (class_exists('\\BlackCat\\Config\\Config\\ProfileConfig')) {
            $profiles = \BlackCat\Config\Config\ProfileConfig::fromFile($file)->profiles();
            foreach ($profiles as $configProfile) {
                $match = ($targetName && $configProfile->name() === $targetName)
                    || ($targetEnv && $configProfile->environment() === $targetEnv);
                if ($match) {
                    return $configProfile->env();
                }
            }
        }

        $raw = require $file;
        if (!is_array($raw)) {
            return [];
        }

        foreach ($raw as $candidate) {
            $match = ($targetName && ($candidate['name'] ?? null) === $targetName)
                || ($targetEnv && ($candidate['environment'] ?? null) === $targetEnv);
            if ($match) {
                $env = $candidate['env'] ?? [];
                if (is_array($env)) {
                    $result = [];
                    foreach ($env as $key => $value) {
                        $result[(string) $key] = (string) $value;
                    }
                    return $result;
                }
            }
        }

        return [];
    }

    /**
     * @param mixed $value
     * @return array<int,string>
     */
    private static function stringList(mixed $value): array
    {
        if (!is_array($value)) {
            return [];
        }

        $result = [];
        foreach ($value as $item) {
            $item = trim((string) $item);
            if ($item !== '') {
                $result[] = $item;
            }
        }

        return $result;
    }

    /**
     * @param mixed $value
     * @return array<string,string>
     */
    private static function stringMap(mixed $value): array
    {
        if (!is_array($value)) {
            return [];
        }

        $result = [];
        foreach ($value as $key => $item) {
            $key = (string) $key;
            $item = (string) $item;
            if ($key !== '' && $item !== '') {
                $result[$key] = $item;
            }
        }

        return $result;
    }
}
