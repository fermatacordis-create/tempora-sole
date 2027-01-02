<?php

declare(strict_types=1);

/**
 * Rehace los tres paquetes del rito bizantino a partir de una sola lista de fiestas:
 * - calendario nuevo: fiestas fijas en el civil, Pascua oriental (Grecia, Rumanía, Bulgaria, Chipre, Constantinopla;
 *   greco-católicos de Ucrania desde el 1 de septiembre de 2023);
 * - calendario antiguo: fiestas fijas en el juliano, Pascua oriental (Rusia, Serbia, Monte Athos);
 * - gregoriano con la Pascua latina (Iglesia ortodoxa de Finlandia; católicos bizantinos que celebran la Pascua con Roma).
 * Las doce grandes fiestas, la Pascua y su ciclo, los ayunos y el año nuevo eclesiástico (1 de septiembre).
 *
 * Uso: php bin/build-byzantine-packs.php
 */

$root = dirname(__DIR__);

// [id, mes, día, es, en]; con «to», un periodo hasta ese día.
$fixed = [
    ['church-new-year', 9, 1, 'Año nuevo eclesiástico (Indicción)', 'Church New Year (Indiction)'],
    ['nativity-of-the-theotokos', 9, 8, 'Natividad de la Madre de Dios', 'Nativity of the Theotokos'],
    ['exaltation-of-the-cross', 9, 14, 'Exaltación de la Santa Cruz', 'Exaltation of the Holy Cross'],
    ['nativity-fast', 11, 15, 'Ayuno de Navidad', 'Nativity Fast', 'to' => [12, 24]],
    ['entry-of-the-theotokos', 11, 21, 'Entrada de la Madre de Dios en el Templo', 'Entry of the Theotokos into the Temple'],
    ['saint-nicholas', 12, 6, 'San Nicolás de Mira', 'Saint Nicholas of Myra'],
    ['nativity', 12, 25, 'Natividad de Cristo', 'Nativity of Christ'],
    ['circumcision-saint-basil', 1, 1, 'Circuncisión del Señor y San Basilio el Grande', 'Circumcision of the Lord and Saint Basil the Great'],
    ['theophany', 1, 6, 'Teofanía (Bautismo del Señor)', 'Theophany (Baptism of the Lord)'],
    ['three-hierarchs', 1, 30, 'Los Tres Santos Jerarcas', 'The Three Holy Hierarchs'],
    ['meeting-of-the-lord', 2, 2, 'Encuentro del Señor en el Templo', 'Meeting of the Lord in the Temple'],
    ['annunciation', 3, 25, 'Anunciación de la Madre de Dios', 'Annunciation of the Theotokos'],
    ['nativity-of-the-forerunner', 6, 24, 'Natividad de San Juan el Precursor', 'Nativity of Saint John the Forerunner'],
    ['peter-and-paul', 6, 29, 'Santos Pedro y Pablo, apóstoles', 'Saints Peter and Paul, Apostles'],
    ['dormition-fast', 8, 1, 'Ayuno de la Dormición', 'Dormition Fast', 'to' => [8, 14]],
    ['transfiguration', 8, 6, 'Transfiguración del Señor', 'Transfiguration of the Lord'],
    ['dormition', 8, 15, 'Dormición de la Madre de Dios', 'Dormition of the Theotokos'],
    ['beheading-of-the-forerunner', 8, 29, 'Degollación de San Juan el Precursor', 'Beheading of Saint John the Forerunner'],
];

// [id, días desde la Pascua, es, en]; con «to», un periodo hasta ese día.
$movable = [
    ['clean-monday', -48, 'Lunes Limpio: empieza la Gran Cuaresma', 'Clean Monday: Great Lent begins'],
    ['great-lent', -48, 'Gran Cuaresma', 'Great Lent', 'to' => -9],
    ['sunday-of-orthodoxy', -42, 'Domingo de la Ortodoxia', 'Sunday of Orthodoxy'],
    ['lazarus-saturday', -8, 'Sábado de Lázaro', 'Lazarus Saturday'],
    ['palm-sunday', -7, 'Domingo de Ramos (Entrada del Señor en Jerusalén)', 'Palm Sunday (Entry of the Lord into Jerusalem)'],
    ['holy-week', -6, 'Gran Semana Santa', 'Holy and Great Week', 'to' => -1],
    ['holy-thursday', -3, 'Jueves Santo', 'Holy Thursday'],
    ['holy-friday', -2, 'Viernes Santo', 'Holy Friday'],
    ['pascha', 0, 'Santa Pascua de la Resurrección', 'Holy Pascha'],
    ['bright-week', 0, 'Semana Luminosa', 'Bright Week', 'to' => 6],
    ['ascension', 39, 'Ascensión del Señor', 'Ascension of the Lord'],
    ['pentecost', 49, 'Pentecostés (Santísima Trinidad)', 'Pentecost (Holy Trinity)'],
    ['all-saints', 56, 'Domingo de Todos los Santos', 'Sunday of All Saints'],
];

