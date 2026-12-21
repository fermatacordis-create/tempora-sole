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

function tempora_packs(): \Tempora\Site\PackLoader
{
    return new \Tempora\Site\PackLoader(TEMPORA_ROOT . '/packs');
}

function tempora_runtime(): \Tempora\Site\SiteRuntime
{
    return new \Tempora\Site\SiteRuntime(
        tempora_packs(),
        new \Tempora\Resolver\Resolver(
            new \Tempora\Rules\RuleEngine(),
            \Tempora\Authority\AuthorityProviders::fromDirectory(TEMPORA_ROOT . '/data/authority')
        )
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
        __('Sorry, wrong century.', 'tempora'),
        /* translators: %s: current year. Said by a time traveller. */
        __('Is it %s already? How time flies.', 'tempora'),
        __('Don’t mind me, I only came to check the time.', 'tempora'),
        __('I come from tomorrow. It goes well.', 'tempora'),
        __('I have been counting for a hundred years. About time someone looked at me.', 'tempora'),
        __('Chronos slips away. Kairos only shows up if you are paying attention.', 'tempora'),
        __('The future is still being woven.', 'tempora'),
    ],
        /* translators: said by a time traveller at dusk */
        'dusk' => __('At this hour, even dates get lost.', 'tempora'),
        'year' => __('Happy New Year!', 'tempora'),
    ];
}

/** Las frases que la web puede decir, y el botón para que se calle. */
function tempora_say(string $kind, array $lines): void
{
    $lines['hush'] = __('Do not disturb', 'tempora');
    wp_enqueue_script('tempora-aside', tempora_asset('aside.js'), [], TEMPORA_VERSION, ['in_footer' => true, 'strategy' => 'defer']);
    wp_add_inline_script('tempora-aside', '(window.TemporaAside=window.TemporaAside||{}).' . $kind . '=' . wp_json_encode($lines) . ';', 'before');
}
