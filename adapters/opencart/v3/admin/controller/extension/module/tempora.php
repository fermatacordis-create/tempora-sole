<?php

/** Pantalla de Tempora. OpenCart ya ha comprobado la sesión y el permiso de acceso. */
class ControllerExtensionModuleTempora extends Controller
{
    private const ROUTE = 'extension/module/tempora';

    private function host(): TemporaOpenCartHost
    {
        require_once DIR_SYSTEM . 'library/tempora/OpenCartHost.php';

        return new TemporaOpenCartHost($this->registry, self::ROUTE, 'catalog/view/javascript/tempora/');
    }

    public function index(): void
    {
        $this->document->setTitle('Tempora SOLΞ');
        $go = '';
        $html = $this->host()->screen($this->user->hasPermission('modify', self::ROUTE), $go);
        if ($html === null) {
            $this->response->redirect($go, 303);
        }
        $this->response->setOutput($this->load->controller('common/header') . $this->load->controller('common/column_left') . $html . $this->load->controller('common/footer'));
    }

    /** Lo llama el menú del panel. */
    public function menu(&$route = '', &$data = []): void
    {
        if (isset($data['menus']) && $this->user->hasPermission('access', self::ROUTE)) {
            $data['menus'][] = ['id' => 'menu-tempora', 'icon' => 'fa-clock-o', 'name' => 'Tempora', 'href' => $this->url->link(self::ROUTE, 'user_token=' . $this->session->data['user_token'], true), 'children' => []];
        }
    }

    public function install(): void
    {
        if (!$this->user->hasPermission('modify', 'extension/extension/module')) {
            return;
        }
        $this->host();
        TemporaOpenCartHost::install($this->db);
        $this->load->model('setting/event');
        $this->model_setting_event->deleteEventByCode('tempora');
        $this->model_setting_event->addEvent('tempora', 'catalog/controller/*/after', 'extension/module/tempora/page', 1, 1000);
        $this->model_setting_event->addEvent('tempora', 'admin/view/common/column_left/before', 'extension/module/tempora/menu', 1, 1);
    }

    public function uninstall(): void
    {
        if (!$this->user->hasPermission('modify', 'extension/extension/module')) {
            return;
        }
        $this->host()->uninstall();
        $this->load->model('setting/event');
        $this->model_setting_event->deleteEventByCode('tempora');
    }
}
