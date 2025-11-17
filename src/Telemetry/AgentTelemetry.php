<?php

declare(strict_types=1);

namespace BlackCat\Agent\Telemetry;

use BlackCat\Agent\Config\AgentConfig;
use RuntimeException;

final class AgentTelemetry
{
    private string $logFile;
    private ?string $metricsFile;
    /** @var array<string,float> */
    private array $metrics = [];

    public function __construct(string $logFile, ?string $metricsFile)
    {
        $this->logFile = $logFile;
        $this->metricsFile = $metricsFile;
        $this->bootstrap();
    }

    public static function fromConfig(AgentConfig $config): self
    {
        return new self($config->telemetryLogFile(), $config->telemetryMetricsFile());
    }

    public function record(string $event, array $context = []): void
    {
        $entry = [
            'timestamp' => date(DATE_ATOM),
            'event' => $event,
            'context' => $context,
        ];

        $payload = json_encode($entry, JSON_THROW_ON_ERROR);
        if (file_put_contents($this->logFile, $payload . PHP_EOL, FILE_APPEND) === false) {
            throw new RuntimeException('Unable to write telemetry log');
        }

        $this->incrementMetric('blackcat_agent_events_total');
        $normalized = preg_replace('/[^a-z0-9_]+/i', '_', $event) ?: 'event';
        $this->incrementMetric('blackcat_agent_event_' . strtolower($normalized) . '_total');
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function tail(int $limit = 10): array
    {
        if (!is_file($this->logFile)) {
            return [];
        }

        $lines = file($this->logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (!is_array($lines)) {
            return [];
        }

        $slice = array_slice($lines, -1 * max(1, $limit));
        $events = [];
        foreach ($slice as $line) {
            $decoded = json_decode($line, true);
            if (is_array($decoded)) {
                $events[] = $decoded;
            }
        }

        return $events;
    }

    public function incrementMetric(string $metric, float $value = 1): void
    {
        $this->metrics[$metric] = ($this->metrics[$metric] ?? 0) + $value;
        $this->persistMetrics();
    }

    private function bootstrap(): void
    {
        $logDir = dirname($this->logFile);
        if (!is_dir($logDir) && !mkdir($logDir, 0775, true) && !is_dir($logDir)) {
            throw new RuntimeException("Unable to create telemetry directory: {$logDir}");
        }
        if (!is_file($this->logFile)) {
            touch($this->logFile);
        }

        if ($this->metricsFile !== null) {
            $metricsDir = dirname($this->metricsFile);
            if (!is_dir($metricsDir) && !mkdir($metricsDir, 0775, true) && !is_dir($metricsDir)) {
                throw new RuntimeException("Unable to create telemetry directory: {$metricsDir}");
            }
            if (is_file($this->metricsFile)) {
                $lines = file($this->metricsFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
                if (is_array($lines)) {
                    foreach ($lines as $line) {
                        $parts = preg_split('/\s+/', $line);
                        if (!$parts || count($parts) < 2) {
                            continue;
                        }
                        $name = (string) $parts[0];
                        $value = (float) $parts[1];
                        $this->metrics[$name] = $value;
                    }
                }
            }
        }
    }

    private function persistMetrics(): void
    {
        if ($this->metricsFile === null) {
            return;
        }

        $lines = [];
        foreach ($this->metrics as $name => $value) {
            $lines[] = $name . ' ' . $value;
        }

        file_put_contents($this->metricsFile, implode(PHP_EOL, $lines) . PHP_EOL);
    }
}
