<?php

declare(strict_types=1);

use Tempora\Adapters\WordPress\ActionConsumer;
use Tempora\Adapters\WordPress\Agenda;
use Tempora\Adapters\WordPress\Hours;

if (!defined('ABSPATH')) {
    exit;
}

/* Horario del comercio. Si está abierto lo decide el navegador en cada momento: la página puede venir de una caché. */

function tempora_hours(array $settings): array
{
    return Hours::normalize($settings['hours'] ?? ['note' => __('Déjanos un mensaje y te contestamos al abrir.', 'tempora')]);
}

/**
 * Días que la agenda da por cerrados, de aquí a un año. Los días de antelación de un aviso no cierran.
 *
 * @return array<string, true>
 */
function tempora_closed_days(array $settings, \DateTimeImmutable $now): array
{
    $runtime = tempora_runtime();
    $registry = $runtime->registry($settings);
    $from = $now->setTime(0, 0)->modify('-1 day');
    $days = [];
    foreach (Agenda::rows($settings) as $row) {
        if (!$row['on'] || !$row['shut'] || !in_array($row['what'], ActionConsumer::CONTENT, true)) {
            continue;
        }
        $rule = Agenda::rule(['what' => 'banner', 'before' => 0, 'after' => 0] + $row, $registry);
        foreach ($rule === null ? [] : $runtime->between($rule, $now->getTimezone()->getName(), $from, $from->modify('+400 days')) as $span) {
            for ($day = $span->start->setTime(0, 0); $day <= $span->end; $day = $day->modify('+1 day')) {
                $days[$day->format('Y-m-d')] = true;
            }
        }
    }

    return $days;
}

/** «9:30», o «9:30 am» si el sitio usa 12 horas. */
function tempora_time(string $time): string
{
    return (new \DateTimeImmutable('2000-01-01 ' . $time, new \DateTimeZone('UTC')))
        ->format(preg_match('/(?<!\\\\)[aA]/', (string) get_option('time_format')) === 1 ? 'g:i a' : 'G:i');
}

/** «las 9:30», «la 1:00». */
function tempora_at(\DateTimeImmutable $at): string
{
    $time = tempora_time($at->format('H:i'));

    /* translators: %s: time of day */
    return sprintf(str_starts_with($time, '1:') ? __('la %s', 'tempora') : __('las %s', 'tempora'), $time);
}

/** @param list<array{string,string}> $slots */
function tempora_slots_text(array $slots): string
{
    return $slots === []
        ? __('Cerrado', 'tempora')
        : implode(', ', array_map(static fn (array $s): string => $s[0] === $s[1] ? __('24 horas', 'tempora') : tempora_time($s[0]) . ' – ' . tempora_time($s[1]), $slots));
}

/** @return array<int, string> de lunes (1) a domingo (7) */
function tempora_weekdays(): array
{
    $names = [];
    foreach (range(1, 7) as $day) {
        $names[$day] = (string) wp_date('l', gmmktime(12, 0, 0, 1, $day, 2024), new \DateTimeZone('UTC'));
    }

    return $names;
}

