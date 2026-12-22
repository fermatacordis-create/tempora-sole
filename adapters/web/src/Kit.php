<?php

declare(strict_types=1);

namespace Tempora\Web;

/**
 * Tempora fuera de WordPress. Las pantallas son las mismas: bin/build-engine.php las copia dentro de este espacio
 * de nombres, y functions.php pone aquí las funciones que en WordPress ya existen. Cada sistema solo aporta un Host.
 */
final class Kit
{
    public const PAGE = 'tempora_page';
    public const SEARCH = 'tempora_search';

    private static ?Host $host = null;
    private static bool $loaded = false;
    private static bool $admin = false;
    private static ?Catalogue $catalogue = null;
    /** @var array<string, list<array{int, callable}>> */
    private static array $actions = [];
    /** @var array{style:array<string, string>,script:array<string, string>} */
    private static array $assets = ['style' => [], 'script' => []];
    public static string $doing = '';

    public static function start(Host $host, bool $admin = false): void
    {
        self::$host = $host;
        self::$catalogue = null;
        if (self::$loaded) {
            return;
        }
        self::$loaded = true;
        self::$admin = $admin;
        require_once __DIR__ . '/functions.php';
        foreach (['common', 'campaigns', 'hours', $admin ? 'admin' : 'front'] as $screen) {
            require_once ROOT . '/screens/' . $screen . '.php';
        }
    }

    public static function host(): Host
    {
        return self::$host ?? throw new \LogicException('Tempora: falta Kit::start()');
    }

    /** La tienda, si este sistema tiene una que Tempora sepa rebajar. */
    public static function shop(): ?Shop
    {
        $host = self::host();

        return $host instanceof Shop ? $host : null;
    }

    public static function catalogue(): Catalogue
    {
        return self::$catalogue ??= new Catalogue(ROOT . '/languages', self::host()->locale());
    }

    public static function isAdmin(): bool
    {
        return self::$admin;
    }

    /* Panel */

    /** La pantalla que toca, según la dirección. */
    public static function admin(): string
    {
        $wizard = ($_GET[self::PAGE] ?? '') === 'tempora-assistant';
        self::$assets = ['style' => [], 'script' => []];
        ob_start();
        try {
            self::style('tempora-kit', tempora_asset('kit.css'), TEMPORA_VERSION);
            self::run('admin_enqueue_scripts', $wizard ? 'tempora_page_tempora-assistant' : 'toplevel_page_tempora');
            echo '<div class="tempora-kit">';
            if (!$wizard) {
                self::run('admin_notices');
            }
            $wizard ? tempora_render_wizard() : tempora_render_admin_page();
            echo '</div>';
        } finally {
            $html = (string) ob_get_clean();
        }

        return implode('', self::$assets['style']) . self::forms($html) . implode('', self::$assets['script']);
    }

    /** Respuesta en JSON para el buscador de productos, o null si no se está buscando. */
    public static function search(): ?string
    {
        $text = $_GET[self::SEARCH] ?? null;
        if (!is_string($text) || self::shop() === null) {
            return null;
        }
        $text = trim(mb_substr($text, 0, 100));
        $found = [];
        foreach (mb_strlen($text) < 2 ? [] : self::shop()->findProducts($text) as $id => $name) {
            $found[] = ['id' => $id, 'name' => $name];
        }

        return wp_json_encode($found);
    }

    /** ¿Es lo enviado un formulario de Tempora? */
    public static function isPost(): bool
    {
        return in_array($_POST['action'] ?? null, ['tempora_save_settings', 'tempora_wizard', 'tempora_reviewed'], true);
    }

    /**
     * Guarda lo enviado y dice a qué dirección ir después.
     *
     * @throws Denied
     */
    public static function post(): string
    {
        if (self::isPost()) {
            try {
                self::run('admin_post_' . $_POST['action']);
            } catch (Redirect $redirect) {
                return $redirect->url;
            }
        }

        return self::host()->adminUrl([]);
    }

