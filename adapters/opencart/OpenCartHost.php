<?php

/**
 * Lo que Tempora necesita de OpenCart. El mismo archivo sirve para la 3 y la 4.
 *
 * @license GPL-2.0-or-later
 */

require_once __DIR__ . '/engine/boot.php';

final class TemporaOpenCartHost implements Tempora\Web\Host
{
    /** @var array<string, mixed>|null */
    private static ?array $store = null;

    /** @param string $route pantalla del panel @param string $assets carpeta pública, desde la raíz de la tienda */
    public function __construct(private object $registry, private string $route, private string $assets) {}

    public static function install(object $db): void
    {
        $db->query('CREATE TABLE IF NOT EXISTS `' . DB_PREFIX . 'tempora_store` (`name` VARCHAR(100) NOT NULL PRIMARY KEY, `value` LONGTEXT NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        $db->query('INSERT IGNORE INTO `' . DB_PREFIX . "tempora_store` (`name`, `value`) VALUES ('secret', '\"" . bin2hex(random_bytes(24)) . "\"')");
    }

    /** La agenda se conserva por si se vuelve, salvo que en Ajustes se haya marcado borrarla. */
    public function uninstall(): void
    {
        if (!empty($this->get('tempora_settings')['wipe'])) {
            $this->registry->get('db')->query('DROP TABLE IF EXISTS `' . DB_PREFIX . 'tempora_store`');
        }
    }

    public function get(string $key): mixed
    {
        if (self::$store === null) {
            self::$store = [];
            foreach ($this->registry->get('db')->query('SELECT `name`, `value` FROM `' . DB_PREFIX . 'tempora_store`')->rows as $row) {
                self::$store[$row['name']] = json_decode($row['value'], true);
            }
        }

        return self::$store[$key] ?? null;
    }

    public function set(string $key, mixed $value): void
    {
        $this->get($key);
        $db = $this->registry->get('db');
        if ($value === null) {
            unset(self::$store[$key]);
            $db->query('DELETE FROM `' . DB_PREFIX . "tempora_store` WHERE `name` = '" . $db->escape($key) . "'");

            return;
        }
        self::$store[$key] = $value;
        $json = (string) json_encode($value, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        $db->query('REPLACE INTO `' . DB_PREFIX . "tempora_store` (`name`, `value`) VALUES ('" . $db->escape($key) . "', '" . $db->escape($json) . "')");
    }

    public function locale(): string
    {
        $code = (string) $this->registry->get('language')->get('code');

        return $code === '' || $code === 'code' ? 'en' : $code;
    }

    /** OpenCart ya ha puesto la zona horaria de la tienda. */
    public function timezone(): string
    {
        return date_default_timezone_get();
    }

    public function homeUrl(): string
    {
        return defined('HTTP_CATALOG') ? HTTP_CATALOG : ((string) $this->registry->get('config')->get('config_url') ?: HTTP_SERVER);
    }

    public function adminUrl(array $args): string
    {
        $query = http_build_query(['user_token' => (string) ($this->registry->get('session')->data['user_token'] ?? '')] + $args);

        return html_entity_decode((string) $this->registry->get('url')->link($this->route, $query, true));
    }

    public function assetUrl(string $file): string
    {
        return $this->homeUrl() . $this->assets . $file;
    }

    public function tokenField(): string
    {
        $session = $this->registry->get('session');
        $session->data['tempora_token'] ??= bin2hex(random_bytes(16));

        return '<input type="hidden" name="tempora_token" value="' . $session->data['tempora_token'] . '" />';
    }

    public function tokenIsValid(): bool
    {
        $token = $this->registry->get('session')->data['tempora_token'] ?? '';

        return is_string($token) && $token !== '' && is_string($_POST['tempora_token'] ?? null) && hash_equals($token, $_POST['tempora_token']);
    }

    public function userId(): string
    {
        return (string) (int) $this->registry->get('user')?->getId();
    }

    public function secret(): string
    {
        return (string) $this->get('secret');
    }

    /** OpenCart no guarda páginas enteras. */
    public function purge(): void {}

    public function nonce(): string
    {
        return '';
    }

    /* Lo que hacen igual las dos versiones */

    /** Pantalla del panel. Devuelve el código, o null si hay que ir a $go. */
    public function screen(bool $may, string &$go): ?string
    {
        Tempora\Web\Kit::start($this, true);
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
            try {
                $go = $may ? Tempora\Web\Kit::post() : $this->adminUrl([]);
            } catch (Tempora\Web\Denied) {
                $go = $this->adminUrl([]);
            }

            return null;
        }

        return '<div id="content"><div class="page-header"><div class="container-fluid"><h1>Tempora SOLΞ</h1></div></div><div class="container-fluid">' . Tempora\Web\Kit::admin() . '</div></div>';
    }

    /** Añade a la página ya montada lo que toca hoy. */
    public function page(): void
    {
        static $done = false;
        $response = $this->registry->get('response');
        $html = (string) $response->getOutput();
        if ($done || stripos($html, '</body>') === false) {
            return;
        }
        $done = true;
        $get = $this->registry->get('request')->get;
        // Donde se compra o se entra a la cuenta no se pone nada.
        if (preg_match('~^(account|checkout|affiliate)/|/payment/~', (string) ($get['route'] ?? '')) === 1) {
            return;
        }
        try {
            Tempora\Web\Kit::start($this);
            $response->setOutput(Tempora\Web\Kit::front($html));
        } catch (Throwable) {
            // Un adorno nunca tumba la tienda.
        }
    }
}
