<?php

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

/*
 * La página «no encontrada», con la voz de la web y un reloj en hora en el cero. Apagada por defecto.
 * Sustituye a la del tema y no carga nada más: las direcciones inventadas por los robots salen baratas.
 */

const TEMPORA_LOST_COLOR = '#14213d';

/** @return array{on:bool,text:string,color:string} */
function tempora_lost(): array
{
    $lost = tempora_get_settings()['lost'] ?? [];
    $lost = is_array($lost) ? $lost : [];

    return [
        'on' => !empty($lost['on']),
        'text' => is_string($lost['text'] ?? null) ? $lost['text'] : '',
        'color' => sanitize_hex_color(is_string($lost['color'] ?? null) ? $lost['color'] : '') ?: TEMPORA_LOST_COLOR,
    ];
}

/** @return array{on:bool,text:string,color:string} */
function tempora_lost_from_post(): array
{
    // phpcs:disable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput -- The nonce is checked before calling; every field is cleaned here.
    $raw = is_array($_POST['tempora_lost'] ?? null) ? map_deep(wp_unslash($_POST['tempora_lost']), static fn (mixed $v): string => sanitize_text_field((string) $v)) : [];
    // phpcs:enable
    $text = is_string($raw['text'] ?? null) ? $raw['text'] : '';
    $color = is_string($raw['color'] ?? null) ? $raw['color'] : '';

    return [
        'on' => ($raw['on'] ?? '') === '1',
        'text' => mb_substr($text, 0, 120),
        'color' => (string) (strlen($color) === 7 ? sanitize_hex_color($color) : '') ?: TEMPORA_LOST_COLOR,
    ];
}

function tempora_lost_box(): void
{
    $lost = tempora_lost();
    echo '<div class="tp-box"><label class="tp-check"><input type="checkbox" name="tempora_lost[on]" value="1"' . checked($lost['on'], true, false) . ' /> ' . esc_html__('A “page not found” with a sense of humour', 'tempora-sole') . '</label><p class="tp-help">' . esc_html__('It replaces the one of your theme: a sentence, a clock that tells the right time, a search box and the way home. It loads nothing else, so it is very light.', 'tempora-sole') . '</p>';
    echo '<div class="tp-grid tp-gap"><div class="tp-field"><label for="tp-lost-text">' . esc_html__('Your own sentence', 'tempora-sole') . '</label><input type="text" id="tp-lost-text" name="tempora_lost[text]" maxlength="120" value="' . esc_attr($lost['text']) . '" /><p class="tp-help">' . esc_html__('If empty, Tempora picks one of its own.', 'tempora-sole') . '</p></div>';
    echo '<div class="tp-field"><label for="tp-lost-color">' . esc_html__('Background color', 'tempora-sole') . '</label><input type="color" id="tp-lost-color" name="tempora_lost[color]" value="' . esc_attr($lost['color']) . '" /></div></div>';
    echo '<p><a class="button" href="' . esc_url(add_query_arg('tempora_lost', '1', home_url('/'))) . '" target="_blank" rel="noopener">' . esc_html__('See it as it was saved', 'tempora-sole') . '</a></p></div>';
}

/** Después de los demás: quien enciende esto quiere esta página, no la del tema ni la de un maquetador. */
add_filter('template_include', static function (mixed $template): mixed {
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only shows a page, and only to an administrator.
    $look = isset($_GET['tempora_lost']) && current_user_can('manage_options');
    if (!$look && (!is_404() || is_embed() || !tempora_lost()['on'])) {
        return $template;
    }
    if ($look) {
        tempora_do_not_cache();
    }

    return TEMPORA_ROOT . '/adapters/wordpress/includes/lost-page.php';
}, PHP_INT_MAX);

