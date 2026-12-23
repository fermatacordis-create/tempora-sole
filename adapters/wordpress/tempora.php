<?php
/**
 * Plugin Name:       Tempora SOLΞ
 * Plugin URI:        https://opnv.systems/tempora
 * Description:       When time activates the experience. Notices, campaigns, effects, discounts, pre-orders, pages and opening hours that appear and go away by themselves on their dates.
 * Version:           0.21.1
 * Requires at least: 6.5
 * Requires PHP:      8.2
 * Author:            OPNV Systems
 * Author URI:        https://opnv.systems
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       tempora-sole
 * Domain Path:       /languages
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

define('TEMPORA_VERSION', '0.21.1');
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
    // Al volver a activarlo, la web no aparece cerrada sin que nadie lo haya pedido.
    $settings = get_option('tempora_settings');
    if (is_array($settings) && !empty($settings['site']['on'])) {
        $settings['site']['on'] = false;
        update_option('tempora_settings', $settings);
    }
});

// wporg:strip-start (la copia de WordPress.org no lleva traducciones: las da translate.wordpress.org)
add_action('init', static function (): void {
    // phpcs:ignore PluginCheck.CodeAnalysis.DiscouragedFunctions.load_plugin_textdomainFound -- The translations in the plugin itself need it before WordPress 6.8.
    load_plugin_textdomain('tempora-sole', false, dirname(plugin_basename(__FILE__)) . '/languages');
});

/** Español de cualquier país: si no hay traducción propia, la de España. */
add_filter('load_textdomain_mofile', static function (mixed $file, mixed $domain): mixed {
    $own = TEMPORA_ROOT . '/languages/tempora-sole-es_ES.mo';

    return $domain === 'tempora-sole' && is_string($file) && !is_readable($file) && preg_match('/tempora-sole-es_[A-Z]{2}\.mo$/D', $file) === 1 && is_readable($own) ? $own : $file;
}, 10, 2);
// wporg:strip-end

/** Una dirección enviada en un formulario: solo http(s) o relativa («/…»). sanitize_text_field borraría los «%20». */
function tempora_clean_url(mixed $value): string
{
    return is_string($value) ? esc_url_raw(trim($value), ['http', 'https']) : '';
}

function tempora_asset(string $file): string
{
    return plugins_url('adapters/wordpress/assets/' . $file, TEMPORA_ROOT . '/tempora.php');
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
    foreach (\Tempora\Site\Agenda::rows($settings) as $row) {
        $matters = \Tempora\Site\Agenda::isPage($row) || (in_array($row['what'], ['discount', 'label', 'presale'], true) && tempora_has_shop());
        $rule = $row['on'] && $matters ? \Tempora\Site\Agenda::rule($row, $registry) : null;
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

require_once TEMPORA_ROOT . '/adapters/wordpress/includes/common.php';
require_once TEMPORA_ROOT . '/adapters/wordpress/includes/commerce.php';
require_once TEMPORA_ROOT . '/adapters/wordpress/includes/campaigns.php';
require_once TEMPORA_ROOT . '/adapters/wordpress/includes/uses.php';
require_once TEMPORA_ROOT . '/adapters/wordpress/includes/presale.php';
require_once TEMPORA_ROOT . '/adapters/wordpress/includes/release.php';
require_once TEMPORA_ROOT . '/adapters/wordpress/includes/labels.php';
require_once TEMPORA_ROOT . '/adapters/wordpress/includes/patience.php';
require_once TEMPORA_ROOT . '/adapters/wordpress/includes/works-phrases.php';
require_once TEMPORA_ROOT . '/adapters/wordpress/includes/pages.php';
require_once TEMPORA_ROOT . '/adapters/wordpress/includes/lost.php';
require_once TEMPORA_ROOT . '/adapters/wordpress/includes/site.php';
require_once TEMPORA_ROOT . '/adapters/wordpress/includes/hours.php';
require_once TEMPORA_ROOT . '/adapters/wordpress/includes/' . (is_admin() ? 'admin' : 'front') . '.php';
