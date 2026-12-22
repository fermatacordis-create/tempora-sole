<?php

declare(strict_types=1);

namespace Tempora\Web;

/*
 * Las funciones de WordPress que usan las pantallas de Tempora, hechas con lo que da cada sistema.
 * Viven en este espacio de nombres: no chocan con las de nadie y solo las ve Tempora.
 */

const DAY_IN_SECONDS = 86400;
const MINUTE_IN_SECONDS = 60;

/* Textos */

function __(string $text, string $domain = ''): string
{
    return Kit::catalogue()->text($text);
}

function _x(string $text, string $context, string $domain = ''): string
{
    return Kit::catalogue()->text($text, $context);
}

function _n(string $one, string $many, int $n, string $domain = ''): string
{
    return Kit::catalogue()->number($one, $many, $n);
}

function esc_html(string|int|float $text): string
{
    return htmlspecialchars((string) $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
}

function esc_attr(string|int|float $text): string
{
    return esc_html($text);
}

function esc_textarea(string|int|float $text): string
{
    return htmlspecialchars((string) $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function esc_html__(string $text, string $domain = ''): string
{
    return esc_html(__($text));
}

function esc_attr__(string $text, string $domain = ''): string
{
    return esc_attr(__($text));
}

/** Direcciones propias, http(s) y mailto. Cualquier otra cosa queda vacía. */
function esc_url(string $url, array $protocols = []): string
{
    $url = (string) preg_replace('/[\x00-\x20"<>\\\\^`{|}]+/', '', str_replace(' ', '%20', trim($url)));
    $strange = preg_match('#^[^/?\#]*:#', $url) === 1 && preg_match('#^(https?|mailto):#i', $url) !== 1;

    return $strange ? '' : htmlspecialchars($url, ENT_QUOTES, 'UTF-8', false);
}

function wp_kses(string $html, array $allowed): string
{
    return strip_tags($html, array_keys($allowed));
}

function wp_strip_all_tags(string $text): string
{
    return trim(strip_tags((string) preg_replace('@<(script|style)[^>]*?>.*?</\1>@si', '', $text)));
}

function sanitize_textarea_field(string $text): string
{
    return trim((string) preg_replace('/%[a-f0-9]{2}/i', '', wp_strip_all_tags(mb_scrub($text, 'UTF-8'))));
}

function sanitize_text_field(string $text): string
{
    return trim((string) preg_replace('/[\r\n\t ]+/', ' ', sanitize_textarea_field($text)));
}

function sanitize_key(string $key): string
{
    return (string) preg_replace('/[^a-z0-9_\-]/', '', strtolower($key));
}

function wp_html_excerpt(string $text, int $length): string
{
    return mb_substr(wp_strip_all_tags($text), 0, $length, 'UTF-8');
}

function absint(mixed $value): int
{
    return abs((int) $value);
}

/** Solo WordPress añade barras a lo enviado. */
function wp_unslash(mixed $value): mixed
{
    return $value;
}

function map_deep(mixed $value, callable $do): mixed
{
    return is_array($value) ? array_map(static fn (mixed $v): mixed => map_deep($v, $do), $value) : $do($value);
}

function wp_json_encode(mixed $value): string
{
    return (string) json_encode($value, JSON_HEX_TAG | JSON_INVALID_UTF8_SUBSTITUTE);
}

/* Formularios */

function checked(mixed $a, mixed $b = true, bool $echo = true): string
{
    return (string) $a === (string) $b ? ' checked' : '';
}

function selected(mixed $a, mixed $b = true, bool $echo = true): string
{
    return (string) $a === (string) $b ? ' selected' : '';
}

function disabled(mixed $a, mixed $b = true, bool $echo = true): string
{
    return (string) $a === (string) $b ? ' disabled' : '';
}

function wp_nonce_field(string $action = '', string $name = ''): void
{
    echo Kit::host()->tokenField();
}

function check_admin_referer(string $action = '', string $name = ''): void
{
    if (!Kit::host()->tokenIsValid()) {
        throw new Denied('token');
    }
}

/** En el panel, el Host ya ha comprobado el permiso; en la web, solo sirve para ver una campaña, con su enlace firmado. */
function current_user_can(string $permission): bool
{
    return Kit::isAdmin() || Kit::mayPreview();
}

function get_current_user_id(): string
{
    return Kit::host()->userId();
}

function wp_die(string $message = ''): never
{
    throw new Denied('permission');
}

function wp_safe_redirect(string $url): never
{
    throw new Redirect($url);
}

function wp_get_referer(): string
{
    return '';
}

/* Lo guardado */

function get_option(string $key, mixed $default = false): mixed
{
    if ($key === 'time_format') {
        /* translators: time of day, see https://www.php.net/date. Use "G:i" for the 24-hour clock. */
        return _x('g:i a', 'time format', 'tempora-sole');
    }

    return Kit::host()->get($key) ?? $default;
}

function update_option(string $key, mixed $value, bool $autoload = true): void
{
    Kit::host()->set($key, $value);
}

function get_transient(string $key): mixed
{
    $data = Kit::host()->get($key);

    return is_array($data) && ($data['until'] ?? 0) > time() ? $data['value'] : false;
}

function set_transient(string $key, mixed $value, int $seconds): void
{
    Kit::host()->set($key, ['until' => time() + $seconds, 'value' => $value]);
}

function delete_transient(string $key): void
{
    if (Kit::host()->get($key) !== null) {
        Kit::host()->set($key, null);
    }
}

/* Sitio */

function is_admin(): bool
{
    return Kit::isAdmin();
}

function get_locale(): string
{
    $locale = str_replace('-', '_', Kit::host()->locale());

    return strtolower($locale) === 'es' ? 'es_ES' : $locale;
}

function wp_timezone_string(): string
{
    return Kit::host()->timezone();
}

function wp_timezone(): \DateTimeZone
{
    return new \DateTimeZone(tempora_resolve_timezone([]));
}

function home_url(string $path = '/'): string
{
    return rtrim(Kit::host()->homeUrl(), '/') . $path;
}

function rest_url(string $path = ''): string
{
    return '';
}

function admin_url(string $path = ''): string
{
    parse_str((string) parse_url($path, PHP_URL_QUERY), $args);
    if (isset($args['page'])) {
        $args = ($args['page'] === 'tempora' ? [] : [Kit::PAGE => $args['page']]) + $args;
        unset($args['page']);
    }

    return Kit::host()->adminUrl(array_filter($args, is_string(...)));
}

function add_query_arg(string|array $key, string $value = '', string $url = ''): string
{
    [$args, $url] = is_array($key) ? [$key, $value] : [[$key => $value], $url];
    if (isset($args['tempora_preview'])) {
        $args['tempora_key'] = Kit::previewKey((string) $args['tempora_preview'], intdiv(time(), DAY_IN_SECONDS));
    }

    return $args === [] ? $url : $url . (str_contains($url, '?') ? '&' : '?') . http_build_query($args);
}

/** Como date(), con los nombres de meses y días en el idioma de la pantalla. */
function wp_date(string $format, int $at, ?\DateTimeZone $zone = null): string
{
    $date = (new \DateTimeImmutable('@' . $at))->setTimezone($zone ?? wp_timezone());

    return (string) preg_replace_callback('/\\\\(.)|(.)/us', static fn (array $m): string => match (true) {
        !isset($m[2]) => $m[1],
        $m[2] === 'F' => month_name((int) $date->format('n')),
        $m[2] === 'M' => month_short((int) $date->format('n')),
        $m[2] === 'l' => weekday_name((int) $date->format('N')),
        strlen($m[2]) > 1 => $m[2],
        default => $date->format($m[2]),
    }, $format);
}

function month_name(int $month): string
{
    return [
        1 => _x('January', 'month', 'tempora-sole'), _x('February', 'month', 'tempora-sole'), _x('March', 'month', 'tempora-sole'), _x('April', 'month', 'tempora-sole'),
        _x('May', 'month', 'tempora-sole'), _x('June', 'month', 'tempora-sole'), _x('July', 'month', 'tempora-sole'), _x('August', 'month', 'tempora-sole'),
        _x('September', 'month', 'tempora-sole'), _x('October', 'month', 'tempora-sole'), _x('November', 'month', 'tempora-sole'), _x('December', 'month', 'tempora-sole'),
    ][$month];
}

function month_short(int $month): string
{
    return [
        1 => _x('Jan', 'short month', 'tempora-sole'), _x('Feb', 'short month', 'tempora-sole'), _x('Mar', 'short month', 'tempora-sole'), _x('Apr', 'short month', 'tempora-sole'),
        _x('May', 'short month', 'tempora-sole'), _x('Jun', 'short month', 'tempora-sole'), _x('Jul', 'short month', 'tempora-sole'), _x('Aug', 'short month', 'tempora-sole'),
        _x('Sep', 'short month', 'tempora-sole'), _x('Oct', 'short month', 'tempora-sole'), _x('Nov', 'short month', 'tempora-sole'), _x('Dec', 'short month', 'tempora-sole'),
    ][$month];
}

function weekday_name(int $day): string
{
    return [
        1 => _x('Monday', 'weekday', 'tempora-sole'), _x('Tuesday', 'weekday', 'tempora-sole'), _x('Wednesday', 'weekday', 'tempora-sole'), _x('Thursday', 'weekday', 'tempora-sole'),
        _x('Friday', 'weekday', 'tempora-sole'), _x('Saturday', 'weekday', 'tempora-sole'), _x('Sunday', 'weekday', 'tempora-sole'),
    ][$day];
}

/* Avisos entre partes y archivos */

function add_action(string $hook, callable $do, int $priority = 10, int $args = 1): void
{
    Kit::on($hook, $do, $priority);
}

function do_action(string $hook, mixed ...$args): void
{
    Kit::run($hook, ...$args);
}

function doing_action(string $hook): bool
{
    return Kit::$doing === $hook;
}

/** «[tempora_hours]» lo cambia Kit::front(). */
function add_shortcode(string $name, callable $do): void {}

function wp_enqueue_style(string $handle, string $url = '', array $needs = [], string $version = ''): void
{
    Kit::style($handle, $url, $version);
}

function wp_style_add_data(string $handle, string $key, string $value): void
{
    Kit::inlineStyle($handle);
}

function wp_enqueue_script(string $handle, string $url = '', array $needs = [], string $version = '', mixed $args = []): void
{
    Kit::script($handle, $url, $version);
}

function wp_add_inline_script(string $handle, string $code, string $position = 'after'): void
{
    Kit::before($handle, $code);
}

function wp_print_inline_script_tag(string $code): void
{
    echo Kit::inlineScript($code);
}

function get_current_screen(): object
{
    return (object) ['id' => 'toplevel_page_tempora'];
}

/* Tempora */

/** Como en WordPress: solo http(s) o relativa («/…»). */
function tempora_clean_url(mixed $value): string
{
    if (!is_string($value)) {
        return '';
    }
    $url = (string) preg_replace('/[\x00-\x20"<>\\\\^`{|}]+/', '', str_replace(' ', '%20', trim($value)));

    return preg_match('#^[^/?\#]*:#', $url) === 1 && preg_match('#^https?://#i', $url) !== 1 ? '' : $url;
}

function tempora_asset(string $file): string
{
    return Kit::host()->assetUrl($file);
}

function tempora_purge_page_cache(): void
{
    Kit::host()->purge();
}

/** Lo dice Kit::isPreview(); las cabeceras las pone cada sistema. */
function tempora_do_not_cache(): void {}

/* La tienda, si el sistema la trae: descuentos. Cupones, preventas, etiquetas, límites y páginas con fecha, de momento, solo en WordPress. */

function tempora_has_shop(): bool
{
    return Kit::shop() !== null;
}

function tempora_commerce_kinds(): array
{
    return tempora_has_shop() ? ['discount'] : [];
}

function tempora_counts_purchases(): bool
{
    return false;
}

function tempora_currency(): string
{
    return '';
}

/** @return array<int, string> */
function tempora_shop_categories(): array
{
    return Kit::shop()?->categories() ?? [];
}

function tempora_picker_assets(): void
{
    if (tempora_has_shop()) {
        wp_enqueue_script('tempora-picker', tempora_asset('picker.js'), [], TEMPORA_VERSION);
    }
}

/** Buscador de productos. picker.js lo convierte en una caja donde escribir. @param list<int> $chosen */
function tempora_product_picker(string $name, string $id, array $chosen): void
{
    $names = $chosen === [] ? [] : (Kit::shop()?->products($chosen) ?? []);
    echo '<select multiple class="tp-picker" id="' . esc_attr($id) . '" name="' . esc_attr($name) . '[]" data-search="' . esc_url(Kit::host()->adminUrl([Kit::SEARCH => ''])) . '" data-placeholder="' . esc_attr__('Type the name of a product', 'tempora-sole') . '" data-none="' . esc_attr__('No product found', 'tempora-sole') . '" data-remove="' . esc_attr__('Remove', 'tempora-sole') . '">';
    foreach ($chosen as $product) {
        echo '<option value="' . esc_attr((string) $product) . '" selected>' . esc_html($names[$product] ?? '#' . $product) . '</option>';
    }
    echo '</select>';
}

function get_permalink(int $product): string
{
    return Kit::shop()?->productUrl($product) ?? '';
}

function wp_make_link_relative(string $url): string
{
    return (string) preg_replace('|^(https?:)?//[^/]+(/?.*)|i', '$2', $url);
}

function tempora_has_pages(): bool
{
    return false;
}

function tempora_fixed_pages(): array
{
    return [];
}

function tempora_marks_products(): bool
{
    return false;
}

function get_post_status(int $id): string
{
    return '';
}

function get_the_title(int $id): string
{
    return '#' . $id;
}

function get_edit_post_link(int $id): string
{
    return '';
}

/** Cómo se presenta Tempora en la lista de módulos de cada sistema. */
function tempora_description(): string
{
    return tempora_has_shop()
        ? __('When time activates the experience. Notices, campaigns, effects, discounts and opening hours that appear and go away by themselves on their dates.', 'tempora-sole')
        : __('When time activates the experience. Notices, campaigns, effects and opening hours that appear and go away by themselves on their dates.', 'tempora-sole');
}
