<?php

declare(strict_types=1);

namespace Tempora\Adapters\WordPress;

/** Convierte una plantilla del asistente en líneas de la agenda. Las plantillas están en includes/templates.php. */
final class Templates
{
    /** Se cambia por el día siguiente al último: «Volvemos el 1 de septiembre». */
    public const BACK = '{vuelta}';

    /**
     * @param array<string, mixed> $template
     * @param array<string, mixed> $input lo que el administrador ha dejado en el asistente; sin «p», todas las piezas
     * @param callable(\DateTimeImmutable): string $day cómo se escribe un día
     * @return list<array<string, mixed>> líneas normalizadas, sin comprobar
     */
    public static function rows(string $id, array $template, array $input, bool $on, callable $day): array
    {
        $get = static fn (array $from, string $key, string $default = ''): string => is_scalar($from[$key] ?? null) ? trim((string) $from[$key]) : $default;
        $own = is_array($template['dates'] ?? null);
        $to = $own ? \DateTimeImmutable::createFromFormat('!Y-m-d', $get($input, 'to', $template['dates'][1]), new \DateTimeZone('UTC')) : false;
        $back = $to === false ? '' : $day($to->modify('+1 day'));
        $rows = [];

        foreach ($template['pieces'] as $key => $piece) {
            $edited = $input['p'][$key] ?? null;
            if (is_array($input['p'] ?? null) && (!is_array($edited) || empty($edited['on']))) {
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

            if (!Agenda::isEffect($row)) {
                $row['text'] = str_replace(self::BACK, $back, $get($edited, 'text', $row['text']));
                $row['detail'] = str_replace(self::BACK, $back, $get($edited, 'detail', $row['detail']));
                $row['url'] = $get($input, 'url');
            }
            $rows[] = $row;
        }

        return $rows;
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
