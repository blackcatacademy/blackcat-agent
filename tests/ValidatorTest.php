<?php

declare(strict_types=1);

require __DIR__ . '/../src/autoload.php';

use BlackCat\Agent\Catalog\ModuleCatalog;
use BlackCat\Agent\Config\AgentConfig;
use BlackCat\Agent\Security\ShoppingListValidator;
use BlackCat\Agent\ShoppingList\ShoppingListLoader;

$config = AgentConfig::fromFile(__DIR__ . '/../config/example.agent.php');
$catalog = ModuleCatalog::fromFile($config->catalogFile());
$loader = new ShoppingListLoader();
$validator = new ShoppingListValidator($catalog, $config->securityPolicy(), $loader);

$shoppingList = $loader->fromFile(__DIR__ . '/fixtures/shopping-list.valid.json');
$report = $validator->report($shoppingList);

assert($report->isSuccessful(), 'Shopping list should satisfy security policy');
assert($report->modules() !== []);

echo "Validator ok\n";

