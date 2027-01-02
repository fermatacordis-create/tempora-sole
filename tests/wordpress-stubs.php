<?php

declare(strict_types=1);

// Lo mínimo de WordPress para leer las plantillas sin WordPress, con los textos en español.
defined('ABSPATH') || define('ABSPATH', __DIR__);
defined('TEMPORA_ROOT') || define('TEMPORA_ROOT', dirname(__DIR__));

if (!function_exists('__')) {
    function _x(string $text, string $context): string
    {
        static $spanish = null;
        if ($spanish === null) {
            $spanish = [];
            foreach (explode("\n\n", (string) file_get_contents(dirname(__DIR__) . '/adapters/wordpress/languages/tempora-sole-es_ES.po')) as $entry) {
                $found = [];
                $field = '';
                foreach (explode("\n", $entry) as $line) {
                    if (preg_match('/^(?:(msgctxt|msgid|msgstr) )?(".*")$/', $line, $m) === 1) {
                        $field = $m[1] ?: $field;
                        $found[$field] = ($found[$field] ?? '') . json_decode($m[2]);
                    }
                }
                $spanish[($found['msgctxt'] ?? '') . '|' . ($found['msgid'] ?? '')] = $found['msgstr'] ?? '';
            }
        }

        return ($spanish[$context . '|' . $text] ?? '') ?: $text;
    }

    function __(string $text): string
    {
        return _x($text, '');
    }

    function tempora_commerce_kinds(): array
    {
        return \Tempora\Site\ActionConsumer::COMMERCE;
    }

    function tempora_counts_purchases(): bool
    {
        return true;
    }

    function tempora_has_pages(): bool
    {
        return true;
    }

    function tempora_percent(string $amount): string
    {
        return sprintf(_x('%s%%', 'percentage'), $amount);
    }

    function get_locale(): string
    {
        return 'es_ES';
    }

    function tempora_packs(): \Tempora\Site\PackLoader
    {
        return new \Tempora\Site\PackLoader(dirname(__DIR__) . '/packs');
    }
}
