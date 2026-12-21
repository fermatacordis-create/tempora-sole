<?php

declare(strict_types=1);

namespace Tempora\Site;

/** Convierte una plantilla del asistente en líneas de la agenda. Las plantillas están en includes/templates.php. */
final class Templates
{
    /** Se cambia por el día siguiente al último: «Volvemos el 1 de septiembre». */
    public const BACK = '{back}';

    /** Se cambian por los del descuento o cupón de la misma plantilla. */
    public const CODE = '{code}';
    public const AMOUNT = '{discount}';

    /** Para cuántas compras es la oferta y cuántas quedan. Solo dentro de una campaña. */
    public const FIRST = '{orders}';
    public const LEFT = '{left}';

    /**
     * @param array<string, mixed> $template
     * @param array<string, mixed> $input lo que el administrador ha dejado en el asistente; sin «p», todas las piezas
     * @param callable(\DateTimeImmutable): string $day cómo se escribe un día
     * @param list<string> $live lo que no se cambia ahora, sino al enseñarlo
     * @param null|callable(array<string, mixed>): string $amount cómo se escribe un descuento
     * @return list<array<string, mixed>> líneas normalizadas, sin comprobar
     */
    public static function rows(string $id, array $template, array $input, bool $on, callable $day, array $live = [], ?callable $amount = null): array
    {
        $get = static fn (array $from, string $key, string $default = ''): string => is_scalar($from[$key] ?? null) ? trim((string) $from[$key]) : $default;
        $amount ??= static fn (array $row): string => $row['amount'] . ($row['unit'] === 'percent' ? '%' : '');
        $own = is_array($template['dates'] ?? null);
        $to = $own ? \DateTimeImmutable::createFromFormat('!Y-m-d', $get($input, 'to', $template['dates'][1]), new \DateTimeZone('UTC')) : false;
        $back = $to === false ? '' : $day($to->modify('+1 day'));
        $products = is_array($input['products'] ?? null) ? $input['products'] : [];
        $rows = [];
        $tokens = [self::BACK => $back];
        foreach ($template['pieces'] as $key => $piece) {
            if (isset($piece['amount'])) {
                $edited = is_array($input['p'][$key] ?? null) ? $input['p'][$key] : [];
                $row = Agenda::normalize(['amount' => $get($edited, 'amount', $piece['amount']), 'code' => $get($edited, 'code', $piece['code'] ?? '')] + $piece);
                $tokens += [self::CODE => $row['code'], self::AMOUNT => $amount($row), self::FIRST => $get($edited, 'max', $row['max'])];
                $tokens += [self::LEFT => $tokens[self::FIRST]];
            }
        }
        $tokens = self::both(array_diff_key($tokens, array_flip($live)));

        foreach ($template['pieces'] as $key => $piece) {
            $edited = $input['p'][$key] ?? null;
            if ((is_array($input['p'] ?? null) && (!is_array($edited) || empty($edited['on'])))
                || (!isset($input['p']) && !empty($piece['off']))) {
                continue;
            }
            $edited = is_array($edited) ? $edited : [];

            $row = Agenda::normalize([
                'on' => $on ? '1' : '',
                'tpl' => $id . ':' . $key,
                'from' => $own ? $get($input, 'from', $template['dates'][0]) : '',
                'to' => $own ? $get($input, 'to', $template['dates'][1]) : '',
                'yearly' => $own && $get($input, 'yearly') !== '' ? '1' : '',
                'color' => $get($input, 'color', $template['color']),
            ] + $piece);

            if ($row['what'] === 'label') {
                $row = Agenda::normalize(['tag' => $get($edited, 'tag', $row['tag']), 'tagcolor' => $row['color'], 'products' => $products] + $row);
            } elseif (Agenda::isCommerce($row)) {
                $row = Agenda::normalize(['products' => $products, 'amount' => $get($edited, 'amount', $row['amount']), 'code' => $get($edited, 'code', $row['code']), 'max' => $get($edited, 'max', $row['max']), 'each' => $get($edited, 'each', $row['each'])] + $row);
            } elseif (Agenda::isPage($row)) {
                $row = Agenda::normalize(['page' => $get($edited, 'page'), 'outcolor' => $row['color']] + $row);
            } elseif (!Agenda::isEffect($row)) {
                $row['text'] = strtr($get($edited, 'text', $row['text']), $tokens);
                $row['detail'] = strtr($get($edited, 'detail', $row['detail']), $tokens);
                $row['url'] = $get($input, 'url');
            }
            $rows[] = $row;
        }

        return $rows;
    }

    /** Las mismas llaves en español: se pueden escribir en los dos idiomas. */
    private const SPANISH = ['{vuelta}' => self::BACK, '{codigo}' => self::CODE, '{descuento}' => self::AMOUNT, '{compras}' => self::FIRST, '{quedan}' => self::LEFT];

    public static function canon(string $text): string
    {
        return strtr($text, self::SPANISH);
    }

    /**
     * @param array<string, string> $tokens
     * @return array<string, string> con su nombre en los dos idiomas
     */
    public static function both(array $tokens): array
    {
        foreach (self::SPANISH as $spanish => $token) {
            if (isset($tokens[$token])) {
                $tokens[$spanish] = $tokens[$token];
            }
        }

        return $tokens;
    }

    /**
     * Junta en una campaña lo que sale de una plantilla: las fechas son las de la primera línea.
     *
     * @param list<array<string, mixed>> $rows
     * @return array{0:array<string, mixed>,1:list<array<string, mixed>>}
     */
    public static function campaign(string $name, array $rows, bool $on): array
    {
        $campaign = Agenda::campaign(['id' => '', 'name' => $name, 'on' => $on] + $rows[0]);
        foreach ($rows as $i => $row) {
            $same = Agenda::follow(['own' => false] + $row, $campaign);
            $rows[$i] = ['camp' => $campaign['id'], 'on' => true, 'own' => $same != ['own' => false] + $row] + $row;
        }

        return [$campaign, $rows];
    }

    /**
     * Plantillas que ya están en la agenda.
     *
     * @param list<array<string, mixed>> $agenda
     * @return list<string>
     */
    public static function used(array $agenda): array
    {
        return array_values(array_unique(array_filter(array_map(
            static fn (array $row): string => strstr($row['tpl'], ':', true) ?: '',
            $agenda
        ))));
    }
}