    /** Un formulario enviado con GET pierde los parámetros de su dirección: se pasan a campos ocultos. */
    private static function forms(string $html): string
    {
        return (string) preg_replace_callback('/<form method="get" action="([^"]*)"([^>]*)>(?:<input type="hidden" name="page" value="([^"]*)" \/>)?/', static function (array $m): string {
            parse_str((string) parse_url(html_entity_decode($m[1]), PHP_URL_QUERY), $args);
            unset($args[self::PAGE]);
            $fields = '';
            foreach ($args + (isset($m[3]) ? [self::PAGE => $m[3]] : []) as $name => $value) {
                $fields .= is_string($value) ? '<input type="hidden" name="' . esc_attr((string) $name) . '" value="' . esc_attr($value) . '" />' : '';
            }

            return '<form method="get" action="' . $m[1] . '"' . $m[2] . '>' . $fields;
        }, $html);
    }

    /* Web */

    /** Añade a una página ya montada los avisos, los efectos y el horario que tocan. */
    public static function front(string $html): string
    {
        $end = strripos($html, '</body>');
        if ($end === false || preg_match('/<body\b[^>]*>/i', $html, $m, PREG_OFFSET_CAPTURE) !== 1) {
            return $html;
        }
        $level = ob_get_level();
        try {
            self::$assets = ['style' => [], 'script' => []];
            $capture = static function (string $hook): string {
                ob_start();
                self::run($hook);

                return (string) ob_get_clean();
            };
            $start = $m[0][1] + strlen($m[0][0]);
            self::run('wp_enqueue_scripts');
            $middle = self::shortcode(substr($html, $start, $end - $start));
            $top = $capture('wp_body_open');
            $bottom = $capture('wp_footer');

            return substr($html, 0, $start) . implode('', self::$assets['style']) . $top . $middle . $bottom . implode('', self::$assets['script']) . substr($html, $end);
        } catch (\Throwable) {
            // Un adorno nunca tumba la web.
            while (ob_get_level() > $level) {
                ob_end_clean();
            }

            return $html;
        }
    }

