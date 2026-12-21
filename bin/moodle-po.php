#!/usr/bin/env php
<?php

declare(strict_types=1);

/*
 * Moodle guarda sus textos en archivos PHP. Esto los pasa a .pot y .po, para traducirlos con cualquier programa, y de vuelta.
 *
 *   php bin/moodle-po.php              rehace languages/local_tempora.pot y un .po por cada idioma de lang/
 *   php bin/moodle-po.php fr.po fr     crea lang/fr/local_tempora.php con lo traducido en fr.po
 */

const MOODLE_INTERNAL = true;
$base = dirname(__DIR__) . '/adapters/moodle';

/** @return array<string, string> */
function strings(string $file): array
{
    $string = [];
    require $file;

    return $string;
}

function quote(string $text): string
{
    return '"' . strtr($text, ['\\' => '\\\\', '"' => '\\"', "\n" => '\\n', "\t" => '\\t', "\r" => '']) . '"';
}

/** @param array<string, string> $en @param array<string, string> $done */
function catalogue(array $en, array $done, string $lang): string
{
    $out = "msgid \"\"\nmsgstr \"\"\n\"Project-Id-Version: Tempora for Moodle\\n\"\n\"MIME-Version: 1.0\\n\"\n\"Content-Type: text/plain; charset=UTF-8\\n\"\n\"Content-Transfer-Encoding: 8bit\\n\"\n\"Language: $lang\\n\"\n";
    foreach ($en as $key => $text) {
        $out .= "\n" . (str_contains($text, '{$a') ? "#. Leave the parts between braces as they are: {\$a...}\n" : '')
            . 'msgctxt ' . quote($key) . "\nmsgid " . quote($text) . "\nmsgstr " . quote($done[$key] ?? '') . "\n";
    }

    return $out;
}

/** @return array<string, string> por clave, solo lo traducido y que no esté marcado como dudoso */
function translated(string $po): array
{
    $out = [];
    foreach (preg_split('/\R{2,}/', trim($po)) ?: [] as $entry) {
        $part = ['msgctxt' => '', 'msgstr' => ''];
        $now = '';
        foreach (preg_split('/\R/', $entry) ?: [] as $line) {
            if (preg_match('/^(?:(msgctxt|msgid|msgstr)\s+)?"(.*)"\s*$/', $line, $m)) {
                $now = $m[1] ?: $now;
                $part[$now] = ($part[$now] ?? '') . strtr($m[2], ['\\\\' => '\\', '\\"' => '"', '\\n' => "\n", '\\t' => "\t"]);
            }
        }
        if ($part['msgctxt'] !== '' && $part['msgstr'] !== '' && !preg_match('/^#,.*fuzzy/m', $entry)) {
            $out[$part['msgctxt']] = $part['msgstr'];
        }
    }

    return $out;
}

$en = strings("$base/lang/en/local_tempora.php");

if ($argc === 1) {
    @mkdir("$base/languages");
    file_put_contents("$base/languages/local_tempora.pot", catalogue($en, [], ''));
    foreach (glob("$base/lang/*/local_tempora.php") ?: [] as $file) {
        $lang = basename(dirname($file));
        if ($lang !== 'en') {
            $done = strings($file);
            file_put_contents("$base/languages/local_tempora-$lang.po", catalogue($en, $done, $lang));
            echo $lang, ': ', count(array_diff_key($en, $done)), " sin traducir\n";
        }
    }
    echo count($en), " textos\n";
    exit;
}

[, $po, $lang] = $argv + [2 => ''];
if (!is_file($po) || !preg_match('/^[a-z]{2,3}(_[a-z0-9]+)*$/', $lang)) {
    fwrite(STDERR, "Uso: php bin/moodle-po.php archivo.po idioma   (por ejemplo: fr.po fr)\n");
    exit(1);
}
$done = array_intersect_key(translated((string) file_get_contents($po)), $en);
foreach ($done as $key => $text) {
    preg_match_all('/\{\$a(?:->\w+)?\}/', $en[$key], $need);
    preg_match_all('/\{\$a(?:->\w+)?\}/', $text, $has);
    if (array_diff($has[0], $need[0]) !== [] || array_diff($need[0], $has[0]) !== []) {
        fwrite(STDERR, "«{$key}» cambia lo que va entre llaves: se deja en inglés.\n");
        unset($done[$key]);
    }
}
$head = strstr((string) file_get_contents("$base/lang/en/local_tempora.php"), '$string[', true);
@mkdir("$base/lang/$lang", 0777, true);
$code = $head;
foreach (array_intersect_key(array_replace($en, $done), $done) as $key => $text) {
    $code .= "\$string['$key'] = " . var_export($text, true) . ";\n";
}
file_put_contents("$base/lang/$lang/local_tempora.php", $code);
echo count($done), ' de ', count($en), " textos en lang/$lang/\n";
