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

/** País informado o, si falta, el del idioma del sitio. Solo sugiere: no marca casillas. */
function tempora_suggested_pack(array $settings): string
{
    $country = (string) ($settings['country'] ?? '');
    if ($country === '') {
        $country = substr(get_locale(), 3, 2);
    }

    return ['ES' => 'civic-es', 'MX' => 'civic-mx'][$country] ?? '';
}

/** @param array{code:string,item:string} $error */
function tempora_error_text(array $error): string
{
    return match ($error['code']) {
        'timezone_invalid' => __('La zona horaria no existe. Ejemplo: Europe/Madrid. No se ha cambiado.', 'tempora'),
        'json_invalid' => __('El texto no es JSON válido: revisa comas, comillas y llaves. No se ha guardado.', 'tempora'),
        /* translators: %s: event name */
        'event_invalid' => sprintf(__('El evento «%s» no tiene una fecha posible. No se han guardado los eventos propios.', 'tempora'), $error['item']),
        /* translators: %s: link position */
        'binding_invalid' => sprintf(__('El enlace «%s» está incompleto: necesita event_id, action, mode y duration_ms. No se han guardado los enlaces.', 'tempora'), $error['item']),
        default => __('Hay un dato que no se ha podido guardar.', 'tempora'),
    };
}

function tempora_render_admin_page(): void
{
    if (!current_user_can('manage_options')) {
        return;
    }

    $settings = tempora_get_settings();
    $hemisphere = (string) ($settings['hemisphere'] ?? '');
    $country = (string) ($settings['country'] ?? '');
    $enabled = is_array($settings['packs'] ?? null) ? $settings['packs'] : [];
    $packs = tempora_packs();
    $runtime = new \Tempora\Adapters\WordPress\SiteRuntime($packs);
    $registry = $runtime->registry($settings);

    // Lo rechazado se vuelve a enseñar para corregirlo, no se pierde.
    $draftKey = 'tempora_draft_' . get_current_user_id();
    $draft = get_transient($draftKey);
    $draft = is_array($draft) ? $draft : [];
    delete_transient($draftKey);
    $field = static fn (string $key): string => (string) ($draft['values'][$key] ?? $settings[$key] ?? '');

    echo '<div class="wrap">';
    echo '<h1>Tempora</h1>';
    echo '<p>' . esc_html__('Cuando el tiempo activa la experiencia.', 'tempora') . '</p>';

    foreach ($draft['errors'] ?? [] as $error) {
        echo '<div class="notice notice-error"><p>' . esc_html(tempora_error_text($error)) . '</p></div>';
    }
    if (isset($_GET['saved']) && ($draft['errors'] ?? []) === []) {
        echo '<div class="notice notice-success"><p>' . esc_html__('Guardado.', 'tempora') . '</p></div>';
    }
    $unknown = \Tempora\Adapters\WordPress\SettingsValidator::unknownEvents(
        (string) ($settings['bindings_json'] ?? ''),
        array_map('strval', array_keys($registry))
    );
    foreach ($unknown as $eventId) {
        /* translators: %s: event name */
        $text = sprintf(__('El enlace con «%s» no hará nada: ese evento no existe o su paquete no está marcado.', 'tempora'), $eventId);
        echo '<div class="notice notice-warning"><p>' . esc_html($text) . '</p></div>';
    }

    echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
    wp_nonce_field('tempora_save_settings', 'tempora_nonce');
    echo '<input type="hidden" name="action" value="tempora_save_settings" />';

    echo '<h2>' . esc_html__('Sitio', 'tempora') . '</h2>';
    echo '<p><label>' . esc_html__('Zona horaria', 'tempora') . ' ';
    echo '<input type="text" name="tempora_timezone" value="' . esc_attr($field('timezone')) . '" placeholder="' . esc_attr(wp_timezone_string()) . '" /></label> ';
    echo esc_html__('Vacía: la de WordPress.', 'tempora') . '</p>';

    $selects = [
        'hemisphere' => [__('Hemisferio', 'tempora'), $hemisphere, ['' => __('Sin definir', 'tempora'), 'north' => __('Norte', 'tempora'), 'south' => __('Sur', 'tempora')]],
        'country' => [__('País', 'tempora'), $country, ['' => __('Sin definir', 'tempora'), 'ES' => __('España', 'tempora'), 'MX' => __('México', 'tempora')]],
    ];
    foreach ($selects as $name => [$label, $current, $options]) {
        echo '<p><label>' . esc_html($label) . ' <select name="tempora_' . esc_attr($name) . '">';
        foreach ($options as $value => $text) {
            echo '<option value="' . esc_attr($value) . '"' . selected($current, $value, false) . '>' . esc_html($text) . '</option>';
        }
        echo '</select></label></p>';
    }

    echo '<h2>' . esc_html__('Paquetes', 'tempora') . '</h2>';
    $suggested = tempora_suggested_pack($settings);
    $titles = [];
    foreach ($packs->available() as $pack) {
        $checked = in_array($pack, $enabled, true);
        if ($checked) {
            $titles += $packs->eventTitles($pack, $hemisphere);
        }
        echo '<p><label><input type="checkbox" name="tempora_packs[]" value="' . esc_attr($pack) . '"' . checked($checked, true, false) . ' /> ';
        echo esc_html($packs->title($pack, get_locale())) . '</label>';
        if ($pack === $suggested && !$checked) {
            echo ' <em>' . esc_html__('Sugerido para tu país o idioma.', 'tempora') . '</em>';
        }
        echo '</p>';
    }

    if ($registry !== []) {
        $timezone = tempora_resolve_timezone($settings);
        $now = new \DateTimeImmutable('now', new \DateTimeZone($timezone));
        echo '<h2>' . esc_html__('Eventos disponibles', 'tempora') . '</h2>';
        echo '<table class="widefat striped" style="max-width:800px"><thead><tr>';
        foreach ([__('Evento', 'tempora'), __('Próxima fecha', 'tempora'), __('event_id para el enlace', 'tempora')] as $head) {
            echo '<th scope="col">' . esc_html($head) . '</th>';
        }
        echo '</tr></thead><tbody>';
        foreach ($registry as $eventId => $rule) {
            $next = $runtime->next($rule, $timezone, $now);
            $date = $next === null ? '—' : wp_date((string) get_option('date_format'), $next->start->getTimestamp(), new \DateTimeZone($timezone));
            echo '<tr><td>' . esc_html($titles[$eventId] ?? $eventId) . '</td><td>' . esc_html((string) $date) . '</td><td><code>' . esc_html((string) $eventId) . '</code></td></tr>';
        }
        echo '</tbody></table>';
    }

    echo '<h2><label for="tempora_events">' . esc_html__('Eventos propios', 'tempora') . '</label></h2>';
    echo '<p><textarea id="tempora_events" name="tempora_events" rows="4" cols="80">' . esc_textarea($field('events_json')) . '</textarea></p>';
    echo '<p>' . esc_html__('En JSON. Ejemplo:', 'tempora') . ' <code>{"aniversario": {"type": "fixed", "month": 6, "day": 24}}</code></p>';

    echo '<h2><label for="tempora_bindings">' . esc_html__('Enlaces evento -> acción', 'tempora') . '</label></h2>';
    echo '<p><textarea id="tempora_bindings" name="tempora_bindings" rows="4" cols="80">' . esc_textarea($field('bindings_json')) . '</textarea></p>';
    echo '<p>' . esc_html__('Sin enlaces no ocurre nada. Ejemplo:', 'tempora') . ' <code>[{"event_id": "aniversario", "action": "effect.snow", "mode": "persistent", "duration_ms": 0}]</code></p>';

    submit_button(__('Guardar', 'tempora'));
    echo '</form></div>';
}

