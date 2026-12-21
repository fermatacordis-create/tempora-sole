<?php

declare(strict_types=1);

/*
 * Rellena lo que falta en un .po con lo ya traducido en otro: lo que se traduce para WordPress vale para los demás sistemas.
 * Lo que ya tenga traducción no se toca. Dice lo que sigue faltando.
 *
 * Uso: php bin/fill-po.php <archivo.po> <de-donde.po>
 */

[, $target, $source] = $argv + ['', '', ''];

/** @return array{0:string,1:string} clave y traducciones de una entrada */
$read = static function (string $entry): array {
    $key = [];
    $text = '';
    $part = '';
    foreach (explode("\n", $entry) as $line) {
        if (preg_match('/^(msgctxt|msgid|msgid_plural|msgstr(?:\[\d\])?) /', $line, $m) === 1) {
            $part = $m[1];
        }
        if ($line === '' || $line[0] === '#') {
            continue;
        }
        if (str_starts_with($part, 'msgstr')) {
            $text .= $line . "\n";
        } else {
            $key[] = $line;
        }
    }

    return [implode("\n", $key), $text];
};
$empty = static fn (string $text): bool => preg_match('/"[^"\n]/', $text) !== 1;

$known = [];
foreach (explode("\n\n", (string) file_get_contents($source)) as $entry) {
    [$key, $text] = $read($entry);
    if (!$empty($text)) {
        $known[$key] = $text;
    }
}

$missing = [];
$entries = explode("\n\n", rtrim((string) file_get_contents($target)));
foreach ($entries as $i => $entry) {
    [$key, $text] = $read($entry);
    if ($key === '' || !$empty($text)) {
        continue;
    }
    if (isset($known[$key])) {
        $entries[$i] = str_replace(rtrim($text), rtrim($known[$key]), $entry);
    } else {
        $missing[] = $key;
    }
}
file_put_contents($target, implode("\n\n", $entries) . "\n");
echo basename($target) . ': ' . count($entries) - 1 . ' textos, ' . count($missing) . " sin traducir\n" . implode("\n", $missing) . ($missing === [] ? '' : "\n");
