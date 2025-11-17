<?php

declare(strict_types=1);

return [
    'config_profile' => [
        'file' => dirname(__DIR__) . '/../blackcat-config/config/profiles.php',
        'environment' => 'development',
    ],
    'templates' => [
        'shopping_list_markdown' => __DIR__ . '/../templates/shopping-list.prompt.md',
        'shopping_list_schema' => __DIR__ . '/../src/ShoppingListTemplate.json',
        'questions' => __DIR__ . '/../templates/questions.json',
    ],
    'catalog_file' => __DIR__ . '/../templates/catalog.modules.json',
    'installer_bin' => __DIR__ . '/../blackcat-installer/bin/installer',
    'telemetry' => [
        'log_file' => __DIR__ . '/../var/telemetry.ndjson',
        'metrics_file' => __DIR__ . '/../var/metrics.prom',
    ],
    'security' => [
        'allowed_modules' => [
            'blackcat-core.api',
            'blackcat-auth.gateway',
            'blackcat-analytics.pipeline',
            'blackcat-frontend.catalog',
            'blackcat-install.workflow'
        ],
        'require_integrations' => [
            'blackcat-installer',
            'blackcat-database',
            'blackcat-auth'
        ],
        'min_controls' => [
            'encryption' => 'aes256',
            'identity' => 'oidc'
        ],
    ],
];
