<?php
/**
 * Plugin Name:       Tempora
 * Plugin URI:        https://opnv.systems/tempora
 * Description:       Cuando el tiempo activa la experiencia. Motor temporal; el plugin es solo el primer consumidor.
 * Version:           0.1.0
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

define('TEMPORA_VERSION', '0.1.0');
define('TEMPORA_PLUGIN_FILE', __FILE__);

$tempora_autoload = dirname(__DIR__, 2) . '/vendor/autoload.php';
if (is_readable($tempora_autoload)) {
    require_once $tempora_autoload;
}

register_activation_hook(__FILE__, static function (): void {
    // Nada queda activo al instalar. No se crean enlaces evento -> acción.
    if (get_option('tempora_settings') === false) {
        add_option('tempora_settings', [
            'timezone' => '',
            'hemisphere' => '',
            'packs' => [],
            'events_json' => '',
            'bindings_json' => '',
        ]);
    }
});

add_action('init', static function (): void {
    load_plugin_textdomain('tempora', false, dirname(plugin_basename(__FILE__)) . '/languages');
});

add_action('admin_menu', static function (): void {
    add_menu_page(
        'Tempora',
        'Tempora',
        'manage_options',
        'tempora',
        'tempora_render_admin_page',
        'dashicons-clock',
        58
    );
});

function tempora_get_settings(): array
{
    $settings = get_option('tempora_settings', []);

    return is_array($settings) ? $settings : [];
}

function tempora_resolve_timezone(array $settings): string
{
    $configured = (string) ($settings['timezone'] ?? '');

    if ($configured !== '' && in_array($configured, \DateTimeZone::listIdentifiers(), true)) {
        return $configured;
    }

    if (function_exists('wp_timezone_string')) {
        $wpTz = wp_timezone_string();
        if ($wpTz !== '' && in_array($wpTz, \DateTimeZone::listIdentifiers(), true)) {
            return $wpTz;
        }
    }

    return 'UTC';
}

function tempora_render_admin_page(): void
{
    if (!current_user_can('manage_options')) {
        return;
    }

    $settings = tempora_get_settings();
    $timezone = (string) ($settings['timezone'] ?? '');
    $hemisphere = (string) ($settings['hemisphere'] ?? '');
    $packs = is_array($settings['packs'] ?? null) ? $settings['packs'] : [];

    echo '<div class="wrap">';
    echo '<h1>Tempora</h1>';
    echo '<p>' . esc_html__('Cuando el tiempo activa la experiencia.', 'tempora') . '</p>';

    echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
    wp_nonce_field('tempora_save_settings', 'tempora_nonce');
    echo '<input type="hidden" name="action" value="tempora_save_settings" />';

    echo '<h2>' . esc_html__('Sitio', 'tempora') . '</h2>';
    echo '<p><label>' . esc_html__('Zona horaria', 'tempora') . ' ';
    echo '<input type="text" name="tempora_timezone" value="' . esc_attr($timezone) . '" placeholder="Europe/Madrid" /></label></p>';

    echo '<p><label>' . esc_html__('Hemisferio', 'tempora') . ' ';
    echo '<select name="tempora_hemisphere">';
    echo '<option value=""' . selected($hemisphere, '', false) . '>' . esc_html__('Sin definir', 'tempora') . '</option>';
    echo '<option value="north"' . selected($hemisphere, 'north', false) . '>' . esc_html__('Norte', 'tempora') . '</option>';
    echo '<option value="south"' . selected($hemisphere, 'south', false) . '>' . esc_html__('Sur', 'tempora') . '</option>';
    echo '</select></label></p>';

    echo '<h2>' . esc_html__('Paquetes', 'tempora') . '</h2>';
    foreach (['civic-es', 'civic-mx', 'seasonal-hemisphere'] as $pack) {
        $checked = in_array($pack, $packs, true);
        echo '<p><label><input type="checkbox" name="tempora_packs[]" value="' . esc_attr($pack) . '"' . checked($checked, true, false) . ' /> ';
        echo esc_html($pack) . '</label></p>';
    }

    echo '<h2>' . esc_html__('Eventos propios', 'tempora') . '</h2>';
    echo '<p><textarea name="tempora_events" rows="4" cols="60">' . esc_textarea((string) ($settings['events_json'] ?? '')) . '</textarea></p>';
    echo '<p>' . esc_html__('JSON con reglas propias. Sin enlaces no se activa ninguna acción.', 'tempora') . '</p>';

    echo '<h2>' . esc_html__('Enlaces evento -> acción', 'tempora') . '</h2>';
    echo '<p><textarea name="tempora_bindings" rows="4" cols="60">' . esc_textarea((string) ($settings['bindings_json'] ?? '')) . '</textarea></p>';
    echo '<p>' . esc_html__('El administrador ata el evento a la acción. El plugin no nace con ningún enlace.', 'tempora') . '</p>';

    submit_button(__('Guardar', 'tempora'));
    echo '</form></div>';
}

add_action('admin_post_tempora_save_settings', static function (): void {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Sin permiso.', 'tempora'));
    }

    check_admin_referer('tempora_save_settings', 'tempora_nonce');

    $settings = tempora_get_settings();
    $settings['timezone'] = isset($_POST['tempora_timezone'])
        ? sanitize_text_field(wp_unslash((string) $_POST['tempora_timezone']))
        : '';
    $settings['hemisphere'] = isset($_POST['tempora_hemisphere'])
        ? sanitize_text_field(wp_unslash((string) $_POST['tempora_hemisphere']))
        : '';

    $packs = isset($_POST['tempora_packs']) ? (array) wp_unslash($_POST['tempora_packs']) : [];
    $settings['packs'] = array_values(array_map(
        'sanitize_text_field',
        array_map('strval', $packs)
    ));

    $settings['events_json'] = isset($_POST['tempora_events'])
        ? sanitize_textarea_field(wp_unslash((string) $_POST['tempora_events']))
        : '';
    $settings['bindings_json'] = isset($_POST['tempora_bindings'])
        ? sanitize_textarea_field(wp_unslash((string) $_POST['tempora_bindings']))
        : '';

    update_option('tempora_settings', $settings);

    wp_safe_redirect(admin_url('admin.php?page=tempora'));
    exit;
});

function tempora_is_excluded_request(): bool
{
    if (is_admin()) {
        return true;
    }

    $pagenow = $GLOBALS['pagenow'] ?? '';
    if (in_array($pagenow, ['wp-login.php', 'wp-signup.php', 'wp-activate.php'], true)) {
        return true;
    }

    if (function_exists('wp_doing_ajax') && wp_doing_ajax()) {
        return true;
    }
    if (function_exists('wp_doing_cron') && wp_doing_cron()) {
        return true;
    }
    if (defined('REST_REQUEST') && REST_REQUEST) {
        return true;
    }

    if (function_exists('is_cart') && is_cart()) {
        return true;
    }
    if (function_exists('is_checkout') && is_checkout()) {
        return true;
    }
    if (function_exists('is_account_page') && is_account_page()) {
        return true;
    }

    return false;
}

/** @return array<string, \Tempora\Rules\Rule> */
function tempora_build_event_registry(array $settings): array
{
    if (!class_exists(\Tempora\Adapters\WordPress\PackLoader::class)) {
        return [];
    }

    $rules = [];

    $packsDir = dirname(TEMPORA_PLUGIN_FILE, 3) . '/packs';
    $packLoader = new \Tempora\Adapters\WordPress\PackLoader($packsDir);

    $enabled = is_array($settings['packs'] ?? null) ? $settings['packs'] : [];
    foreach ($enabled as $packId) {
        foreach ($packLoader->load((string) $packId) as $eventId => $rule) {
            $rules[$eventId] = $rule;
        }
    }

    $raw = (string) ($settings['events_json'] ?? '');
    if ($raw !== '') {
        $custom = json_decode($raw, true);
        if (is_array($custom)) {
            foreach ($custom as $eventId => $ruleData) {
                if (!is_array($ruleData)) {
                    continue;
                }
                $rule = \Tempora\Rules\RuleFactory::fromArray($ruleData);
                if ($rule !== null) {
                    $rules[(string) $eventId] = $rule;
                }
            }
        }
    }

    return $rules;
}

