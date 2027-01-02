<?php

declare(strict_types=1);

namespace Tempora\Site;

use Tempora\Actions\ActionMessage;
use Tempora\Rules\OffsetDaysRule;
use Tempora\Rules\Rule;
use Tempora\Rules\RuleFactory;
use Tempora\Rules\SpanRule;

/**
 * Lo que el administrador programa sin JSON: qué pasa, desde cuándo y hasta cuándo.
 * Los textos viven aquí, en el adaptador; al bus solo llega el event_id.
 */
final class Agenda
{
    public const MICRO_MS = 3000;
    private const MAX_DAYS = 365;
    private const MAX_MARGIN = 90;
    private const DATES = ['when', 'from', 'to', 'yearly'];
    /** Por encima, casi siempre es un error al teclear. */
    private const MAX_PERCENT = 90;

    /**
     * Las líneas como funcionan: apagar una campaña apaga lo que lleva dentro.
     *
     * @return list<array<string, mixed>>
     */
    public static function rows(array $settings): array
    {
        // El código sale de la campaña y no de la clave: PHP vuelve número una clave que es todo cifras, y entonces no se apagaba.
        $off = array_column(array_filter(self::campaigns($settings), static fn (array $campaign): bool => !$campaign['on']), 'id');

        return array_map(
            static fn (array $row): array => ['on' => $row['on'] && !in_array($row['camp'], $off, true)] + $row,
            self::plain($settings)
        );
    }

    /**
     * Las líneas como se guardaron, para editarlas.
     *
     * @return list<array<string, mixed>>
     */
    public static function plain(array $settings): array
    {
        $rows = is_array($settings['agenda'] ?? null) ? $settings['agenda'] : [];

        return array_map(self::normalize(...), array_values(array_filter($rows, 'is_array')));
    }

    /** @return array<string, array<string, mixed>> por id */
    public static function campaigns(array $settings): array
    {
        $found = [];
        foreach (is_array($settings['campaigns'] ?? null) ? $settings['campaigns'] : [] as $campaign) {
            if (is_array($campaign)) {
                $campaign = self::campaign($campaign);
                $found[$campaign['id']] = $campaign;
            }
        }

        return $found;
    }

    /** Una campaña es un nombre y unas fechas. Lo que hace son sus líneas, en el orden en que están. */
    public static function campaign(array $data): array
    {
        return ['name' => is_scalar($data['name'] ?? null) ? trim((string) $data['name']) : '']
            + array_intersect_key(self::normalize($data), array_flip(['id', 'on', ...self::DATES]));
    }

    /** Pone a una línea las fechas de su campaña, salvo que tenga otras. */
    public static function follow(array $row, array $campaign): array
    {
        return $row['own'] ? $row : array_intersect_key($campaign, array_flip(self::DATES)) + $row;
    }

