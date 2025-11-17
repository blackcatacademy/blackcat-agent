<?php

declare(strict_types=1);

require __DIR__ . '/../src/autoload.php';

use BlackCat\Agent\Config\AgentConfig;

$config = AgentConfig::fromFile(__DIR__ . '/../config/example.agent.php');

assert($config->templatePath('shopping_list_markdown') !== '');
assert($config->telemetryLogFile() !== '');
assert(is_array($config->export()));

echo "Config loader ok\n";

