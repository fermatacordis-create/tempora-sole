<?php
/**
 * Plugin Name:       Tempora
 * Plugin URI:        https://opnv.systems/tempora
 * Description:       Cuando el tiempo activa la experiencia. Motor temporal; el plugin es solo el primer consumidor.
 * Version:           0.2.0
 * Requires PHP:      8.2
 * Author:            Notorius Vision · OPNV Systems
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       tempora
 * Domain Path:       /languages
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

define('TEMPORA_VERSION', '0.2.0');
define('TEMPORA_PLUGIN_FILE', __FILE__);

// En el ZIP este archivo está en la raíz; en el repositorio, en adapters/wordpress/.
define('TEMPORA_ROOT', is_dir(__DIR__ . '/packs') ? __DIR__ : dirname(__DIR__, 2));

spl_autoload_register(static function (string $class): void {
    foreach ([
        'Tempora\\Adapters\\WordPress\\' => '/adapters/wordpress/src/',
        'Tempora\\' => '/src/',
    ] as $prefix => $dir) {
        if (str_starts_with($class, $prefix)) {
            $file = TEMPORA_ROOT . $dir . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
            if (is_file($file)) {
                require_once $file;
            }

            return;
        }
    }
});

register_activation_hook(__FILE__, static function (): void {
    // Nada queda activo al instalar. No se crean enlaces evento -> acción.
    if (get_option('tempora_settings') === false) {
        add_option('tempora_settings', [
            'timezone' => '',
            'hemisphere' => '',
            'country' => '',
            'packs' => [],
            'agenda' => [],
            'events_json' => '',
            'bindings_json' => '',
        ]);
    }
});

add_action('init', static function (): void {
    load_plugin_textdomain('tempora', false, dirname(plugin_basename(__FILE__)) . '/languages');
});

function tempora_get_settings(): array
{
    $settings = get_option('tempora_settings', []);

    return is_array($settings) ? $settings : [];
}

function tempora_valid_timezone(string $timezone): bool
{
    try {
        return $timezone !== '' && (new \DateTimeZone($timezone))->getName() !== '';
    } catch (\Throwable) {
        return false;
    }
}

/** Zona de Tempora; si no hay, la del sitio (también «+02:00»). */
function tempora_resolve_timezone(array $settings): string
{
    foreach ([(string) ($settings['timezone'] ?? ''), wp_timezone_string()] as $timezone) {
        if (tempora_valid_timezone($timezone)) {
            return $timezone;
        }
    }

    return 'UTC';
}

function tempora_packs(): \Tempora\Adapters\WordPress\PackLoader
{
    return new \Tempora\Adapters\WordPress\PackLoader(TEMPORA_ROOT . '/packs');
}

require_once TEMPORA_ROOT . '/adapters/wordpress/includes/' . (is_admin() ? 'admin' : 'front') . '.php';
