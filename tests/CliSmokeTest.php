<?php

declare(strict_types=1);

use RuntimeException;

$config = realpath(__DIR__ . '/../config/example.agent.php');
$shoppingList = realpath(__DIR__ . '/fixtures/shopping-list.valid.json');
$agentBin = realpath(__DIR__ . '/../bin/agent');

if (!$config || !$shoppingList || !$agentBin) {
    throw new RuntimeException('Missing test fixtures.');
}

$validateCmd = sprintf('php %s --config=%s validate %s', escapeshellarg($agentBin), escapeshellarg($config), escapeshellarg($shoppingList));
$output = [];
$status = 0;
exec($validateCmd, $output, $status);

assert($status === 0, 'Validate command should exit 0');
$result = json_decode(implode(PHP_EOL, $output), true);
assert(is_array($result) && ($result['ok'] ?? false), 'Validate output should contain ok=true');

$installCmd = sprintf('php %s --config=%s install %s --dry-run', escapeshellarg($agentBin), escapeshellarg($config), escapeshellarg($shoppingList));
$installOutput = [];
$installStatus = 0;
exec($installCmd, $installOutput, $installStatus);

assert($installStatus === 0, 'Install dry-run should exit 0');
$installResult = json_decode(implode(PHP_EOL, $installOutput), true);
assert(is_array($installResult));
assert(($installResult['dry_run'] ?? false) === true);

echo "CLI smoke ok\n";
