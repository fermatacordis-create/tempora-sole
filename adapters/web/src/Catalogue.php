<?php

declare(strict_types=1);

namespace Tempora\Web;

/**
 * Traducciones: los mismos .po en todos los sistemas. Basta con dejar «tempora-fr_FR.po» en languages/.
 * Si al lado está el .l10n.php que genera bin/build-languages.sh, y no es más antiguo, se lee ese, que es más rápido.
 */
final class Catalogue
{
    /** @var array<string, list<string>> «contexto\4texto» => formas */
    private array $messages = [];
    private string $plural = 'n != 1';

    public function __construct(string $dir, string $locale)
    {
        $file = self::find($dir, $locale);
        if ($file === '') {
            return;
        }
        $compiled = substr($file, 0, -3) . '.l10n.php';
        if (is_file($compiled) && (!is_file($file) || filemtime($compiled) >= filemtime($file))) {
            $data = include $compiled;
            $this->plural((string) ($data['plural-forms'] ?? ''));
            foreach ($data['messages'] ?? [] as $id => $text) {
                $this->messages[(string) $id] = explode("\0", (string) $text);
            }

            return;
        }
        $this->parse((string) file_get_contents($file));
    }

    public function text(string $text, string $context = ''): string
    {
        $found = $this->messages[($context === '' ? '' : $context . "\4") . $text][0] ?? '';

        return $found === '' ? $text : $found;
    }

    public function number(string $one, string $many, int $n): string
    {
        $forms = $this->messages[$one] ?? [];
        $found = $forms === [] ? '' : ($forms[Plural::form($this->plural, $n)] ?? '');

        return $found !== '' ? $found : ($n === 1 ? $one : $many);
    }

    /** El idioma exacto; si no, el del mismo idioma en otro país. Devuelve la ruta del .po aunque solo esté el compilado. */
    private static function find(string $dir, string $locale): string
    {
        $locale = str_replace('-', '_', $locale);
        if (preg_match('/^([a-z]{2,3})(_\w+)?$/iD', $locale, $m) !== 1) {
            return '';
        }
        $lang = strtolower($m[1]);
        foreach ([$locale, $lang, $lang . '_' . strtoupper($lang)] as $name) {
            $file = $dir . '/tempora-' . $name . '.po';
            if (is_file($file) || is_file(substr($file, 0, -3) . '.l10n.php')) {
                return $file;
            }
        }

        return (glob($dir . '/tempora-' . $lang . '_*.po') ?: [''])[0];
    }

    private function plural(string $header): void
    {
        if (preg_match('/plural=([^;]+)/', $header, $m) === 1) {
            $this->plural = trim($m[1]);
        }
    }

    private function parse(string $po): void
    {
        foreach (preg_split('/\R{2,}/', $po) ?: [] as $entry) {
            if (preg_match('/^#,.*\bfuzzy\b/m', $entry) === 1) {
                continue;
            }
            $parts = [];
            $key = '';
            foreach (preg_split('/\R/', $entry) ?: [] as $line) {
                if (preg_match('/^(msgctxt|msgid_plural|msgid|msgstr(?:\[\d+\])?)?\s*"(.*)"\s*$/', $line, $m) !== 1) {
                    continue;
                }
                $key = $m[1] !== '' ? $m[1] : $key;
                $parts[$key] = ($parts[$key] ?? '') . strtr($m[2], ['\\\\' => '\\', '\\"' => '"', '\\n' => "\n", '\\t' => "\t", '\\r' => "\r"]);
            }
            $id = $parts['msgid'] ?? null;
            if ($id === null) {
                continue;
            }
            if ($id === '') {
                $this->plural(preg_match('/^Plural-Forms:(.*)$/mi', $parts['msgstr'] ?? '', $m) === 1 ? $m[1] : '');
                continue;
            }
            $forms = [];
            foreach ($parts as $name => $text) {
                if (str_starts_with($name, 'msgstr')) {
                    $forms[] = $text;
                }
            }
            $this->messages[(isset($parts['msgctxt']) ? $parts['msgctxt'] . "\4" : '') . $id] = $forms;
        }
    }
}