    /**
     * Para los sistemas que no dejan tocar la página entera, como Moodle: lo de arriba (estilos y avisos) y lo de
     * abajo (pie y código). Si algo falla, las dos partes vacías.
     *
     * @return array{top:string,bottom:string}
     */
    public static function parts(): array
    {
        $level = ob_get_level();
        try {
            self::$assets = ['style' => [], 'script' => []];
            $capture = static function (string $hook): string {
                ob_start();
                self::run($hook);

                return (string) ob_get_clean();
            };
            self::run('wp_enqueue_scripts');
            $top = $capture('wp_body_open');
            $bottom = $capture('wp_footer');

            return ['top' => implode('', self::$assets['style']) . $top, 'bottom' => $bottom . implode('', self::$assets['script'])];
        } catch (\Throwable) {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }

            return ['top' => '', 'bottom' => ''];
        }
    }

    /** «[tempora_hours]» escrito en una página se cambia por el horario entero. Nunca dentro de una etiqueta ni de un campo. */
    private static function shortcode(string $html): string
    {
        if (!str_contains($html, '[tempora_ho')) {
            return $html;
        }
        $hours = null;

        return preg_replace_callback(
            '~<(textarea|script|style|template)\b.*?</\1\s*>|<!--.*?-->|<p>\s*\[tempora_(?:hours|horario)\]\s*</p>|<[^>]*>|\[tempora_(?:hours|horario)\]~is',
            static function (array $m) use (&$hours): string {
                if (preg_match('~^(?:<p>\s*)?\[tempora_~i', $m[0]) !== 1) {
                    return $m[0];
                }
                if ($hours === null) {
                    $settings = tempora_get_settings();
                    $on = tempora_hours($settings)['on'];
                    $hours = $on ? tempora_hours_html($settings, false) : '';
                    if ($on) {
                        tempora_hours_assets();
                    }
                }

                return $hours;
            },
            $html
        ) ?? $html;
    }

    /**
     * Para la tarea programada del sistema: si algo ha empezado, ha acabado o empieza en menos de dos días,
     * vacía las páginas guardadas. Las guardadas antes ya llevan preparado lo de esos dos días.
     */
    public static function refresh(): void
    {
        $settings = tempora_get_settings();
        $zone = tempora_resolve_timezone($settings);
        $now = new \DateTimeImmutable('now', new \DateTimeZone($zone));
        $live = array_keys(tempora_runtime()->run($settings, $zone, $now, new \Tempora\Actions\ActionBus(), 2 * DAY_IN_SECONDS));
        // El horario lleva preparadas dos semanas: basta con renovarlo una vez por semana.
        $print = md5((string) json_encode([$live, tempora_hours($settings)['on'] ? $now->format('o-W') : '']));
        if (self::host()->get('tempora_print') !== $print) {
            self::host()->set('tempora_print', $print);
            self::host()->purge();
        }
    }

    /* Ver una campaña antes de su fecha. El panel y la web no siempre comparten sesión: el enlace va firmado y dura uno o dos días. */

    /** Esa página no se debe guardar en caché. */
    public static function isPreview(): bool
    {
        return self::mayPreview();
    }

    public static function previewKey(string $campaign, int $day): string
    {
        return substr(hash_hmac('sha256', 'tempora-preview|' . $campaign . '|' . $day, self::host()->secret()), 0, 24);
    }

    public static function mayPreview(): bool
    {
        $campaign = $_GET['tempora_preview'] ?? null;
        $key = $_GET['tempora_key'] ?? null;
        $today = intdiv(time(), DAY_IN_SECONDS);

        return is_string($campaign) && is_string($key) && self::host()->secret() !== ''
            && (hash_equals(self::previewKey($campaign, $today), $key) || hash_equals(self::previewKey($campaign, $today - 1), $key));
    }

    /* Avisos entre partes */

    public static function on(string $hook, callable $do, int $priority): void
    {
        self::$actions[$hook][] = [$priority, $do];
    }

    public static function run(string $hook, mixed ...$args): void
    {
        $list = self::$actions[$hook] ?? [];
        usort($list, static fn (array $a, array $b): int => $a[0] <=> $b[0]);
        $before = self::$doing;
        self::$doing = $hook;
        try {
            foreach ($list as [, $do]) {
                $do(...$args);
            }
        } finally {
            self::$doing = $before;
        }
    }

    /* Archivos */

    public static function style(string $handle, string $url, string $version): void
    {
        self::$assets['style'][$handle] = '<link rel="stylesheet" href="' . self::versioned($url, $version) . '" />';
    }

    /** La hoja de la web es pequeña: va escrita en la página y no hay que esperar otra descarga. */
    public static function inlineStyle(string $handle): void
    {
        self::$assets['style'][$handle] = '<style' . self::nonce() . '>' . file_get_contents(ROOT . '/assets/front.css') . '</style>';
    }

    public static function script(string $handle, string $url, string $version): void
    {
        self::$assets['script'][$handle] = '<script defer src="' . self::versioned($url, $version) . '"' . self::nonce() . '></script>';
    }

    /** Código que va justo antes de un archivo ya pedido. */
    public static function before(string $handle, string $code): void
    {
        self::$assets['script'][$handle] = self::inlineScript($code) . (self::$assets['script'][$handle] ?? '');
    }

    public static function inlineScript(string $code): string
    {
        return '<script' . self::nonce() . '>' . str_replace('</', '<\/', $code) . '</script>';
    }

    private static function versioned(string $url, string $version): string
    {
        return esc_url($url . (str_contains($url, '?') ? '&' : '?') . 'v=' . $version);
    }

    private static function nonce(): string
    {
        $nonce = self::host()->nonce();

        return $nonce === '' ? '' : ' nonce="' . esc_attr($nonce) . '"';
    }
}