    public static function normalize(array $row): array
    {
        $text = static fn (string $key): string => is_scalar($row[$key] ?? null) ? trim((string) $row[$key]) : '';
        $days = static fn (string $key): int => max(0, min(self::MAX_MARGIN, (int) $text($key)));
        $what = $text('what');

        return [
            'id' => preg_match('/^[a-f0-9]{8}$/D', $text('id')) === 1 ? $text('id') : bin2hex(random_bytes(4)),
            'on' => !empty($row['on']),
            // Plantilla y pieza del asistente de la que salió.
            'tpl' => preg_match('/^[a-z0-9-]+:[a-z0-9-]+$/D', $text('tpl')) === 1 ? $text('tpl') : '',
            'what' => in_array($what, [...ActionConsumer::CONTENT, ...ActionConsumer::EFFECTS, ...ActionConsumer::COMMERCE, ...ActionConsumer::PAGES], true) ? $what : 'banner',
            // Campaña a la que pertenece y si, dentro de ella, tiene sus propias fechas.
            'camp' => preg_match('/^[a-f0-9]{8}$/D', $text('camp')) === 1 ? $text('camp') : '',
            'own' => !empty($row['own']),
            'when' => $text('when'),
            'from' => $text('from'),
            'to' => $text('to'),
            'yearly' => !empty($row['yearly']),
            'before' => $days('before'),
            'after' => $days('after'),
            // Cae unos días antes (negativo) o después de su fecha: «la oferta del lunes antes del Black Friday».
            'shift' => max(-self::MAX_MARGIN, min(self::MAX_MARGIN, (int) $text('shift'))),
            'mode' => $text('mode') === 'micro' ? 'micro' : 'persistent',
            'text' => $text('text'),
            'detail' => $text('detail'),
            'url' => $text('url'),
            'link' => $text('link'),
            // Esos días el comercio está cerrado. Los cierres del asistente lo están de serie.
            'shut' => isset($row['shut']) ? !empty($row['shut']) : preg_match('/^(closed-[a-z-]+|holidays|public-holidays-[a-z]+):/', $text('tpl')) === 1,
            'look' => $text('look') === 'card' ? 'card' : 'bar',
            // Página que se abre y se cierra; fuera de sus fechas, un mensaje u otra dirección.
            'page' => max(0, (int) $text('page')),
            'home' => !empty($row['home']),
            'out' => $text('out') === 'url' ? 'url' : 'message',
            'goto' => $text('goto'),
            'soon' => $text('soon'),
            'ended' => $text('ended'),
            // Mientras no abre, una obra en marcha.
            'works' => !empty($row['works']),
            'outcolor' => self::color($text('outcolor')),
            'amount' => self::decimal($text('amount')),
            'unit' => $what === 'coupon' && $text('unit') === 'fixed' ? 'fixed' : 'percent',
            'code' => $text('code'),
            'min' => self::decimal($text('min')),
            // Usos en total y por cliente; vacío, sin límite.
            'max' => self::count($text('max')),
            'each' => self::count($text('each')),
            'nosale' => !empty($row['nosale']),
            'cats' => self::ids($row['cats'] ?? null),
            'products' => self::ids($row['products'] ?? null),
            // Enseñar cuántas compras quedan.
            'show' => !empty($row['show']),
            // Precio de lanzamiento: se enseña sin tachar el de después.
            'launch' => !empty($row['launch']),
            // Etiqueta sobre la foto del producto.
            'tag' => $text('tag'),
            'tagcolor' => self::color($text('tagcolor')),
            'color' => self::color($text('color')),
            // Solo para quien tiene el navegador en estos idiomas; vacío, para todos. Lo decide el navegador.
            'langs' => self::langs($row['langs'] ?? null),
            // Si coincide con otros avisos y la web enseña uno cada vez: primero, normal o último.
            'prio' => in_array($text('prio'), ['high', 'low'], true) ? $text('prio') : 'normal',
        ];
    }

    /** Idiomas que se pueden elegir, con su nombre en su propia lengua. */
    public const LANGUAGES = [
        'es' => 'Español', 'en' => 'English', 'fr' => 'Français', 'de' => 'Deutsch', 'it' => 'Italiano', 'pt' => 'Português',
        'ca' => 'Català', 'eu' => 'Euskara', 'gl' => 'Galego', 'nl' => 'Nederlands', 'sv' => 'Svenska', 'da' => 'Dansk',
        'no' => 'Norsk', 'fi' => 'Suomi', 'pl' => 'Polski', 'cs' => 'Čeština', 'hu' => 'Magyar', 'ro' => 'Română',
        'el' => 'Ελληνικά', 'ru' => 'Русский', 'uk' => 'Українська', 'tr' => 'Türkçe', 'ar' => 'العربية', 'he' => 'עברית',
        'fa' => 'فارسی', 'hi' => 'हिन्दी', 'bn' => 'বাংলা', 'ur' => 'اردو', 'zh' => '中文', 'ja' => '日本語',
        'ko' => '한국어', 'vi' => 'Tiếng Việt', 'th' => 'ไทย', 'id' => 'Bahasa Indonesia', 'ms' => 'Bahasa Melayu',
    ];

