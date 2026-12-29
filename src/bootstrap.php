<?php

declare(strict_types=1);

// Loads classes such as App\Cart from src/Cart.php.
// Composer does this when it is installed. The small loader below lets the
// project run on a fresh XAMPP without Composer.
$composer = __DIR__ . '/../vendor/autoload.php';

if (is_file($composer)) {
    require_once $composer;
} else {
    spl_autoload_register(function (string $class): void {
        $file = __DIR__ . '/' . str_replace(['App\\', '\\'], ['', '/'], $class) . '.php';
        if (is_file($file)) {
            require_once $file;
        }
    });
}

require_once __DIR__ . '/helpers.php';