$packs = [
    'byzantine-new' => [
        'prefix' => 'byz-new-', 'julian' => false, 'rite' => 'orthodox',
        'titles' => ['Rito bizantino: calendario nuevo', 'Byzantine rite: new calendar'],
        'note' => [
            'es' => 'Fiestas fijas en el calendario civil (juliano revisado) y Pascua con el cómputo oriental: Navidad el 25 de diciembre. Lo siguen las Iglesias ortodoxas de Constantinopla, Grecia, Chipre, Rumanía y Bulgaria, entre otras, y los greco-católicos de Ucrania desde el 1 de septiembre de 2023.',
            'en' => 'Fixed feasts on the civil calendar (Revised Julian) and Easter by the Eastern reckoning: Christmas on December 25. Followed by the Orthodox Churches of Constantinople, Greece, Cyprus, Romania and Bulgaria, among others, and by Ukrainian Greek Catholics since September 1, 2023.',
        ],
    ],
    'byzantine-old' => [
        'prefix' => 'byz-old-', 'julian' => true, 'rite' => 'orthodox',
        'titles' => ['Rito bizantino: calendario antiguo (juliano)', 'Byzantine rite: old (Julian) calendar'],
        'note' => [
            'es' => 'Fiestas fijas en el calendario juliano, trece días después (Navidad el 7 de enero), y Pascua con el cómputo oriental. Lo siguen las Iglesias ortodoxas de Rusia y Serbia y el Monte Athos, entre otras.',
            'en' => 'Fixed feasts on the Julian calendar, thirteen days later (Christmas on January 7), and Easter by the Eastern reckoning. Followed by the Orthodox Churches of Russia and Serbia and Mount Athos, among others.',
        ],
    ],
    'byzantine-gregorian' => [
        'prefix' => 'byz-greg-', 'julian' => false, 'rite' => 'western',
        'titles' => ['Rito bizantino: calendario gregoriano y Pascua latina', 'Byzantine rite: Gregorian calendar and Latin Easter'],
        'note' => [
            'es' => 'Fiestas fijas en el calendario civil y Pascua el mismo día que la Iglesia latina. Lo sigue la Iglesia ortodoxa de Finlandia, y los católicos de rito bizantino que celebran la Pascua con Roma.',
            'en' => 'Fixed feasts on the civil calendar and Easter on the same day as the Latin Church. Followed by the Orthodox Church of Finland, and by Byzantine Catholics who keep Easter with Rome.',
        ],
    ],
];

$flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
foreach ($packs as $id => $p) {
    $day = static fn (int $m, int $d): array => ['type' => 'fixed', 'month' => $m, 'day' => $d] + ($p['julian'] ? ['calendar' => 'julian'] : []);
    $easter = ['type' => 'easter', 'rite' => $p['rite']];
    $offset = static fn (int $days): array => $days === 0 ? $easter : ['type' => 'relative', 'relative' => 'offset_days', 'offset_days' => $days, 'base' => $easter];

    $rules = [];
    foreach ($fixed as $f) {
        $rule = isset($f['to']) ? ['type' => 'period', 'from' => $day($f[1], $f[2]), 'to' => $day(...$f['to'])] : $day($f[1], $f[2]);
        $rules[] = ['id' => $p['prefix'] . $f[0]] + $rule + ['titles' => ['es' => $f[3], 'en' => $f[4]]];
    }
    foreach ($movable as $mv) {
        $rule = isset($mv['to']) ? ['type' => 'period', 'from' => $offset($mv[1]), 'to' => $offset($mv['to'])] : $offset($mv[1]);
        $rules[] = ['id' => $p['prefix'] . $mv[0]] + $rule + ['titles' => ['es' => $mv[2], 'en' => $mv[3]]];
    }

    $pack = [
        'id' => $id,
        'class' => 'religious',
        'titles' => ['es_ES' => $p['titles'][0], 'es_MX' => $p['titles'][0], 'en_US' => $p['titles'][1]],
        'sources' => [
            $p['julian'] ? 'Calendario juliano pasado al civil (número de día juliano)' : 'Calendario civil',
            $p['rite'] === 'orthodox' ? 'Cómputo juliano de Pascua' : 'Cómputo gregoriano de Pascua',
            'Doce grandes fiestas y ciclo pascual del rito bizantino',
        ],
        'note' => $p['note'],
    ];
    $json = substr(json_encode($pack, JSON_PRETTY_PRINT | $flags), 0, -2)
        . ",\n    \"rules\": [\n        " . implode(",\n        ", array_map(static fn (array $r): string => json_encode($r, $flags), $rules)) . "\n    ]\n}\n";
    if (!is_dir("$root/packs/$id")) {
        mkdir("$root/packs/$id");
    }
    file_put_contents("$root/packs/$id/pack.json", $json);
    echo "$id: " . count($rules) . " fechas\n";
}
