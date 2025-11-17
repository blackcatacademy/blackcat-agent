<?php

declare(strict_types=1);

spl_autoload_register(static function (string $class): void {
    $prefix = 'BlackCat\\Agent\\';
    if (str_starts_with($class, $prefix)) {
        $relative = substr($class, strlen($prefix));
        $relativePath = __DIR__ . '/' . str_replace('\\', '/', $relative) . '.php';
        if (is_file($relativePath)) {
            require_once $relativePath;
        }
    }
});
