<?php
/**
 * Minimal PSR-4 autoloader so this runs with plain `php`, no Composer needed.
 */

spl_autoload_register(static function (string $class): void {
    $prefix = 'Nikitau\\ActivityLog\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $path = __DIR__ . '/src/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($path)) {
        require $path;
    }
});