    /** @return list<string> códigos conocidos, sin repetir */
    public static function langs(mixed $value): array
    {
        $list = is_array($value) ? $value : preg_split('/[\s,]+/', is_scalar($value) ? (string) $value : '');
        $out = [];
        foreach ((array) $list as $code) {
            $code = is_scalar($code) ? strtolower(trim((string) $code)) : '';
            if (isset(self::LANGUAGES[$code])) {
                $out[$code] = $code;
            }
        }

        return array_values($out);
    }

    /**
     * Hueco que las plantillas dejan para que lo escriba el administrador: «[escribe la oferta…]».
     * Mientras quede uno, esa línea no sale en la web: nunca se enseña un texto a medias.
     */
    public const BLANK = '/\[[^\]]*…[^\]]*\]/u';

    public static function unfinished(array $row): bool
    {
        return in_array($row['what'], ActionConsumer::CONTENT, true) && preg_match(self::BLANK, $row['text'] . ' ' . $row['detail']) === 1;
    }

    public static function isEffect(array $row): bool
    {
        return in_array($row['what'], ActionConsumer::EFFECTS, true);
    }

    public static function isCommerce(array $row): bool
    {
        return in_array($row['what'], ActionConsumer::COMMERCE, true);
    }

    public static function isPage(array $row): bool
    {
        return in_array($row['what'], ActionConsumer::PAGES, true);
    }

    public static function isBlank(array $row): bool
    {
        return $row['when'] . $row['from'] . $row['to'] . $row['text'] . $row['detail'] . $row['url'] . $row['amount'] . $row['code'] . $row['tag'] . ($row['page'] ?: '') . implode(',', $row['products']) === '';
    }

    /** @return list<string> */
    public static function dateErrors(array $row): array
    {
        $from = self::date($row['from']);
        $to = self::date($row['to']);

        return match (true) {
            $row['when'] !== '' => [],
            $from === null || $to === null => ['agenda_dates'],
            $to < $from => ['agenda_order'],
            $from->diff($to)->days >= self::MAX_DAYS => ['agenda_long'],
            default => [],
        };
    }

    /** @return list<string> códigos de error; vacío si se puede guardar */
    public static function errors(array $row): array
    {
        $errors = self::dateErrors($row);

        if (self::isPage($row)) {
            if ($row['page'] === 0) {
                $errors[] = 'agenda_page';
            }
            if ($row['out'] === 'url' && !self::isAddress($row['goto'])) {
                $errors[] = 'agenda_goto';
            }
        } elseif (in_array($row['what'], ['label', 'presale'], true)) {
            if ($row['what'] === 'label' && $row['tag'] === '') {
                $errors[] = 'agenda_tag';
            }
            if ($row['products'] === [] && $row['cats'] === []) {
                $errors[] = 'agenda_products';
            }
        } elseif (self::isCommerce($row)) {
            $amount = (float) $row['amount'];
            if ($amount <= 0 || ($row['unit'] === 'percent' && $amount > self::MAX_PERCENT)) {
                $errors[] = 'agenda_amount';
            }
            if ($row['what'] === 'coupon' && preg_match('/^[\p{L}\p{N}_-]{3,30}$/uD', $row['code']) !== 1) {
                $errors[] = 'agenda_code';
            }
        } elseif (!self::isEffect($row)) {
            if ($row['text'] === '') {
                $errors[] = 'agenda_text';
            }
            if ($row['url'] !== '' && !self::isAddress($row['url'])) {
                $errors[] = 'agenda_url';
            }
        }

        return $errors;
    }

    public static function eventId(array $row): string
    {
        return 'agenda-' . $row['id'];
    }