function tempora_render_lost_page(): void
{
    $lost = tempora_lost();
    $name = (string) get_bloginfo('name');
    $ink = tempora_text_color($lost['color']);
    $lines = [
        __('This page went out for cigarettes.', 'tempora-sole'),
        __('There is nothing here. I looked twice.', 'tempora-sole'),
        __('This page belongs to another time.', 'tempora-sole'),
    ];
    $line = $lost['text'] !== '' ? $lost['text'] : $lines[wp_rand(0, count($lines) - 1)];
    // Con la voz de los santos y sin frase propia, una cita: el texto en grande y, debajo, quién lo dijo y dónde.
    $quotes = $lost['text'] === '' ? tempora_voice_quotes(tempora_voice(), 'lost') : [];
    $who = '';
    if ($quotes !== []) {
        $quote = $quotes[wp_rand(0, count($quotes) - 1)];
        /* translators: %s: a quotation. Use the quotation marks of your language. */
        $line = sprintf(__('“%s”', 'tempora-sole'), $quote['text']);
        /* translators: 1: author of a quotation, 2: the work it comes from, such as “Confessions I, 1” */
        $who = sprintf(__('%1$s, %2$s', 'tempora-sole'), $quote['author'], $quote['source']);
    }
    $logo = (int) get_theme_mod('custom_logo');
    $image = $logo > 0 ? wp_get_attachment_image($logo, 'medium', false, ['alt' => $name]) : '';
    $shop = tempora_has_shop() ? (int) wc_get_page_id('shop') : 0;

    status_header(404);
    header('Content-Type: text/html; charset=' . get_option('blog_charset'));
    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress prepares the language attributes.
    echo '<!DOCTYPE html><html ' . get_language_attributes() . '><head><meta charset="' . esc_attr((string) get_option('blog_charset')) . '"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>' . esc_html(__('Page not found', 'tempora-sole') . ' – ' . $name) . '</title>';
    wp_site_icon();
    echo '<style>:root{--bg:' . esc_attr($lost['color']) . ';--ink:' . esc_attr($ink) . '}*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--ink);font:18px/1.5 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif}'
        . 'main{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:22px;min-height:100vh;min-height:100svh;padding:40px 24px;text-align:center}'
        . '.site{color:inherit;font-weight:600;text-decoration:none}.site img{display:block;width:auto;max-width:220px;height:auto;max-height:72px}'
        . '.lost{display:flex;align-items:center;justify-content:center;gap:.06em;margin:12px 0 0;font-size:clamp(104px,30vw,236px);font-weight:700;line-height:.9;letter-spacing:-.03em}.lost svg{width:.86em;height:.86em;overflow:visible}'
        . 'h1{max-width:20ch;margin:0;font-size:clamp(28px,5.4vw,46px);font-weight:600;line-height:1.15;letter-spacing:-.015em;text-wrap:balance;overflow-wrap:anywhere}h1 span{display:inline-block}h1.q{max-width:30ch;font-size:clamp(22px,3.8vw,34px);font-style:italic;line-height:1.3}.who{margin-top:-10px;font-weight:600}p{max-width:46ch;margin:0}.right{font-size:16px}'
        . 'form{display:flex;width:min(440px,100%);margin-top:6px}input,button{min-width:0;height:50px;border:1.5px solid var(--ink);font:inherit}input{flex:1;padding:0 4px 0 clamp(16px,4vw,20px);border-right:0;border-radius:99px 0 0 99px;background:transparent;color:inherit}input::placeholder{color:inherit;opacity:.8}button{padding:0 clamp(14px,4vw,22px);border-radius:0 99px 99px 0;background:var(--ink);color:var(--bg);font-weight:600;cursor:pointer}'
        . 'nav{display:flex;flex-wrap:wrap;justify-content:center;gap:4px 26px}nav a{padding:8px 0;color:inherit;font-weight:600;text-underline-offset:5px}:focus-visible{outline:3px solid var(--ink);outline-offset:3px}</style></head><body><main>';
    echo '<a class="site" href="' . esc_url(home_url('/')) . '">' . ($image !== '' ? wp_kses_post($image) : esc_html($name)) . '</a>';
    // Sin JavaScript, el reloj marca las diez y diez, como en los escaparates.
    echo '<div class="lost" aria-hidden="true"><span>4</span><svg viewBox="-50 -50 100 100" fill="none" stroke="currentColor" stroke-linecap="round"><circle r="43" stroke-width="13"/>'
        . '<g stroke-width="3"><path d="M0-31v3M31 0h-3M0 31v-3M-31 0h3"/></g><path id="h" d="M0 0V-15" stroke-width="6" transform="rotate(305)"/><path id="m" d="M0 0V-24" stroke-width="4" transform="rotate(60)"/><circle r="3.4" fill="currentColor" stroke="none"/></svg><span>4</span></div>';
    // Cada frase, si cabe, en su línea.
    echo '<h1' . ($who !== '' ? ' class="q"' : '') . '>';
    foreach (preg_split('/(?<=[.?!…])\s+/u', $line) ?: [$line] as $sentence) {
        echo '<span>' . esc_html($sentence) . '</span> ';
    }
    echo '</h1>' . ($who !== '' ? '<p class="who">' . esc_html($who) . '</p>' : '') . '<p>' . esc_html__('The address does not exist or has changed. Search for what you wanted, or go back to the home page.', 'tempora-sole') . '</p>';
    echo '<form role="search" method="get" action="' . esc_url(home_url('/')) . '"><input type="search" name="s" required aria-label="' . esc_attr__('What were you looking for?', 'tempora-sole') . '" placeholder="' . esc_attr__('What were you looking for?', 'tempora-sole') . '"><button>' . esc_html__('Search', 'tempora-sole') . '</button></form>';
    echo '<nav><a href="' . esc_url(home_url('/')) . '">' . esc_html__('Go to the home page', 'tempora-sole') . '</a>';
    if ($shop > 0 && get_post_status($shop) === 'publish') {
        echo '<a href="' . esc_url((string) get_permalink($shop)) . '">' . esc_html(get_the_title($shop)) . '</a>';
    }
    // Under a saint's words the joke about the clock does not fit.
    echo '</nav><p class="right" hidden>' . ($quotes === [] ? esc_html__('The clock, at least, is right.', 'tempora-sole') : '') . '</p></main>';
    wp_print_inline_script_tag('(function(){var d=document,h=d.getElementById("h"),m=d.getElementById("m");function t(){var n=new Date(),i=n.getMinutes();m.setAttribute("transform","rotate("+i*6+")");h.setAttribute("transform","rotate("+(n.getHours()%12*30+i/2)+")")}t();setInterval(t,1000);d.querySelector(".right").hidden=false})()');
    echo '</body></html>';
}
