<?php

/**
 * Lo que Tempora necesita de OpenCart. El mismo archivo sirve para la 3 y la 4.
 *
 * @license GPL-2.0-or-later
 */

require_once __DIR__ . '/engine/boot.php';
require_once __DIR__ . '/TemporaPrices.php';

final class TemporaOpenCartHost implements Tempora\Web\Host, Tempora\Web\Shop
{
    /** Cambia cuando cambian los avisos que Tempora pide a OpenCart. */
    private const EVENTS = 2;

    /** @var array<string, mixed>|null */
    private static ?array $store = null;

    /** @param string $route pantalla del panel @param string $assets carpeta pública, desde la raíz de la tienda */
    public function __construct(private object $registry, private string $route, private string $assets) {}

    public function install(): void
    {
        $db = $this->registry->get('db');
        $db->query('CREATE TABLE IF NOT EXISTS `' . DB_PREFIX . 'tempora_store` (`name` VARCHAR(100) NOT NULL PRIMARY KEY, `value` LONGTEXT NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        $db->query('INSERT IGNORE INTO `' . DB_PREFIX . "tempora_store` (`name`, `value`) VALUES ('secret', '\"" . bin2hex(random_bytes(24)) . "\"')");
        $this->events();
    }

    /** Los avisos que pide Tempora. Quien venga de una versión anterior los tiene al abrir el panel. */
    public function refreshEvents(): void
    {
        try {
            if ($this->get('tempora_events') !== self::EVENTS) {
                $this->events();
            }
        } catch (Throwable) {
            // El menú del panel sale igual.
        }
    }

    private function events(): void
    {
        $four = version_compare(VERSION, '4.0', '>=');
        $shop = $four ? 'extension/tempora/event/tempora.' : 'extension/module/tempora/';
        $model = 'catalog/model/catalog/product' . ($four ? '.' : '/') . 'get*/after';
        $list = [
            ['tempora', 'catalog/controller/*/before', 'start', 0, 'the discounts of the day are ready'],
            ['tempora', $model, 'price', 1000, 'discounts in products and lists'],
            ['tempora', 'catalog/controller/*/after', 'page', 1000, 'adds the notices of the day to each page'],
            ['tempora_menu', 'admin/view/common/column_left/before', 'menu', 1, 'entry in the menu'],
        ];
        if ($four) {
            $list[] = ['tempora', 'catalog/model/extension/opencart/module/*/after', 'price', 1000, 'discounts in the lists of the home page'];
        }
        $this->removeEvents();
        $db = $this->registry->get('db');
        foreach ($list as [$code, $trigger, $method, $order, $text]) {
            $db->query('INSERT INTO `' . DB_PREFIX . "event` SET `code` = '" . $code . "', `trigger` = '" . $trigger . "', `action` = '" . $shop . $method . "', `status` = 1, `sort_order` = " . $order . ($four ? ", `description` = 'Tempora: " . $text . "'" : ''));
        }
        $this->set('tempora_events', self::EVENTS);
    }

    private function removeEvents(): void
    {
        $this->registry->get('db')->query('DELETE FROM `' . DB_PREFIX . "event` WHERE `code` IN ('tempora', 'tempora_menu')");
    }

    /** La agenda se conserva por si se vuelve, salvo que en Ajustes se haya marcado borrarla. */
    public function uninstall(): void
    {
        $this->removeEvents();
        $this->set('tempora_events', null);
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

    /* La tienda */

    public function products(array $ids): array
    {
        return $ids === [] ? [] : $this->productNames('p.`product_id` IN (' . implode(',', array_map('intval', $ids)) . ')', count($ids));
    }

    public function findProducts(string $text): array
    {
        // OpenCart guarda los nombres con «&amp;» y «&quot;».
        $text = $this->registry->get('db')->escape(addcslashes(htmlspecialchars($text, ENT_COMPAT, 'UTF-8'), '\\%_'));

        return $this->productNames("(pd.`name` LIKE '%" . $text . "%' OR p.`model` LIKE '%" . $text . "%')", 20);
    }

    /** @return array<int, string> */
    private function productNames(string $where, int $limit): array
    {
        $names = [];
        $rows = $this->registry->get('db')->query('SELECT p.`product_id`, p.`model`, pd.`name` FROM `' . DB_PREFIX . 'product` p
            INNER JOIN `' . DB_PREFIX . 'product_description` pd ON pd.`product_id` = p.`product_id` AND pd.`language_id` = ' . $this->languageId() . '
            WHERE ' . $where . ' ORDER BY pd.`name`, p.`product_id` LIMIT ' . $limit)->rows;
        foreach ($rows as $row) {
            // Con su modelo: puede haber dos con el mismo nombre.
            $names[(int) $row['product_id']] = $this->plain($row['name'] . ' (' . ((string) $row['model'] !== '' ? $row['model'] : '#' . $row['product_id']) . ')');
        }

        return $names;
    }

    /** Con el camino entero, como en el panel de OpenCart. */
    public function categories(): array
    {
        $names = [];
        $rows = $this->registry->get('db')->query('SELECT cp.`category_id`, GROUP_CONCAT(cd.`name` ORDER BY cp.`level` SEPARATOR \' > \') AS `name` FROM `' . DB_PREFIX . 'category_path` cp
            INNER JOIN `' . DB_PREFIX . 'category_description` cd ON cd.`category_id` = cp.`path_id` AND cd.`language_id` = ' . $this->languageId() . '
            GROUP BY cp.`category_id` ORDER BY `name`')->rows;
        foreach ($rows as $row) {
            $names[(int) $row['category_id']] = $this->plain($row['name']);
        }

        return $names;
    }

    public function productUrl(int $id): string
    {
        // En el panel no hay direcciones amigables, pero esta siempre vale.
        return defined('HTTP_CATALOG') ? HTTP_CATALOG . 'index.php?route=product/product&product_id=' . $id
            : html_entity_decode((string) $this->registry->get('url')->link('product/product', 'product_id=' . $id, true));
    }

    private function languageId(): int
    {
        return (int) $this->registry->get('config')->get('config_language_id');
    }

    private function plain(string $text): string
    {
        return html_entity_decode($text, ENT_QUOTES, 'UTF-8');
    }

    /* Lo que hacen igual las dos versiones */

    /** Respuesta del buscador de productos, o null si no se está buscando. */
    public function search(): ?string
    {
        Tempora\Web\Kit::start($this, true);

        return Tempora\Web\Kit::search();
    }

    public function start(): void
    {
        TemporaPrices::start($this->registry, $this);
    }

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
