<?php
/**
 * Plugin Name:       Tempora
 * Plugin URI:        https://opnv.systems/tempora
 * Description:       When time activates the experience. Notices, campaigns, effects, discounts, pre-orders, pages and opening hours that appear and go away by themselves on their dates.
 * Version:           0.13.0
 * Requires at least: 6.5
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

define('TEMPORA_VERSION', '0.13.0');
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
            'campaigns' => [],
            'events_json' => '',
            'bindings_json' => '',
        ]);
    }
    tempora_schedule_change();
    tempora_schedule_releases();
});

register_deactivation_hook(__FILE__, static function (): void {
    wp_clear_scheduled_hook('tempora_change');
    wp_unschedule_hook('tempora_release');
});

add_action('init', static function (): void {
    // phpcs:ignore PluginCheck.CodeAnalysis.DiscouragedFunctions.load_plugin_textdomainFound -- The translations in the plugin itself need it before WordPress 6.8.
    load_plugin_textdomain('tempora', false, dirname(plugin_basename(__FILE__)) . '/languages');
});

/** Español de cualquier país: si no hay traducción propia, la de España. */
add_filter('load_textdomain_mofile', static function (mixed $file, mixed $domain): mixed {
    $own = TEMPORA_ROOT . '/languages/tempora-es_ES.mo';

    return $domain === 'tempora' && is_string($file) && !is_readable($file) && preg_match('/tempora-es_[A-Z]{2}\.mo$/D', $file) === 1 && is_readable($own) ? $own : $file;
}, 10, 2);

/** Cómo se escribe una fecha en cada idioma. Lo que no es uno de estos nombres ya es un formato. */
function tempora_format(string $name): string
{
    return match ($name) {
        /* translators: date format with day and month, see https://www.php.net/date */
        'day' => _x('F j', 'date format', 'tempora'),
        /* translators: date format with day, month and year, see https://www.php.net/date */
        'date' => _x('F j, Y', 'date format', 'tempora'),
        /* translators: date format with weekday, day and month, see https://www.php.net/date */
        'today' => _x('l, F j', 'date format', 'tempora'),
        /* translators: short date format with day and month, see https://www.php.net/date */
        'short' => _x('M j', 'date format', 'tempora'),
        /* translators: short date format with day, month and year, see https://www.php.net/date */
        'full' => _x('M j, Y', 'date format', 'tempora'),
        default => $name,
    };
}

/** «10%» o «10 %», según el idioma. */
function tempora_percent(string $amount): string
{
    /* translators: %s: number. Keep the double percent sign: it prints one. */
    return sprintf(_x('%s%%', 'percentage', 'tempora'), $amount);
}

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

function tempora_runtime(): \Tempora\Adapters\WordPress\SiteRuntime
{
    return new \Tempora\Adapters\WordPress\SiteRuntime(
        tempora_packs(),
        new \Tempora\Resolver\Resolver(
            new \Tempora\Rules\RuleEngine(),
            \Tempora\Authority\AuthorityProviders::fromDirectory(TEMPORA_ROOT . '/data/authority')
        )
    );
}

function tempora_asset(string $file): string
{
    return plugins_url('adapters/wordpress/assets/' . $file, TEMPORA_ROOT . '/tempora.php');
}

/** Negro o blanco, lo que mejor se lea sobre el color elegido (contraste WCAG). */
function tempora_text_color(string $background): string
{
    $luminance = 0.0;
    foreach ([1 => 0.2126, 3 => 0.7152, 5 => 0.0722] as $at => $weight) {
        $c = hexdec(substr($background, $at, 2)) / 255;
        $luminance += $weight * ($c <= 0.04045 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4);
    }

    return $luminance > 0.179 ? '#000000' : '#ffffff';
}

/** Al guardar, las cachés de página conocidas se vacían. Cada llamada es inocua si el plugin no está. */
function tempora_purge_page_cache(): void
{
    do_action('litespeed_purge_all'); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- Name set by the caching plugins.
    foreach (['rocket_clean_domain', 'w3tc_flush_all', 'wp_cache_clear_cache', 'sg_cachepress_purge_cache'] as $purge) {
        if (function_exists($purge)) {
            $purge();
        }
    }

    // Para cualquier otra caché.
    do_action('tempora_settings_saved');
}

/**
 * Las páginas guardadas en caché llevan escritos los precios, los menús y la portada: se vacían cuando
 * empieza o acaba un descuento, una etiqueta, una preventa o una página. Lo que se cobra y si una página está abierta no dependen de esto.
 */
function tempora_schedule_change(): void
{
    wp_clear_scheduled_hook('tempora_change');
    $settings = tempora_get_settings();
    $timezone = tempora_resolve_timezone($settings);
    $now = new \DateTimeImmutable('now', new \DateTimeZone($timezone));
    $runtime = tempora_runtime();
    $registry = $runtime->registry($settings);
    $changes = [];
    foreach (\Tempora\Adapters\WordPress\Agenda::rows($settings) as $row) {
        $matters = \Tempora\Adapters\WordPress\Agenda::isPage($row) || (in_array($row['what'], ['discount', 'label', 'presale'], true) && tempora_has_shop());
        $rule = $row['on'] && $matters ? \Tempora\Adapters\WordPress\Agenda::rule($row, $registry) : null;
        $next = $rule === null ? null : $runtime->next($rule, $timezone, $now);
        if ($next !== null) {
            $changes[] = $next->start > $now ? $next->start->getTimestamp() : $next->end->getTimestamp() + 1;
        }
    }
    if ($changes !== []) {
        wp_schedule_single_event(min($changes), 'tempora_change');
    }
}
add_action('tempora_settings_saved', 'tempora_schedule_change');
add_action('tempora_change', 'tempora_purge_page_cache');

require_once TEMPORA_ROOT . '/adapters/wordpress/includes/commerce.php';
require_once TEMPORA_ROOT . '/adapters/wordpress/includes/campaigns.php';
require_once TEMPORA_ROOT . '/adapters/wordpress/includes/uses.php';
require_once TEMPORA_ROOT . '/adapters/wordpress/includes/presale.php';
require_once TEMPORA_ROOT . '/adapters/wordpress/includes/release.php';
require_once TEMPORA_ROOT . '/adapters/wordpress/includes/labels.php';
require_once TEMPORA_ROOT . '/adapters/wordpress/includes/pages.php';
require_once TEMPORA_ROOT . '/adapters/wordpress/includes/hours.php';
require_once TEMPORA_ROOT . '/adapters/wordpress/includes/' . (is_admin() ? 'admin' : 'front') . '.php';
