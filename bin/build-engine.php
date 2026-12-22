<?php

declare(strict_types=1);

/*
 * Prepara el motor común para los sistemas que no son WordPress: núcleo, calendarios, pantallas, dibujos e idiomas.
 * Las pantallas se copian de adapters/wordpress/ dentro del espacio de nombres Tempora\Web: se escriben una sola vez.
 *
 * Uso: php bin/build-engine.php <carpeta de destino> <versión>
 */

[, $target, $version] = $argv + ['', '', ''];
if ($target === '' || $version === '') {
    fwrite(STDERR, "Uso: php bin/build-engine.php <destino> <versión>\n");
    exit(1);
}
$root = dirname(__DIR__);

$copy = static function (string $from, string $to) use (&$copy): void {
    if (is_dir($from)) {
        is_dir($to) || mkdir($to, 0755, true);
        foreach (array_diff(scandir($from), ['.', '..']) as $name) {
            $copy($from . '/' . $name, $to . '/' . $name);
        }

        return;
    }
    is_dir(dirname($to)) || mkdir(dirname($to), 0755, true);
    copy($from, $to);
};

foreach (['src' => 'src', 'packs' => 'packs', 'data' => 'data', 'adapters/web/src' => 'web', 'adapters/web/boot.php' => 'boot.php', 'adapters/web/languages' => 'languages', 'adapters/web/assets' => 'assets', 'LICENSE' => 'LICENSE'] as $from => $to) {
    $copy($root . '/' . $from, $target . '/' . $to);
}
foreach (['admin.css', 'admin.js', 'aside.js', 'effects.js', 'egg.js', 'front.css', 'front.js', 'hours.js', 'logo.png', 'wizard.js'] as $file) {
    $copy($root . '/adapters/wordpress/assets/' . $file, $target . '/assets/' . $file);
}

// El catálogo compara la fecha del .po con la del compilado. Un ZIP no guarda la zona horaria: se retrasan dos días,
// iguales, para que un .po retocado por quien traduce sea siempre el más nuevo.
foreach (glob($target . '/languages/*') ?: [] as $file) {
    touch($file, time() - 172800);
}

// PrestaShop 8, Drupal 10 y Joomla 5 todavía se usan con PHP 8.1, que no conoce «readonly class». El núcleo no cambia por ello.
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($target . '/src', FilesystemIterator::SKIP_DOTS)) as $file) {
    $code = (string) file_get_contents((string) $file);
    file_put_contents((string) $file, preg_replace('/^((?:final )?)readonly (class )/m', '$1$2', $code));
}

// Los demás paneles traen estilos propios para «label», «legend» y otros: los de Tempora mandan dentro de su pantalla.
file_put_contents($target . '/assets/admin.css', ".tempora-kit{\n" . file_get_contents($target . '/assets/admin.css') . "}\n");

$guard = "if (!defined('ABSPATH')) {\n    exit;\n}\n";
foreach (['common', 'campaigns', 'hours', 'front', 'admin', 'wizard', 'templates', 'coming'] as $screen) {
    $code = (string) file_get_contents($root . '/adapters/wordpress/includes/' . $screen . '.php');
    if (substr_count($code, $guard) !== 1 || substr_count($code, "declare(strict_types=1);\n") !== 1) {
        fwrite(STDERR, "$screen.php ha cambiado de forma: revisa bin/build-engine.php\n");
        exit(1);
    }
    $code = str_replace($guard, "if (!defined('Tempora\\\\Web\\\\ROOT')) {\n    exit;\n}\n", $code);
    $code = str_replace("declare(strict_types=1);\n", "declare(strict_types=1);\n\nnamespace Tempora\\Web;\n\n// Copia de adapters/wordpress/includes/$screen.php: los cambios se hacen allí.\n", $code);
    // Una función citada por su nombre no se buscaría en este espacio de nombres.
    if (preg_match("/array_(?:map|filter)\\('(?!strval|is_)[a-z_]+'/", $code, $m) === 1) {
        fwrite(STDERR, "$screen.php cita una función por su nombre: {$m[0]}. Usa nombre(...)\n");
        exit(1);
    }
    is_dir($target . '/screens') || mkdir($target . '/screens', 0755, true);
    file_put_contents($target . '/screens/' . $screen . '.php', $code);
}
file_put_contents($target . '/VERSION', $version . "\n");
