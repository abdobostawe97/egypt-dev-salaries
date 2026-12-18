<?php

declare(strict_types=1);

// Standalone autoloader, so the validator and the site builder run without
// `composer install`. Composer users get the same mapping from composer.json.
$vendor = __DIR__ . '/vendor/autoload.php';

if (is_file($vendor)) {
    require $vendor;

    return;
}

spl_autoload_register(static function (string $class): void {
    $prefix = 'EgyptDevSalaries\\';

    if (! str_starts_with($class, $prefix)) {
        return;
    }

    $path = __DIR__ . '/src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';

    if (is_file($path)) {
        require $path;
    }
});