    /** Con qué se cuentan los usos de un cupón: si se repite cada año, cada vez empieza de cero. */
    public static function useKey(array $row, ?\DateTimeImmutable $start): string
    {
        return $row['id'] . ':' . ($start !== null && ($row['when'] !== '' || $row['yearly']) ? $start->format('Y') : '0');
    }

    public static function message(array $row): ActionMessage
    {
        $micro = self::isEffect($row) && $row['mode'] === 'micro';
        $action = match (true) {
            self::isEffect($row) => 'effect.' . $row['what'],
            self::isCommerce($row) => 'commerce.' . $row['what'],
            self::isPage($row) => 'page.open',
            default => 'content.' . $row['what'],
        };

        return new ActionMessage(
            self::eventId($row),
            $action,
            $micro ? 'micro' : 'persistent',
            $micro ? self::MICRO_MS : 0,
            []
        );
    }

    /** @param array<string, Rule> $registry eventos de los calendarios marcados */
    public static function rule(array $row, array $registry): ?Rule
    {
        if ($row['when'] !== '') {
            $event = $registry[$row['when']] ?? null;
            if ($event !== null && $row['shift'] !== 0) {
                $event = new OffsetDaysRule($event, $row['shift']);
            }

            return match (true) {
                $event === null => null,
                // La cuenta atrás acaba cuando empieza el evento.
                $row['what'] === 'countdown' => new SpanRule($event, max(1, $row['before']), 0, true),
                $row['before'] + $row['after'] > 0 => new SpanRule($event, $row['before'], $row['after'], false),
                default => $event,
            };
        }

        $from = self::date($row['from']);
        $to = self::date($row['to']);
        if ($from === null || $to === null || $to < $from) {
            return null;
        }

        return RuleFactory::fromArray($row['yearly']
            ? ['type' => 'period', 'from' => self::yearly($from, 1), 'to' => self::yearly($to, -1)]
            : ['type' => 'once', 'start' => $row['from'] . ' 00:00:00', 'end' => $row['to'] . ' 23:59:59']);
    }

    /** El 29 de febrero no existe todos los años: se empieza el 1 de marzo o se acaba el último de febrero. */
    private static function yearly(\DateTimeImmutable $date, int $side): array
    {
        if ($date->format('m-d') !== '02-29') {
            return ['type' => 'fixed', 'month' => (int) $date->format('n'), 'day' => (int) $date->format('j')];
        }

        return [
            'type' => 'relative', 'relative' => 'offset_days', 'offset_days' => $side,
            'base' => $side > 0 ? ['type' => 'fixed', 'month' => 2, 'day' => 28] : ['type' => 'fixed', 'month' => 3, 'day' => 1],
        ];
    }

    private static function isAddress(string $url): bool
    {
        return preg_match('#^(https?://[^\s/]|/(?!/))\S*$#iD', $url) === 1;
    }

    private static function color(string $value): string
    {
        return preg_match('/^#[0-9a-f]{6}$/iD', $value) === 1 ? strtolower($value) : '#14213d';
    }

    /** «12,50» -> «12.5». Lo que no es un número queda vacío. */
    private static function decimal(string $value): string
    {
        $value = str_replace(',', '.', $value);

        return preg_match('/^\d{1,6}(\.\d{1,2})?$/D', $value) === 1 ? (string) (float) $value : '';
    }

    /** @return list<int> */
    private static function ids(mixed $list): array
    {
        return array_values(array_unique(array_filter(array_map(
            static fn (mixed $id): int => is_scalar($id) ? max(0, (int) $id) : 0,
            is_array($list) ? $list : []
        ))));
    }

    private static function count(string $value): string
    {
        return preg_match('/^\d{1,7}$/D', $value) === 1 && (int) $value > 0 ? (string) (int) $value : '';
    }

    private static function date(string $value): ?\DateTimeImmutable
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value, new \DateTimeZone('UTC'));

        return $date !== false && $date->format('Y-m-d') === $value ? $date : null;
    }
}
