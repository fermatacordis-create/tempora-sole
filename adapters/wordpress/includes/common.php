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
