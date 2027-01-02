<?php

declare(strict_types=1);

namespace Tempora\Site;

/**
 * Avisos que salen a la vez. Dos carteles el mismo día se leen como uno repetido;
 * dos efectos iguales a la vez, como uno solo más cargado.
 */
final class Overlaps
{
    /** Las clases de calendario que son de una tradición: religiones, culturas y pueblos. */
    private const TRADITIONS = ['religious', 'culture', 'people'];

    /**
     * @param list<array{id:string,title:string,kind:string,pack:string,class:string,spans:list<array{0:int,1:int}>}> $items
     *        kind: «show» para lo que el visitante lee (barras, tarjetas, ventanas), «effect:<tipo>» para los efectos.
     *        spans: [inicio, fin] en segundos, ambos incluidos.
     *
     * @return list<array{a:string,b:string,start:int,end:int,same:bool,traditions:bool}>
     */
    public static function find(array $items): array
    {
        $found = [];
        $count = count($items);
        for ($i = 0; $i < $count; $i++) {
            for ($j = $i + 1; $j < $count; $j++) {
                $a = $items[$i];
                $b = $items[$j];
                if ($a['kind'] !== $b['kind']) {
                    continue;
                }
                foreach ($a['spans'] as [$aStart, $aEnd]) {
                    foreach ($b['spans'] as [$bStart, $bEnd]) {
                        $start = max($aStart, $bStart);
                        $end = min($aEnd, $bEnd);
                        if ($start > $end) {
                            continue;
                        }
                        $traditions = $a['pack'] !== '' && $b['pack'] !== '' && $a['pack'] !== $b['pack']
                            && in_array($a['class'], self::TRADITIONS, true) && in_array($b['class'], self::TRADITIONS, true);
                        $found[] = [
                            'a' => $a['id'],
                            'b' => $b['id'],
                            'start' => $start,
                            'end' => $end,
                            // Dos religiones que caen juntas no son un aviso repetido: son dos.
                            'same' => !$traditions && self::same($aStart, $aEnd, $bStart, $bEnd),
                            'traditions' => $traditions,
                        ];
                        continue 3;
                    }
                }
            }
        }
        usort($found, static fn (array $x, array $y): int => [$x['start'], $x['a']] <=> [$y['start'], $y['a']]);

        return $found;
    }

    /** Casi las mismas fechas: comparten al menos la mitad de los días del más largo. */
    private static function same(int $aStart, int $aEnd, int $bStart, int $bEnd): bool
    {
        $shared = min($aEnd, $bEnd) - max($aStart, $bStart) + 1;
        $longer = max($aEnd - $aStart, $bEnd - $bStart) + 1;

        return $shared * 2 >= $longer;
    }
}