add_action('admin_post_tempora_save_settings', static function (): void {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Sin permiso.', 'tempora'));
    }

    check_admin_referer('tempora_save_settings', 'tempora_nonce');

    $post = static fn (string $key): string => is_string($_POST[$key] ?? null)
        ? sanitize_textarea_field(wp_unslash($_POST[$key]))
        : '';

    $settings = tempora_get_settings();
    $settings['hemisphere'] = in_array($post('tempora_hemisphere'), ['north', 'south'], true) ? $post('tempora_hemisphere') : '';
    $settings['country'] = in_array($post('tempora_country'), ['ES', 'MX'], true) ? $post('tempora_country') : '';
    $settings['packs'] = array_values(array_intersect(
        tempora_packs()->available(),
        array_filter((array) wp_unslash($_POST['tempora_packs'] ?? []), 'is_string')
    ));

    $timezone = trim($post('tempora_timezone'));
    $timezoneOk = $timezone === '' || tempora_valid_timezone($timezone);
    $checks = [
        'timezone' => [$timezone, $timezoneOk ? [] : [['code' => 'timezone_invalid', 'item' => '']]],
        'events_json' => [$post('tempora_events'), \Tempora\Adapters\WordPress\SettingsValidator::events($post('tempora_events'))],
        'bindings_json' => [$post('tempora_bindings'), \Tempora\Adapters\WordPress\SettingsValidator::bindings($post('tempora_bindings'))],
    ];

    // Lo que falla conserva el valor anterior; lo demás se guarda.
    $draft = ['errors' => [], 'values' => []];
    foreach ($checks as $key => [$value, $errors]) {
        if ($errors === []) {
            $settings[$key] = $value;
        } else {
            array_push($draft['errors'], ...$errors);
            $draft['values'][$key] = $value;
        }
    }

    update_option('tempora_settings', $settings);
    if ($draft['errors'] !== []) {
        set_transient('tempora_draft_' . get_current_user_id(), $draft, 5 * MINUTE_IN_SECONDS);
    }

    wp_safe_redirect(admin_url('admin.php?page=tempora&saved=1'));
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

/** El núcleo decide y emite; la nieve solo escucha el Action Bus. */
function tempora_should_load_snow(): bool
{
    if (tempora_is_excluded_request()) {
        return false;
    }

    try {
        $settings = tempora_get_settings();
        $timezone = tempora_resolve_timezone($settings);
        $snow = new \Tempora\Adapters\WordPress\SnowConsumer();
        $bus = new \Tempora\Actions\ActionBus();
        $bus->subscribe($snow);

        (new \Tempora\Adapters\WordPress\SiteRuntime(tempora_packs()))->run(
            $settings,
            $timezone,
            new \DateTimeImmutable('now', new \DateTimeZone($timezone)),
            $bus
        );

        return $snow->isRequested();
    } catch (\Throwable) {
        // Un adorno nunca tumba la web.
        return false;
    }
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