/** El horario. Flotante, plegado en una esquina; si no, abierto donde se ponga [tempora_horario]. */
function tempora_hours_html(array $settings, bool $floating): string
{
    $hours = tempora_hours($settings);
    $now = new \DateTimeImmutable('now', new \DateTimeZone(tempora_resolve_timezone($settings)));
    $closed = tempora_closed_days($settings, $now);
    $yesterday = $now->setTime(0, 0)->modify('-1 day');

    $midnights = [];
    $other = [];
    for ($i = 0; $i < 16; $i++) {
        $day = $yesterday->modify('+' . $i . ' days');
        $midnights[] = $day->getTimestamp();
        $slots = Hours::override($hours, $closed, $day->format('Y-m-d'));
        if ($slots !== null) {
            $other[$i] = tempora_slots_text($slots);
        }
    }
    $names = tempora_weekdays();
    $data = [
        'days' => $midnights,
        'first' => (int) $yesterday->format('N'),
        'other' => (object) $other,
        'opens' => array_map(static fn (array $o): array => [$o['start']->getTimestamp(), $o['end']->getTimestamp(), tempora_at($o['start']), tempora_at($o['end']), $o['day'], tempora_day($o['start'])], Hours::opens($hours, $closed, $now)),
        'names' => array_values($names),
        'text' => [
            'open' => __('Abierto', 'tempora'),
            /* translators: %s: closing time, "las 20:00" */
            'until' => __('Abierto hasta %s', 'tempora'),
            'closed' => __('Cerrado', 'tempora'),
            /* translators: 1: "hoy", "mañana" or "el lunes"; 2: opening time, "las 9:30" */
            'next' => __('Cerrado. Abrimos %1$s a %2$s', 'tempora'),
            'today' => __('hoy', 'tempora'),
            'tomorrow' => __('mañana', 'tempora'),
            /* translators: %s: weekday or date */
            'on' => __('el %s', 'tempora'),
        ],
    ];

    $state = '<span class="tempora-dot" aria-hidden="true"></span><span data-now>' . esc_html__('Horario', 'tempora') . '</span>';
    $html = '<table><caption>' . esc_html__('Horario', 'tempora') . '</caption><tbody>';
    foreach ($names as $day => $name) {
        $html .= '<tr data-day="' . $day . '"><th scope="row">' . esc_html($name) . '</th><td>' . esc_html(tempora_slots_text($hours['week'][$day])) . '</td></tr>';
    }
    $html .= '</tbody></table>';

    $changes = Hours::changes($hours, $closed, $now);
    if ($changes !== []) {
        $html .= '<div class="tempora-changes"><p><strong>' . esc_html__('Próximos días distintos', 'tempora') . '</strong></p><ul>';
        foreach (array_slice($changes, 0, 6) as $c) {
            $dates = $c['from'] == $c['to'] ? tempora_day($c['from'])
                /* translators: 1: first day, 2: last day */
                : sprintf(__('Del %1$s al %2$s', 'tempora'), tempora_day($c['from']), tempora_day($c['to']));
            $html .= '<li data-until="' . $c['to']->modify('+1 day')->getTimestamp() . '">' . esc_html($dates . ': ' . ($c['slots'] === [] ? __('cerrado', 'tempora') : tempora_slots_text($c['slots']))) . '</li>';
        }
        $html .= '</ul></div>';
    }

    $link = Hours::link($hours);
    if ($link !== '') {
        $label = match ($hours['via']) {
            'whatsapp' => __('Escríbenos por WhatsApp', 'tempora'),
            'mail' => __('Mándanos un correo', 'tempora'),
            default => __('Mándanos un mensaje', 'tempora'),
        };
        $html .= ($hours['note'] === '' ? '' : '<p class="tempora-note" hidden>' . esc_html($hours['note']) . '</p>')
            . '<a class="tempora-write" href="' . esc_url($link, ['http', 'https', 'mailto']) . '"' . ($hours['via'] === 'whatsapp' ? ' target="_blank" rel="noopener"' : '') . '>' . esc_html($label) . '</a>';
    }

    $attributes = ' data-hours="' . esc_attr((string) wp_json_encode($data)) . '" style="--tp-bg:' . esc_attr($hours['color']) . ';--tp-ink:' . esc_attr(tempora_text_color($hours['color'])) . '"';

    return $floating
        ? '<details class="tempora-hours is-float is-' . esc_attr($hours['place']) . '"' . $attributes . '><summary>' . $state . '</summary><div class="tempora-sheet">' . $html . '</div></details>'
        : '<div class="tempora-hours is-inline"' . $attributes . '><p class="tempora-state">' . $state . '</p>' . $html . '</div>';
}

function tempora_hours_assets(): void
{
    wp_enqueue_style('tempora', tempora_asset('front.css'), [], TEMPORA_VERSION);
    wp_enqueue_script('tempora-hours', tempora_asset('hours.js'), [], TEMPORA_VERSION, ['in_footer' => true, 'strategy' => 'defer']);
}

add_shortcode('tempora_horario', static function (): string {
    $settings = tempora_get_settings();
    if (!tempora_hours($settings)['on']) {
        return '';
    }
    tempora_hours_assets();
    try {
        return tempora_hours_html($settings, false);
    } catch (\Throwable) {
        return '';
    }
});

function tempora_floats_hours(): bool
{
    $hours = tempora_hours(tempora_get_settings());

    return $hours['on'] && $hours['place'] !== 'none' && !tempora_is_excluded_request();
}

if (!is_admin()) {
    add_action('wp_enqueue_scripts', static function (): void {
        if (tempora_floats_hours()) {
            tempora_hours_assets();
        }
    });
    add_action('wp_footer', static function (): void {
        if (!tempora_floats_hours()) {
            return;
        }
        try {
            echo tempora_hours_html(tempora_get_settings(), true); // phpcs:ignore -- cada dato se escapa al montarlo
        } catch (\Throwable) {
            // Un adorno nunca tumba la web.
        }
    }, 6);
}

