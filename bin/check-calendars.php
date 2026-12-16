<?php

declare(strict_types=1);

/**
 * Revisión anual antes de entregar una versión. Ver docs/REVISION-ANUAL.md.
 * Sale con 1 si algún calendario no está revisado o se queda sin fechas.
 *
 * Uso: php bin/check-calendars.php [AAAA-MM-DD]
 */

require __DIR__ . '/../vendor/autoload.php';

use Tempora\Authority\AuthorityProviders;
use Tempora\CalendarReview;
use Tempora\Rules\AuthorityRule;
use Tempora\Rules\RuleFactory;

$root = dirname(__DIR__);
$now = new DateTimeImmutable($argv[1] ?? 'now');
$year = CalendarReview::targetYear($now);
$tables = AuthorityProviders::fromDirectory("$root/data/authority");
$packs = array_map('basename', glob("$root/packs/*", GLOB_ONLYDIR) ?: []);
$problems = [];

foreach (CalendarReview::fromFile("$root/data/calendar-review.json")->pending($packs, $year) as $id) {
    $problems[] = "$id: sin revisar para $year";
}

foreach ($packs as $id) {
    foreach (json_decode((string) file_get_contents("$root/packs/$id/pack.json"), true)['rules'] as $data) {
        $rule = RuleFactory::fromArray($data);
        if ($rule === null) {
            $problems[] = "$id: la regla {$data['id']} no es válida";
        } elseif ($rule instanceof AuthorityRule) {
            $last = $tables->lastYear($rule->provider) ?? 0;
            // Dos años de margen: quien no actualice enseguida no se queda sin fechas.
            $margin = $tables->isAnnounced($rule->provider) ? 0 : 2;
            if ($last < $year + $margin || $tables->get($rule->provider, $year, $rule->key) === []) {
                $problems[] = "$id: a {$data['id']} se le acaban las fechas (tabla hasta $last)";
            }
        }
    }
}

if ($problems === []) {
    echo count($packs) . " calendarios revisados para $year.\n";
    exit(0);
}

fwrite(STDERR, "Calendarios pendientes para $year:\n- " . implode("\n- ", $problems) . "\nPasos: docs/REVISION-ANUAL.md\n");
exit(1);
