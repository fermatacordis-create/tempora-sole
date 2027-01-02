<?php

declare(strict_types=1);

/**
 * Rehace los paquetes del calendario litúrgico romano a partir de data/liturgy/roman.json:
 * uno por región (general, Europa, España, Menorca), cada uno con lo que esa región añade.
 * Entran las solemnidades y fiestas, los días grandes del año, los tiempos y el año nuevo litúrgico.
 *
 * Uso: php bin/build-liturgy-packs.php
 */

require __DIR__ . '/../vendor/autoload.php';

use Tempora\Liturgy\LiturgyAuthority;
use Tempora\Liturgy\RomanCalendar;

$root = dirname(__DIR__);
$data = json_decode((string) file_get_contents("$root/data/liturgy/roman.json"), true);
$calendar = RomanCalendar::fromFile();

// Los títulos de los días del año salen del propio motor, tal como los escribe.
$titles = [];
foreach ([2027, 2028, 2029, 2030] as $year) {
    foreach (['es', 'en'] as $lang) {
        foreach ($calendar->year($year, 'es-menorca', $lang) as $list) {
            foreach ($list as $c) {
                $titles[$c['id']][$lang] ??= $c['title'];
            }
        }
    }
}

$temporal = [
    'general' => [
        'advent-sunday-1', 'christmas', 'holy-family', 'baptism', 'ash-wednesday', 'palm-sunday', 'holy-thursday',
        'good-friday', 'holy-saturday', 'easter', 'ascension', 'pentecost', 'mother-church', 'trinity', 'corpus',
        'sacred-heart', 'immaculate-heart', 'all-souls', 'christ-king',
    ],
    'es' => ['high-priest'],
];
$special = [
    'general' => [
        LiturgyAuthority::NEW_YEAR => ['es' => 'Comienzo del año litúrgico', 'en' => 'Start of the liturgical year'],
        'season-advent' => ['es' => 'Tiempo de Adviento', 'en' => 'Advent'],
        'season-christmas' => ['es' => 'Tiempo de Navidad', 'en' => 'Christmas season'],
        'season-lent' => ['es' => 'Cuaresma', 'en' => 'Lent'],
        'season-easter' => ['es' => 'Tiempo de Pascua', 'en' => 'Easter season'],
    ],
];

$packs = [
    'general' => ['liturgy-roman', 'Calendario litúrgico romano', 'Roman liturgical calendar'],
    'europe' => ['liturgy-roman-europe', 'Calendario litúrgico: Europa', 'Liturgical calendar: Europe'],
    'es' => ['liturgy-roman-es', 'Calendario litúrgico: España', 'Liturgical calendar: Spain'],
    'es-menorca' => ['liturgy-roman-es-menorca', 'Calendario litúrgico: diócesis de Menorca', 'Liturgical calendar: Diocese of Menorca'],
];

// El título de un santo lo da la primera fila que lo trae (las de las regiones solo cambian el grado o el color).
$names = [];
foreach ($data['sanctorale'] as $row) {
    if (isset($row['titles'])) {
        $names[$row['id']] ??= $row['titles'];
    }
}

$seen = [];
foreach ($packs as $region => [$id, $es, $en]) {
    $rules = [];
    $add = static function (string $key, array $t) use (&$rules, &$seen): void {
        if (isset($seen[$key])) {
            return;
        }
        $seen[$key] = true;
        $rules[] = ['id' => 'roman-' . $key, 'type' => 'authority', 'provider' => LiturgyAuthority::PROVIDER, 'key' => $key, 'titles' => ['es' => $t['es'], 'en' => $t['en']]];
    };
    foreach ($special[$region] ?? [] as $key => $t) {
        $add($key, $t);
    }
    foreach ($temporal[$region] ?? [] as $key) {
        $add($key, $titles[$key] ?? throw new RuntimeException("Sin título: $key"));
    }
    $saints = array_filter($data['sanctorale'], static fn (array $r): bool => $r['region'] === $region && in_array($r['rank'] ?? '', ['S', 'F'], true));
    usort($saints, static fn (array $a, array $b): int => [$a['month'] ?? 0, $a['day'] ?? 0] <=> [$b['month'] ?? 0, $b['day'] ?? 0]);
    foreach ($saints as $row) {
        $add($row['id'], $names[$row['id']] ?? throw new RuntimeException("Sin título: {$row['id']}"));
    }

    $pack = [
        'id' => $id,
        'class' => 'religious',
        'titles' => ['es_ES' => $es, 'es_MX' => $es, 'en_US' => $en],
        'sources' => $data['sources'],
        'note' => [
            'es' => 'Sigue el calendario católico elegido en Ajustes. Cada fecha sale del calendario litúrgico de ese año: una solemnidad que coincide con otra se traslada, y una fiesta que cae en domingo no se celebra ese año.',
            'en' => 'It follows the Catholic calendar chosen in Settings. Each date comes from that year\'s liturgical calendar: a solemnity that clashes with another one is moved, and a feast that falls on a Sunday is not kept that year.',
        ],
    ];
    $flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
    // Una regla por línea, como los demás paquetes.
    $json = substr(json_encode($pack, JSON_PRETTY_PRINT | $flags), 0, -2)
        . ",\n    \"rules\": [\n        " . implode(",\n        ", array_map(static fn (array $r): string => json_encode($r, $flags), $rules)) . "\n    ]\n}\n";
    if (!is_dir("$root/packs/$id")) {
        mkdir("$root/packs/$id");
    }
    file_put_contents("$root/packs/$id/pack.json", $json);
    echo "$id: " . count($rules) . " fechas\n";
}
