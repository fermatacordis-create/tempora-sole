<?php

declare(strict_types=1);

// Lo mínimo de WordPress para leer las plantillas sin WordPress.
defined('ABSPATH') || define('ABSPATH', __DIR__);

if (!function_exists('__')) {
    function __(string $text): string
    {
        return $text;
    }

    function get_locale(): string
    {
        return 'es_ES';
    }

    function tempora_packs(): \Tempora\Adapters\WordPress\PackLoader
    {
        return new \Tempora\Adapters\WordPress\PackLoader(dirname(__DIR__) . '/packs');
    }
}