function tempora_should_load_snow(): bool
{
    if (tempora_is_excluded_request()) {
        return false;
    }

    if (!class_exists(\Tempora\Actions\ActionMessage::class)
        || !class_exists(\Tempora\Adapters\WordPress\SnowConsumer::class)
        || !class_exists(\Tempora\Resolver\Resolver::class)) {
        return false;
    }

    $settings = tempora_get_settings();
    $rawBindings = (string) ($settings['bindings_json'] ?? '');
    if ($rawBindings === '') {
        return false;
    }

    $bindings = json_decode($rawBindings, true);
    if (!is_array($bindings) || $bindings === []) {
        return false;
    }

    $registry = tempora_build_event_registry($settings);
    if ($registry === []) {
        return false;
    }

    $timezone = tempora_resolve_timezone($settings);

    try {
        $now = new \DateTimeImmutable('now', new \DateTimeZone($timezone));
    } catch (\Throwable) {
        return false;
    }

    $year = (int) $now->format('Y');
    $consumer = new \Tempora\Adapters\WordPress\SnowConsumer();
    $resolver = new \Tempora\Resolver\Resolver();

    foreach ($bindings as $binding) {
        if (!is_array($binding)) {
            continue;
        }

        $eventId = (string) ($binding['event_id'] ?? '');
        if ($eventId === '') {
            continue;
        }

        $message = new \Tempora\Actions\ActionMessage(
            $eventId,
            (string) ($binding['action'] ?? ''),
            (string) ($binding['mode'] ?? ''),
            (int) ($binding['duration_ms'] ?? -1),
            []
        );

        if (!$consumer->accepts($message)) {
            continue;
        }

        $rule = $registry[$eventId] ?? null;
        if ($rule === null) {
            continue;
        }

        foreach ($resolver->resolve($rule, $year, $timezone) as $occurrence) {
            if ($now >= $occurrence->start && $now <= $occurrence->end) {
                return true;
            }
        }
    }

    return false;
}

