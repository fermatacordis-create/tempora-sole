<?php
/**
 * Pantalla de Tempora en el panel de PrestaShop. PrestaShop ya ha comprobado la sesión, el permiso para ver y la dirección.
 *
 * @author    Notorius Vision · OPNV Systems
 * @license   https://www.gnu.org/licenses/gpl-2.0.html GPL-2.0-or-later
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class AdminTemporaController extends ModuleAdminController
{
    public function __construct()
    {
        $this->bootstrap = true;
        parent::__construct();
        $this->meta_title = 'Tempora SOLΞ';
        Tempora\Web\Kit::start(new TemporaHost($this->context), true);
    }

    public function postProcess()
    {
        $found = $this->access('view') ? Tempora\Web\Kit::search() : null;
        if ($found !== null) {
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store, private');
            exit($found);
        }
        if (!Tempora\Web\Kit::isPost()) {
            return true;
        }
        if (!$this->access('edit')) {
            $this->errors[] = $this->trans('You do not have permission to edit this.', [], 'Admin.Notifications.Error');

            return false;
        }
        try {
            Tools::redirectAdmin(Tempora\Web\Kit::post());
        } catch (Tempora\Web\Denied $e) {
            $this->errors[] = $this->trans('Invalid security token.', [], 'Admin.Notifications.Error');
        }

        return false;
    }

    public function initContent()
    {
        $this->content = Tempora\Web\Kit::admin();
        $this->context->smarty->assign('content', $this->content);
    }

    /** El título ya va en la pantalla. */
    public function initPageHeaderToolbar()
    {
        parent::initPageHeaderToolbar();
        $this->page_header_toolbar_title = 'Tempora SOLΞ';
    }
}
