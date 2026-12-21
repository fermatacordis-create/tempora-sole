<?php
/**
 * Lo que Tempora necesita de PrestaShop.
 *
 * @author    Notorius Vision · OPNV Systems
 * @license   https://www.gnu.org/licenses/gpl-2.0.html GPL-2.0-or-later
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class TemporaHost implements Tempora\Web\Host
{
    /** @var Context */
    private $context;

    /** @var array<string, mixed>|null */
    private static $store = null;

    public function __construct(Context $context)
    {
        $this->context = $context;
    }

    public function get(string $key): mixed
    {
        if (self::$store === null) {
            self::$store = [];
            foreach (Db::getInstance()->executeS('SELECT `name`, `value` FROM `' . _DB_PREFIX_ . 'tempora_store`') ?: [] as $row) {
                self::$store[$row['name']] = json_decode($row['value'], true);
            }
        }

        return self::$store[$key] ?? null;
    }

    public function set(string $key, mixed $value): void
    {
        $this->get($key);
        $table = '`' . _DB_PREFIX_ . 'tempora_store`';
        if ($value === null) {
            unset(self::$store[$key]);
            Db::getInstance()->execute('DELETE FROM ' . $table . " WHERE `name` = '" . pSQL($key) . "'");

            return;
        }
        self::$store[$key] = $value;
        // pSQL(…, true) escapa sin quitar etiquetas: el texto ya viene limpio y aquí es JSON.
        $json = pSQL((string) json_encode($value, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE), true);
        Db::getInstance()->execute('REPLACE INTO ' . $table . " (`name`, `value`) VALUES ('" . pSQL($key) . "', '" . $json . "')");
    }

    public function locale(): string
    {
        return isset($this->context->language) ? (string) $this->context->language->locale : 'en-US';
    }

    public function timezone(): string
    {
        return (string) Configuration::get('PS_TIMEZONE');
    }

    public function homeUrl(): string
    {
        // Con varios idiomas, «/» salta a «/es/» y por el camino pierde el enlace firmado.
        return $this->context->link->getPageLink('index', true, $this->context->language->id ?? null);
    }

    public function adminUrl(array $args): string
    {
        return $this->context->link->getAdminLink('AdminTempora', true, [], $args);
    }

    public function assetUrl(string $file): string
    {
        return __PS_BASE_URI__ . 'modules/tempora/engine/assets/' . $file;
    }

    public function tokenField(): string
    {
        return '<input type="hidden" name="tempora_token" value="' . $this->token() . '" />';
    }

    public function tokenIsValid(): bool
    {
        return is_string($_POST['tempora_token'] ?? null) && hash_equals($this->token(), $_POST['tempora_token']);
    }

    private function token(): string
    {
        return hash_hmac('sha256', 'tempora|' . $this->userId() . '|' . ($this->context->cookie->session_token ?? ''), _COOKIE_KEY_);
    }

    public function userId(): string
    {
        return (string) (int) ($this->context->employee->id ?? 0);
    }

    public function secret(): string
    {
        return _COOKIE_KEY_;
    }

    public function purge(): void
    {
        // PrestaShop no guarda páginas enteras; los módulos de caché pueden escuchar este aviso.
        Hook::exec('actionTemporaSettingsSaved');
    }

    public function nonce(): string
    {
        return '';
    }
}
