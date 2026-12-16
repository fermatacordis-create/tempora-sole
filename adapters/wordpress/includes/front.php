<?php

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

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

/** Margen para páginas guardadas por una caché: lo que empieza antes de esto ya va preparado en la página. */
const TEMPORA_AHEAD_SECONDS = 2 * DAY_IN_SECONDS;

/**
 * El núcleo decide y emite; WordPress solo escucha el Action Bus.
 *
 * @return array{content:list<array>,effects:list<array>}
 */
function tempora_today(): array
{
    static $today = null;
    if ($today !== null) {
        return $today;
    }

    $today = ['content' => [], 'effects' => []];
    if (tempora_is_excluded_request()) {
        return $today;
    }

    try {
        $settings = tempora_get_settings();
        $timezone = tempora_resolve_timezone($settings);
        $now = new \DateTimeImmutable('now', new \DateTimeZone($timezone));
        $bus = new \Tempora\Actions\ActionBus();
        $bus->subscribe($consumer = new \Tempora\Adapters\WordPress\ActionConsumer());
        $windows = tempora_runtime()->run($settings, $timezone, $now, $bus, TEMPORA_AHEAD_SECONDS);

        $rows = [];
        foreach (\Tempora\Adapters\WordPress\Agenda::rows($settings) as $row) {
            $rows[\Tempora\Adapters\WordPress\Agenda::eventId($row)] = $row;
        }

        $found = ['content' => [], 'effects' => []];
        foreach ($consumer->messages('content') as $message) {
            // Sin texto en la agenda no hay nada que enseñar.
            if (isset($rows[$message->eventId])) {
                $window = $windows[$message->eventId];
                $found['content'][] = $rows[$message->eventId] + [
                    'start' => $window->start->getTimestamp(),
                    'end' => $window->end->getTimestamp(),
                    'active' => $window->contains($now),
                ];
            }
        }
        foreach ($consumer->messages('effect') as $message) {
            $window = $windows[$message->eventId];
            $found['effects'][] = [
                'id' => $message->eventId,
                'type' => substr($message->action, strlen('effect.')),
                'mode' => $message->mode,
                'duration' => $message->durationMs,
                'start' => $window->start->getTimestamp(),
                'end' => $window->end->getTimestamp(),
            ];
        }
        $today = $found;
    } catch (\Throwable) {
        // Un adorno nunca tumba la web.
    }

    return $today;
}

add_action('wp_enqueue_scripts', static function (): void {
    $today = tempora_today();
    $marks = tempora_has_shop() && !tempora_is_excluded_request() && tempora_marks_products();
    if ($today['content'] === [] && $today['effects'] === [] && !$marks) {
        return;
    }

    wp_enqueue_style('tempora', tempora_asset('front.css'), [], TEMPORA_VERSION);
    $needs = [];
    if ($today['effects'] !== []) {
        wp_register_script('tempora-effects', tempora_asset('effects.js'), [], TEMPORA_VERSION, ['in_footer' => true, 'strategy' => 'defer']);
        $needs[] = 'tempora-effects';
    }
    wp_enqueue_script('tempora', tempora_asset('front.js'), $needs, TEMPORA_VERSION, ['in_footer' => true, 'strategy' => 'defer']);
    wp_add_inline_script('tempora', 'window.TemporaData=' . wp_json_encode([
        'effects' => $today['effects'],
        'text' => ['pause' => __('Parar la animación', 'tempora'), 'resume' => __('Volver a animar', 'tempora'),
            /* translators: %d: number of purchases left */
            'one' => __('Queda 1.', 'tempora'), 'many' => __('Quedan %d.', 'tempora')],
        'left' => $marks ? rest_url('tempora/v1/left') : '',
    ]) . ';', 'before');
});

function tempora_print_content(): void
{
    static $printed = false;
    $items = tempora_today()['content'];
    if ($printed || $items === []) {
        return;
    }
    $printed = true;

    echo '<div class="tempora-slot"' . (doing_action('wp_footer') ? ' data-late="1"' : '') . '>';
    foreach ($items as $item) {
        // Si cambian el texto o las fechas, es otro aviso: vuelve a salir a quien lo cerró.
        $attributes = sprintf(
            ' data-id="%s" data-start="%d" data-end="%d" style="--tp-bg:%s;--tp-ink:%s"',
            esc_attr(substr(md5((string) wp_json_encode([$item['id'], $item['text'], $item['detail'], $item['start'], $item['end']])), 0, 12)),
            $item['start'],
            $item['end'],
            esc_attr($item['color']),
            esc_attr(tempora_text_color($item['color']))
        );
        $link = $item['url'] === '' ? '' : '<a class="tempora-go" href="' . esc_url($item['url']) . '">' . esc_html($item['link'] !== '' ? $item['link'] : __('Ver más', 'tempora')) . '</a>';
        $close = '<button type="button" class="tempora-close" aria-label="' . esc_attr__('Cerrar', 'tempora') . '">&times;</button>';

        if ($item['what'] === 'popup') {
            echo '<dialog class="tempora-popup" aria-label="' . esc_attr($item['text']) . '"' . $attributes . '><h2>' . esc_html($item['text']) . '</h2>'
                . ($item['detail'] !== '' ? '<p>' . esc_html($item['detail']) . '</p>' : '') . $link . $close . '</dialog>';
            continue;
        }

        $count = '';
        if ($item['what'] === 'countdown') {
            $count = '<div class="tempora-count" role="timer">';
            foreach ([__('días', 'tempora'), __('horas', 'tempora'), __('min', 'tempora'), __('seg', 'tempora')] as $unit) {
                $count .= '<span><b>–</b>' . esc_html($unit) . '</span>';
            }
            $count .= '</div>';
        }
        echo '<div class="tempora-notice is-' . esc_attr($item['look']) . '" role="region" aria-label="' . esc_attr__('Aviso', 'tempora') . '"' . $attributes
            . ($item['active'] ? '' : ' hidden') . '><p>' . esc_html($item['text']) . '</p>' . $count . $link . $close . '</div>';
    }
    echo '</div>';
}
add_action('wp_body_open', 'tempora_print_content', 5);
add_action('wp_footer', 'tempora_print_content', 5);
