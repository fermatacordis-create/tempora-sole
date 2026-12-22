<?php

declare(strict_types=1);

use Tempora\Site\ActionConsumer;
use Tempora\Site\Agenda;
use Tempora\Site\Hours;

if (!defined('ABSPATH')) {
    exit;
}

/* Horario del comercio. Si está abierto lo decide el navegador en cada momento: la página puede venir de una caché. */

function tempora_hours(array $settings): array
{
    return Hours::normalize($settings['hours'] ?? ['note' => __('Leave us a message and we will reply when we open.', 'tempora-sole')]);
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

    return strtr(
        str_starts_with($time, '1:')
            /* translators: {time}: time of day starting at one, "1:30". Some languages need a singular article. */
            ? _x('{time}', 'time at one o\'clock', 'tempora-sole')
            /* translators: {time}: any other time of day, "9:30" */
            : _x('{time}', 'time of day', 'tempora-sole'),
        ['{time}' => $time]
    );
}

/** @param list<array{string,string}> $slots */
function tempora_slots_text(array $slots): string
{
    return $slots === []
        ? __('Closed', 'tempora-sole')
        : implode(', ', array_map(static fn (array $s): string => $s[0] === $s[1] ? __('24 hours', 'tempora-sole') : str_replace([' ', '–'], ["\u{A0}", "–\u{2060}"], tempora_time($s[0]) . ' – ' . tempora_time($s[1])), $slots)); // Sin cortes por dentro: cada tramo, entero en su línea.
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

/** El horario. Flotante, plegado en una esquina; si no, abierto donde se ponga [tempora_hours]. */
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
            'open' => __('Open', 'tempora-sole'),
            /* translators: %s: closing time, "8:00 pm" */
            'until' => __('Open until %s', 'tempora-sole'),
            'closed' => __('Closed', 'tempora-sole'),
            /* translators: 1: "today", "tomorrow" or "on Monday"; 2: opening time, "9:30 am" */
            'next' => __('Closed. We open %1$s at %2$s', 'tempora-sole'),
            'today' => __('today', 'tempora-sole'),
            'tomorrow' => __('tomorrow', 'tempora-sole'),
            /* translators: %s: weekday or date */
            'on' => __('on %s', 'tempora-sole'),
        ],
    ];

    $state = '<span class="tempora-dot" aria-hidden="true"></span><span data-now>' . esc_html__('Opening hours', 'tempora-sole') . '</span>';
    $html = '<table><caption>' . esc_html__('Opening hours', 'tempora-sole') . '</caption><tbody>';
    foreach ($names as $day => $name) {
        $html .= '<tr data-day="' . $day . '"><th scope="row">' . esc_html($name) . '</th><td>' . esc_html(tempora_slots_text($hours['week'][$day])) . '</td></tr>';
    }
    $html .= '</tbody></table>';

    $changes = Hours::changes($hours, $closed, $now);
    if ($changes !== []) {
        $html .= '<div class="tempora-changes"><p><strong>' . esc_html__('Special days coming up', 'tempora-sole') . '</strong></p><ul>';
        foreach (array_slice($changes, 0, 6) as $c) {
            $dates = $c['from'] == $c['to'] ? tempora_day($c['from'])
                /* translators: 1: first day, 2: last day */
                : sprintf(__('From %1$s to %2$s', 'tempora-sole'), tempora_day($c['from']), tempora_day($c['to']));
            $html .= '<li data-until="' . $c['to']->modify('+1 day')->getTimestamp() . '">' . esc_html($dates . ': ' . ($c['slots'] === [] ? __('closed', 'tempora-sole') : tempora_slots_text($c['slots']))) . '</li>';
        }
        $html .= '</ul></div>';
    }

    $link = Hours::link($hours);
    if ($link !== '') {
        $label = match ($hours['via']) {
            'whatsapp' => __('Message us on WhatsApp', 'tempora-sole'),
            'mail' => __('Email us', 'tempora-sole'),
            default => __('Send us a message', 'tempora-sole'),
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
    tempora_front_style();
    wp_enqueue_script('tempora-hours', tempora_asset('hours.js'), [], TEMPORA_VERSION, ['in_footer' => true, 'strategy' => 'defer']);
}

$tempora_hours_shortcode = static function (): string {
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
};
add_shortcode('tempora_hours', $tempora_hours_shortcode);
// El mismo, con nombre en español.
add_shortcode('tempora_horario', $tempora_hours_shortcode);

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
            echo '<span class="tp-slot">' . ($n === 1 ? '<em>' . esc_html__('and', 'tempora-sole') . '</em>' : '');
            foreach ([__('opens', 'tempora-sole'), __('closes', 'tempora-sole')] as $side => $text) {
                echo ($side === 1 ? '<em>–</em>' : '') . '<input type="time" name="' . esc_attr($name . '[' . $n . '][' . $side . ']') . '" value="' . esc_attr($list[$n][$side] ?? '') . '" aria-label="' . esc_attr($who . ', ' . ($n === 0 ? __('first shift', 'tempora-sole') : __('second shift', 'tempora-sole')) . ', ' . $text) . '" />';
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

    echo '<p class="tp-lead">' . esc_html__('Say when you open and your site will tell visitors by itself: “Open until 8:00 pm” or “Closed. We open tomorrow at 9:30 am”, with your hours and a button to write to you.', 'tempora-sole') . '</p>';
    $error('');
    echo '<div class="tp-hours"><div><div class="tp-box"><label class="tp-check tp-big"><input type="checkbox" name="tempora_hours[on]" value="1"' . checked($hours['on'], true, false) . ' /> ' . esc_html__('Show the opening hours on the site', 'tempora-sole') . '</label></div>';

    echo '<div class="tp-box"><h2>' . esc_html__('Your week', 'tempora-sole') . '</h2>';
    foreach (tempora_weekdays() as $day => $name) {
        $error((string) $day);
        echo '<div class="tp-day" data-day="' . (int) $day . '"><strong>' . esc_html($name) . '</strong>';
        $slots('tempora_hours[week][' . $day . ']', $name, $hours['week'][$day]);
        echo '</div>';
    }
    echo '<button type="button" class="button" data-copy hidden>' . esc_html__('Copy Monday to Tuesday through Friday', 'tempora-sole') . '</button><p class="tp-help">' . esc_html__('Leave the days you close empty. Use all four boxes if you close at midday. If you close after midnight, enter the time as it is: from 8:00 pm to 2:00 am. For 24 hours, from midnight to midnight.', 'tempora-sole') . '</p></div>';

    echo '<div class="tp-box"><h2>' . esc_html__('Days with different hours', 'tempora-sole') . '</h2><div data-specials>';
    foreach ([...$hours['special'], ['from' => '', 'to' => '', 'slots' => []]] as $i => $row) {
        $error('s' . $i);
        $name = 'tempora_hours[special][' . $i . ']';
        echo '<div class="tp-special"><label>' . esc_html__('From', 'tempora-sole') . ' <input type="date" name="' . esc_attr($name) . '[from]" value="' . esc_attr($row['from']) . '" /></label><label>' . esc_html__('To', 'tempora-sole') . ' <input type="date" name="' . esc_attr($name) . '[to]" value="' . esc_attr($row['to']) . '" /></label>';
        $slots($name . '[slots]', __('Day with different hours', 'tempora-sole'), $row['slots']);
        echo '</div>';
    }
    echo '</div><button type="button" class="button" data-more hidden>' . esc_html__('Add another', 'tempora-sole') . '</button><p class="tp-help">' . esc_html__('For a single day, “From” is enough. With no hours, you are closed that day. To remove it, empty its boxes.', 'tempora-sole') . '</p>';
    echo '<p class="tp-help">' . esc_html__('There is no need to repeat holidays and vacations: in the schedule, tick “I am closed on those days” in their notice. The ones from the assistant are already ticked.', 'tempora-sole') . '</p></div>';

    echo '<div class="tp-box"><h2>' . esc_html__('How people write to you', 'tempora-sole') . '</h2>';
    $error('to');
    $pills('via', ['none' => __('No button', 'tempora-sole'), 'whatsapp' => 'WhatsApp', 'mail' => __('Email', 'tempora-sole'), 'url' => __('My contact page', 'tempora-sole')]);
    echo '<div class="tp-grid tp-gap tp-contact"><div class="tp-field"><label for="tp-h-to"><span data-for="whatsapp">' . esc_html__('Number with country code', 'tempora-sole') . '</span><span data-for="mail">' . esc_html__('Your email address', 'tempora-sole') . '</span><span data-for="url">' . esc_html__('Address of the page', 'tempora-sole') . '</span></label><input type="text" id="tp-h-to" name="tempora_hours[to]" maxlength="200" value="' . esc_attr($hours['to']) . '" data-whatsapp="+34 600 000 000" data-mail="hello@example.com" data-url="/contact/" /></div>';
    echo '<div class="tp-field" data-not="url"><label for="tp-h-message">' . esc_html__('Message already written, if you want one', 'tempora-sole') . '</label><input type="text" id="tp-h-message" name="tempora_hours[message]" maxlength="200" value="' . esc_attr($hours['message']) . '" placeholder="' . esc_attr__('Hello, I would like to ask about…', 'tempora-sole') . '" /></div>';
    echo '<div class="tp-field"><label for="tp-h-note">' . esc_html__('What to say when you are closed', 'tempora-sole') . '</label><input type="text" id="tp-h-note" name="tempora_hours[note]" maxlength="200" value="' . esc_attr($hours['note']) . '" /></div></div><p class="tp-help tp-contact">' . esc_html__('Anyone who visits your site will be able to see the number or the email address.', 'tempora-sole') . '</p></div>';

    echo '<div class="tp-box"><h2>' . esc_html__('Where it appears', 'tempora-sole') . '</h2>';
    $pills('place', ['left' => __('Bottom left', 'tempora-sole'), 'right' => __('Bottom right', 'tempora-sole'), 'none' => __('Only where I put it', 'tempora-sole')]);
    /* translators: %s: shortcode */
    echo '<p class="tp-help">' . wp_kses(sprintf(__('To show it in full on a page, such as your contact page, write %s in it.', 'tempora-sole'), '<code>[tempora_hours]</code>'), ['code' => []]) . '</p><div class="tp-field tp-gap"><label for="tp-h-color">' . esc_html__('Button color', 'tempora-sole') . '</label><input type="color" id="tp-h-color" name="tempora_hours[color]" value="' . esc_attr($hours['color']) . '" /></div></div></div>';

    echo '<aside class="tp-box tp-hours-now"><h2>' . esc_html__('How it looks now', 'tempora-sole') . '</h2>';
    if ($draft || (array_filter($hours['week']) === [] && $hours['special'] === [])) {
        echo '<p class="tp-help">' . esc_html__('Save your opening hours and you will see them here.', 'tempora-sole') . '</p>';
    } else {
        echo tempora_hours_html($settings, false); // phpcs:ignore -- cada dato se escapa al montarlo
        echo '<p class="tp-help">' . esc_html__('This is what you last saved.', 'tempora-sole') . ($hours['on'] ? '' : ' <strong>' . esc_html__('It is off: it does not appear on the site.', 'tempora-sole') . '</strong>') . '</p>';
    }
    echo '</aside></div>';
}

/** @return array<string, mixed> lo enviado, limpio */
function tempora_hours_from_post(): array
{
    // phpcs:disable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput -- The nonce is checked before calling; every field is cleaned here.
    $raw = is_array($_POST['tempora_hours'] ?? null) ? map_deep(wp_unslash($_POST['tempora_hours']), static fn (mixed $v): string => sanitize_text_field((string) $v)) : [];
    $url = is_string($_POST['tempora_hours']['to'] ?? null) ? tempora_clean_url(wp_unslash($_POST['tempora_hours']['to'])) : '';
    // phpcs:enable
    if (($raw['via'] ?? '') === 'url') {
        $raw['to'] = $url;
    }

    return Hours::normalize($raw);
}
