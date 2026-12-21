<?php

declare(strict_types=1);

namespace Tempora\Web;

/* Arranque del motor común. Cada sistema lo carga y llama a Kit::start(). */

if (!defined(__NAMESPACE__ . '\\ROOT')) {
    define(__NAMESPACE__ . '\\ROOT', __DIR__);
    define(__NAMESPACE__ . '\\TEMPORA_ROOT', __DIR__);
    define(__NAMESPACE__ . '\\TEMPORA_VERSION', trim((string) file_get_contents(__DIR__ . '/VERSION')));

    spl_autoload_register(static function (string $class): void {
        foreach (['Tempora\\Web\\' => '/web/', 'Tempora\\' => '/src/'] as $prefix => $dir) {
            if (str_starts_with($class, $prefix)) {
                $file = __DIR__ . $dir . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
                if (is_file($file)) {
                    require_once $file;
                }

                return;
            }
        }
    });
}
