<?php
/**
 * Tempora SOLΞ para PrestaShop: avisos, campañas, efectos, descuentos y horario que aparecen y se van solos en sus fechas.
 *
 * @author    Notorius Vision · OPNV Systems
 * @license   https://www.gnu.org/licenses/gpl-2.0.html GPL-2.0-or-later
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

if (PHP_VERSION_ID >= 80100) {
    require_once __DIR__ . '/engine/boot.php';
    require_once __DIR__ . '/classes/TemporaHost.php';
    require_once __DIR__ . '/classes/TemporaPrices.php';
}

class Tempora extends Module
{
    private const HOOKS = ['actionOutputHTMLBefore', 'actionDispatcherBefore', 'actionProductPriceCalculation', 'actionProductSearchProviderRunQueryAfter'];

    /** Donde se compra o se entra a la cuenta no se pone nada. */
    private const QUIET = ['cart', 'order', 'order-confirmation', 'order-opc', 'authentication', 'registration', 'password', 'my-account', 'identity', 'address', 'addresses', 'history', 'order-detail', 'order-slip', 'order-follow', 'discount', 'guest-tracking'];

    public function __construct()
    {
        $this->name = 'tempora';
        $this->tab = 'front_office_features';
        $this->version = '0.3.0';
        $this->author = 'Notorius Vision · OPNV Systems';
        $this->need_instance = 0;
        $this->bootstrap = true;
        $this->ps_versions_compliancy = ['min' => '8.0.0', 'max' => '9.99.99'];
        $this->tabs = [['class_name' => 'AdminTempora', 'name' => 'Tempora', 'visible' => true, 'parent_class_name' => 'IMPROVE', 'icon' => 'schedule']];
        parent::__construct();

        $this->displayName = 'Tempora SOLΞ';
        // El catálogo es el mismo en todos los sistemas: engine/languages/.
        $text = 'When time activates the experience. Notices, campaigns, effects, discounts and opening hours that appear and go away by themselves on their dates.';
        $locale = isset($this->context->language) ? (string) $this->context->language->locale : '';
        $this->description = defined('_PS_ADMIN_DIR_') && PHP_VERSION_ID >= 80100 ? (new Tempora\Web\Catalogue(__DIR__ . '/engine/languages', $locale))->text($text) : $text;
    }

    public function install()
    {
        if (PHP_VERSION_ID < 80100) {
            $this->_errors[] = 'Tempora needs PHP 8.1 or later.';

            return false;
        }

        return parent::install()
            && $this->registerHooks()
            && Db::getInstance()->execute('CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'tempora_store` (`name` VARCHAR(100) NOT NULL PRIMARY KEY, `value` LONGTEXT NOT NULL) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4');
    }

    public function registerHooks(): bool
    {
        foreach (self::HOOKS as $hook) {
            if (!$this->registerHook($hook)) {
                return false;
            }
        }

        return true;
    }

    public function uninstall()
    {
        // La agenda se conserva por si se vuelve, salvo que en Ajustes se haya marcado borrarla.
        $settings = (new TemporaHost($this->context))->get('tempora_settings');
        if (!empty($settings['wipe'])) {
            Db::getInstance()->execute('DROP TABLE IF EXISTS `' . _DB_PREFIX_ . 'tempora_store`');
        }

        return parent::uninstall();
    }

    /** «Configurar», en la lista de módulos. */
    public function getContent()
    {
        Tools::redirectAdmin($this->context->link->getAdminLink('AdminTempora'));
    }

    /** Antes de montar la página: ¿ha empezado o acabado algún descuento desde la última visita? */
    public function hookActionDispatcherBefore($params)
    {
        try {
            TemporaPrices::refresh();
        } catch (Throwable $e) {
            // Ante la duda, la tienda sigue con sus precios.
        }
    }

    /** PrestaShop acaba de calcular un precio. */
    public function hookActionProductPriceCalculation($params)
    {
        try {
            TemporaPrices::apply($params);
        } catch (Throwable $e) {
            // Ante la duda, la tienda cobra su precio normal.
        }
    }

    /** La lista de productos ya está buscada. */
    public function hookActionProductSearchProviderRunQueryAfter($params)
    {
        try {
            TemporaPrices::onSale($params['query'], $params['result']);
        } catch (Throwable $e) {
            // Se queda la lista de PrestaShop.
        }
    }

    /** La página ya está montada: se le añade lo que toca hoy. */
    public function hookActionOutputHTMLBefore($params)
    {
        $page = isset($this->context->controller->php_self) ? (string) $this->context->controller->php_self : '';
        if (defined('_PS_ADMIN_DIR_') || in_array($page, self::QUIET, true) || !empty($this->context->controller->ajax) || !is_string($params['html'] ?? null)) {
            return;
        }
        try {
            Tempora\Web\Kit::start(new TemporaHost($this->context));
            if (Tempora\Web\Kit::isPreview()) {
                header('Cache-Control: no-store, private');
            }
            $params['html'] = Tempora\Web\Kit::front($params['html']);
        } catch (Throwable $e) {
            // Un adorno nunca tumba la tienda.
        }
    }
}