add_action('wp_footer', static function (): void {
    if (!tempora_should_load_snow()) {
        return;
    }
    ?>
    <script>
    (function () {
        if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            return;
        }

        var canvas = document.createElement('canvas');
        canvas.id = 'tempora-snow';
        canvas.setAttribute('aria-hidden', 'true');
        canvas.style.cssText = 'position:fixed;inset:0;width:100%;height:100%;pointer-events:none;z-index:9999';
        document.body.appendChild(canvas);

        var ctx = canvas.getContext('2d');
        var flakes = [];

        function resize() {
            canvas.width = window.innerWidth;
            canvas.height = window.innerHeight;
        }

        window.addEventListener('resize', resize);
        resize();

        for (var i = 0; i < 120; i++) {
            flakes.push({
                x: Math.random() * canvas.width,
                y: Math.random() * canvas.height,
                r: Math.random() * 2 + 1,
                s: Math.random() * 1 + 0.5
            });
        }

        function frame() {
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            ctx.fillStyle = 'rgba(255,255,255,0.9)';

            for (var i = 0; i < flakes.length; i++) {
                var f = flakes[i];
                ctx.beginPath();
                ctx.arc(f.x, f.y, f.r, 0, Math.PI * 2);
                ctx.fill();
                f.y += f.s;
                if (f.y > canvas.height) {
                    f.y = -f.r;
                    f.x = Math.random() * canvas.width;
                }
            }

            requestAnimationFrame(frame);
        }

        frame();
    })();
    </script>
    <?php
}, 99);