/* Escritorio */

function tempora_render_hours_tab(array $hours, array $errors, array $settings, bool $draft): void
{
    $error = static function (string $item) use ($errors): void {
        foreach ($errors as $e) {
            if ($e['item'] === $item) {
                echo '<p class="tp-error">' . esc_html(tempora_error_text($e)) . '</p>';
            }
        }
    };
    $slots = static function (string $name, string $who, array $list): void {
        foreach ([0, 1] as $n) {
            echo '<span class="tp-slot">' . ($n === 1 ? '<em>' . esc_html__('y', 'tempora') . '</em>' : '');
            foreach ([__('abre', 'tempora'), __('cierra', 'tempora')] as $side => $text) {
                echo ($side === 1 ? '<em>–</em>' : '') . '<input type="time" name="' . esc_attr($name . '[' . $n . '][' . $side . ']') . '" value="' . esc_attr($list[$n][$side] ?? '') . '" aria-label="' . esc_attr($who . ', ' . ($n === 0 ? __('primer turno', 'tempora') : __('segundo turno', 'tempora')) . ', ' . $text) . '" />';
            }
            echo '</span>';
        }
    };
    $pills = static function (string $key, array $options) use ($hours): void {
        echo '<div class="tp-choice">';
        foreach ($options as $value => $text) {
            echo '<label class="tp-pill"><input type="radio" name="tempora_hours[' . esc_attr($key) . ']" value="' . esc_attr($value) . '"' . checked($hours[$key], $value, false) . ' /><span>' . esc_html($text) . '</span></label>';
        }
        echo '</div>';
    };

    echo '<p class="tp-lead">' . esc_html__('Di a qué hora abres y tu web avisará sola: «Abierto hasta las 20:00» o «Cerrado. Abrimos mañana a las 9:30», con el horario y un botón para escribirte.', 'tempora') . '</p>';
    $error('');
    echo '<div class="tp-hours"><div><div class="tp-box"><label class="tp-check tp-big"><input type="checkbox" name="tempora_hours[on]" value="1"' . checked($hours['on'], true, false) . ' /> ' . esc_html__('Enseñar el horario en la web', 'tempora') . '</label></div>';

    echo '<div class="tp-box"><h2>' . esc_html__('Tu semana', 'tempora') . '</h2>';
    foreach (tempora_weekdays() as $day => $name) {
        $error((string) $day);
        echo '<div class="tp-day" data-day="' . (int) $day . '"><strong>' . esc_html($name) . '</strong>';
        $slots('tempora_hours[week][' . $day . ']', $name, $hours['week'][$day]);
        echo '</div>';
    }
    echo '<button type="button" class="button" data-copy hidden>' . esc_html__('Copiar el lunes de martes a viernes', 'tempora') . '</button><p class="tp-help">' . esc_html__('Deja vacío el día que cierras. Usa las cuatro casillas si cierras a mediodía. Si cierras de madrugada, pon la hora tal cual: de 20:00 a 02:00. Para 24 horas, de 00:00 a 00:00.', 'tempora') . '</p></div>';

    echo '<div class="tp-box"><h2>' . esc_html__('Días con otro horario', 'tempora') . '</h2><div data-specials>';
    foreach ([...$hours['special'], ['from' => '', 'to' => '', 'slots' => []]] as $i => $row) {
        $error('s' . $i);
        $name = 'tempora_hours[special][' . $i . ']';
        echo '<div class="tp-special"><label>' . esc_html__('Desde', 'tempora') . ' <input type="date" name="' . esc_attr($name) . '[from]" value="' . esc_attr($row['from']) . '" /></label><label>' . esc_html__('Hasta', 'tempora') . ' <input type="date" name="' . esc_attr($name) . '[to]" value="' . esc_attr($row['to']) . '" /></label>';
        $slots($name . '[slots]', __('Día con otro horario', 'tempora'), $row['slots']);
        echo '</div>';
    }
    echo '</div><button type="button" class="button" data-more hidden>' . esc_html__('Añadir otro', 'tempora') . '</button><p class="tp-help">' . esc_html__('Para un solo día basta con «Desde». Sin horas, ese día cierras. Para quitarlo, vacía sus casillas.', 'tempora') . '</p>';
    echo '<p class="tp-help">' . esc_html__('Los festivos y las vacaciones no hace falta repetirlos: en la agenda, marca en su aviso «Esos días estoy cerrado». Los del asistente ya vienen marcados.', 'tempora') . '</p></div>';

    echo '<div class="tp-box"><h2>' . esc_html__('Cómo te escriben', 'tempora') . '</h2>';
    $error('to');
    $pills('via', ['none' => __('Sin botón', 'tempora'), 'whatsapp' => 'WhatsApp', 'mail' => __('Correo', 'tempora'), 'url' => __('Mi página de contacto', 'tempora')]);
    echo '<div class="tp-grid tp-gap tp-contact"><div class="tp-field"><label for="tp-h-to"><span data-for="whatsapp">' . esc_html__('Número con prefijo', 'tempora') . '</span><span data-for="mail">' . esc_html__('Tu correo', 'tempora') . '</span><span data-for="url">' . esc_html__('Dirección de la página', 'tempora') . '</span></label><input type="text" id="tp-h-to" name="tempora_hours[to]" maxlength="200" value="' . esc_attr($hours['to']) . '" data-whatsapp="+34 600 000 000" data-mail="hola@ejemplo.com" data-url="/contacto/" /></div>';
    echo '<div class="tp-field" data-not="url"><label for="tp-h-message">' . esc_html__('Mensaje ya escrito, si quieres', 'tempora') . '</label><input type="text" id="tp-h-message" name="tempora_hours[message]" maxlength="200" value="' . esc_attr($hours['message']) . '" placeholder="' . esc_attr__('Hola, quería preguntar por…', 'tempora') . '" /></div>';
    echo '<div class="tp-field"><label for="tp-h-note">' . esc_html__('Qué decir cuando está cerrado', 'tempora') . '</label><input type="text" id="tp-h-note" name="tempora_hours[note]" maxlength="200" value="' . esc_attr($hours['note']) . '" /></div></div><p class="tp-help tp-contact">' . esc_html__('El número o el correo quedan a la vista de cualquiera que entre en tu web.', 'tempora') . '</p></div>';

    echo '<div class="tp-box"><h2>' . esc_html__('Dónde sale', 'tempora') . '</h2>';
    $pills('place', ['left' => __('Abajo a la izquierda', 'tempora'), 'right' => __('Abajo a la derecha', 'tempora'), 'none' => __('Solo donde yo lo ponga', 'tempora')]);
    /* translators: %s: shortcode */
    echo '<p class="tp-help">' . wp_kses(sprintf(__('Para ponerlo entero en una página, como la de contacto, escribe %s en ella.', 'tempora'), '<code>[tempora_horario]</code>'), ['code' => []]) . '</p><div class="tp-field tp-gap"><label for="tp-h-color">' . esc_html__('Color del botón', 'tempora') . '</label><input type="color" id="tp-h-color" name="tempora_hours[color]" value="' . esc_attr($hours['color']) . '" /></div></div></div>';

    echo '<aside class="tp-box tp-hours-now"><h2>' . esc_html__('Así se ve ahora', 'tempora') . '</h2>';
    if ($draft || (array_filter($hours['week']) === [] && $hours['special'] === [])) {
        echo '<p class="tp-help">' . esc_html__('Guarda tu horario y lo verás aquí.', 'tempora') . '</p>';
    } else {
        echo tempora_hours_html($settings, false); // phpcs:ignore -- cada dato se escapa al montarlo
        echo '<p class="tp-help">' . esc_html__('Es lo último que has guardado.', 'tempora') . ($hours['on'] ? '' : ' <strong>' . esc_html__('Está apagado: en la web no sale.', 'tempora') . '</strong>') . '</p>';
    }
    echo '</aside></div>';
}

/** @return array<string, mixed> lo enviado, limpio */
function tempora_hours_from_post(): array
{
    $raw = is_array($_POST['tempora_hours'] ?? null) ? map_deep(wp_unslash($_POST['tempora_hours']), static fn (mixed $v): string => sanitize_text_field((string) $v)) : [];
    $url = $_POST['tempora_hours']['to'] ?? null;
    if (($raw['via'] ?? '') === 'url' && is_string($url)) {
        // sanitize_text_field borraría los «%20» de una dirección.
        $raw['to'] = trim(wp_strip_all_tags(wp_unslash($url)));
    }

    return Hours::normalize($raw);
}
