<?php

declare(strict_types=1);

require __DIR__ . '/../src/autoload.php';

use BlackCat\Agent\Application\AgentApplication;
use BlackCat\Agent\Catalog\ModuleCatalog;
use BlackCat\Agent\Config\AgentConfig;
use BlackCat\Agent\Installer\ShoppingListInstaller;
use BlackCat\Agent\Security\ShoppingListValidator;
use BlackCat\Agent\ShoppingList\ShoppingListLoader;
use BlackCat\Agent\Telemetry\AgentTelemetry;
use RuntimeException;

$configPath = __DIR__ . '/../config/example.agent.php';
$config = AgentConfig::fromFile($configPath);
$telemetry = AgentTelemetry::fromConfig($config);
$catalog = ModuleCatalog::fromFile($config->catalogFile());
$loader = new ShoppingListLoader();
$validator = new ShoppingListValidator($catalog, $config->securityPolicy(), $loader);
$installer = new ShoppingListInstaller($config, $validator, $telemetry, $loader);
$app = new AgentApplication($config, $telemetry, $installer, $validator, $loader);

$validList = __DIR__ . '/fixtures/shopping-list.valid.json';
$modules = $app->install($validList, true);
assert(in_array('blackcat-core.api', $modules, true));
assert(in_array('blackcat-auth.gateway', $modules, true));

$report = $app->validate($validList);
assert($report->isSuccessful());
assert(count($report->modules()) === count($modules));

$questions = json_decode($app->questions(), true);
assert(is_array($questions) && count($questions) >= 1);

$schema = $app->renderTemplate('json');
assert(str_contains($schema, 'modules'));

$logFile = $config->telemetryLogFile();
assert(is_file($logFile));
$metricsFile = $config->telemetryMetricsFile();
if ($metricsFile !== null) {
    assert(is_file($metricsFile));
}

$tail = $app->telemetryTail(2);
assert(is_array($tail));

$configDump = $app->configDump();
assert(isset($configDump['security']));

$invalidModule = __DIR__ . '/fixtures/shopping-list.invalid-module.json';
try {
    $app->install($invalidModule, true);
    assert(false, 'Invalid module should throw');
} catch (RuntimeException $e) {
    assert(str_contains($e->getMessage(), 'not present'));
}

$invalidControls = __DIR__ . '/fixtures/shopping-list.invalid-controls.json';
try {
    $app->install($invalidControls, true);
    assert(false, 'Invalid controls should throw');
} catch (RuntimeException $e) {
    assert(str_contains($e->getMessage(), 'Control'));
}

$binary = escapeshellarg(__DIR__ . '/../bin/agent');
$configArg = escapeshellarg($configPath);

$cmdTemplate = sprintf('php %s --config=%s template json', $binary, $configArg);
exec($cmdTemplate, $output, $status);
assert($status === 0);
assert(str_contains(implode('', $output), 'modules'));

$cmdValidate = sprintf('php %s --config=%s validate %s', $binary, $configArg, escapeshellarg($validList));
exec($cmdValidate, $validateOutput, $validateStatus);
assert($validateStatus === 0);
assert(str_contains(implode('', $validateOutput), '"ok": true'));

echo "Agent Stage 1 test ok\n";
