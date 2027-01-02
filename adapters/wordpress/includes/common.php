<?php

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

/** Cómo se escribe una fecha en cada idioma. Lo que no es uno de estos nombres ya es un formato. */
function tempora_format(string $name): string
{
    return match ($name) {
        /* translators: date format with day and month, see https://www.php.net/date */
        'day' => _x('F j', 'date format', 'tempora-sole'),
        /* translators: date format with day, month and year, see https://www.php.net/date */
        'date' => _x('F j, Y', 'date format', 'tempora-sole'),
        /* translators: date format with weekday, day and month, see https://www.php.net/date */
        'today' => _x('l, F j', 'date format', 'tempora-sole'),
        /* translators: short date format with day and month, see https://www.php.net/date */
        'short' => _x('M j', 'date format', 'tempora-sole'),
        /* translators: short date format with day, month and year, see https://www.php.net/date */
        'full' => _x('M j, Y', 'date format', 'tempora-sole'),
        default => $name,
    };
}

/** «10%» o «10 %», según el idioma. */
function tempora_percent(string $amount): string
{
    /* translators: %s: number. Keep the double percent sign: it prints one. */
    return sprintf(_x('%s%%', 'percentage', 'tempora-sole'), $amount);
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

function tempora_packs(): \Tempora\Site\PackLoader
{
    return new \Tempora\Site\PackLoader(TEMPORA_ROOT . '/packs');
}

/** @param ?string $liturgy región del calendario católico; sin ella, la de los ajustes */
function tempora_runtime(?string $liturgy = null): \Tempora\Site\SiteRuntime
{
    $authority = \Tempora\Authority\AuthorityProviders::fromDirectory(TEMPORA_ROOT . '/data/authority');
    // El calendario litúrgico se calcula con la diócesis o el país elegido; solo si algún paquete lo pide.
    \Tempora\Liturgy\LiturgyAuthority::register($authority, $liturgy ?? (string) (tempora_get_settings()['liturgy'] ?? 'general'), TEMPORA_ROOT . '/data/liturgy/roman.json');

    return new \Tempora\Site\SiteRuntime(
        tempora_packs(),
        new \Tempora\Resolver\Resolver(new \Tempora\Rules\RuleEngine(), $authority)
    );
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

/**
 * El guiño oculto: lo que dice quien se asoma. El año lo pone el navegador, porque la página puede venir de una caché.
 *
 * @return array{src:string,say:list<string>,dusk:string,year:string}
 */
function tempora_egg(): array
{
    return ['src' => add_query_arg('ver', TEMPORA_VERSION, tempora_asset('egg.js')), 'say' => [
        __('Sorry, wrong century.', 'tempora-sole'),
        /* translators: %s: current year. Said by a time traveller. */
        __('Is it %s already? How time flies.', 'tempora-sole'),
        __('Don’t mind me, I only came to check the time.', 'tempora-sole'),
        __('I come from tomorrow. It goes well.', 'tempora-sole'),
        __('I have been counting for a hundred years. About time someone looked at me.', 'tempora-sole'),
        __('Chronos slips away. Kairos only shows up if you are paying attention.', 'tempora-sole'),
        __('The future is still being woven.', 'tempora-sole'),
    ],
        /* translators: said by a time traveller at dusk */
        'dusk' => __('At this hour, even dates get lost.', 'tempora-sole'),
        'year' => __('Happy New Year!', 'tempora-sole'),
    ];
}

/** Las frases que la web puede decir, y el botón para que se calle. */
function tempora_say(string $kind, array $lines): void
{
    $lines['hush'] = __('Do not disturb', 'tempora-sole');
    wp_enqueue_script('tempora-aside', tempora_asset('aside.js'), [], TEMPORA_VERSION, ['in_footer' => true, 'strategy' => 'defer']);
    wp_add_inline_script('tempora-aside', '(window.TemporaAside=window.TemporaAside||{}).' . $kind . '=' . wp_json_encode($lines) . ';', 'before');
    add_action('wp_footer', static function () use ($kind, $lines): void {
        echo '<div class="tempora-lines" hidden data-nosnippet>';
        foreach (tempora_texts($lines, $kind) as $key => $text) {
            echo '<span data-k="' . esc_attr($key) . '">' . esc_html($text) . '</span>';
        }
        echo "</div>\n";
    }, 5);
}

/**
 * The same comments as hidden page text, each with its place in the list. Translation plugins translate
 * the text of the page but not the data inside scripts, so aside.js reads these first.
 *
 * @return array<string,string>
 */
function tempora_texts(array $lines, string $path): array
{
    $texts = [];
    foreach ($lines as $key => $value) {
        if (is_array($value)) {
            $texts += tempora_texts($value, "$path.$key");
        } elseif (is_string($value) && $key !== 'stock') {
            $texts["$path.$key"] = $value;
        }
    }

    return $texts;
}

/** Con qué palabras habla la web: las suyas o las de los santos y doctores de la Iglesia. @return array<string, string> */
function tempora_voices(): array
{
    return [
        '' => __('Its own, with a touch of humour', 'tempora-sole'),
        'saints' => __('Saints and Doctors of the Church', 'tempora-sole'),
    ];
}

/** La voz elegida en los ajustes; '' es la de Tempora. */
function tempora_voice(): string
{
    $voice = (string) (tempora_get_settings()['words'] ?? '');

    return isset(tempora_voices()[$voice]) ? $voice : '';
}

/**
 * Las citas de una voz para un momento, en el idioma del sitio. Cada una lleva su autor y su fuente.
 * Momentos: any, night, weekend, stay1, stay2, stay3, lost (ver data/voices/).
 *
 * @return list<array{text: string, author: string, source: string}>
 */
function tempora_voice_quotes(string $voice, string $when): array
{
    static $data = [];
    if ($voice === '' || !isset(tempora_voices()[$voice])) {
        return [];
    }
    $data[$voice] ??= json_decode((string) file_get_contents(TEMPORA_ROOT . '/data/voices/' . $voice . '.json'), true) ?: [];
    $lang = str_starts_with(get_locale(), 'es') ? 'es' : 'en';
    $out = [];
    foreach ($data[$voice]['lines'] ?? [] as $line) {
        if (in_array($when, $line['when'] ?? [], true)) {
            $out[] = ['text' => (string) $line['text'][$lang], 'author' => (string) $line['author'][$lang], 'source' => (string) $line['source'][$lang]];
        }
    }

    return $out;
}

/** La cita entre comillas y su autor, como se dice en voz alta. */
function tempora_quote(array $quote): string
{
    /* translators: 1: a quotation, 2: its author, such as “Saint Augustine”. Use the quotation marks of your language. */
    return sprintf(__('“%1$s” %2$s', 'tempora-sole'), $quote['text'], $quote['author']);
}

/**
 * Lo que celebra la Iglesia hoy y los dos días siguientes, con el calendario católico de los ajustes.
 * Tres días, porque una caché puede guardar la página; el navegador dice cuál es hoy.
 * Solo solemnidades, fiestas, memorias, domingos y días grandes: no las ferias ni las memorias libres.
 *
 * @return array<string, string> Y-m-d => texto
 */
function tempora_voice_days(\DateTimeImmutable $now): array
{
    $region = (string) (tempora_get_settings()['liturgy'] ?? 'general');
    $lang = str_starts_with(get_locale(), 'es') ? 'es' : 'en';
    $key = 'tempora_days_' . md5($now->format('Y-m-d') . $region . $lang . (defined('TEMPORA_VERSION') ? TEMPORA_VERSION : ''));
    $cached = function_exists('get_transient') ? get_transient($key) : false;
    if (is_array($cached)) {
        return $cached;
    }

    $calendar = \Tempora\Liturgy\RomanCalendar::fromFile(TEMPORA_ROOT . '/data/liturgy/roman.json');
    $region = isset($calendar->regions()[$region]) ? $region : 'general';
    $years = [];
    $out = [];
    for ($i = 0; $i < 3; $i++) {
        $day = $now->modify("+$i days");
        $year = (int) $day->format('Y');
        $years[$year] ??= $calendar->year($year, $region, $lang);
        $first = $years[$year][$day->format('Y-m-d')][0] ?? null;
        if ($first !== null && (in_array($first['rank'], ['S', 'F', 'M'], true) || $first['level'] <= 60)) {
            /* translators: %s: name of a liturgical celebration, such as “Saint Anthony, abbot” */
            $out[$day->format('Y-m-d')] = sprintf(__('Today the Church celebrates: %s.', 'tempora-sole'), $first['title']);
        }
    }
    if (function_exists('set_transient')) {
        set_transient($key, $out, 86400);
    }

    return $out;
}
