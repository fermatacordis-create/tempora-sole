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
        $host = $this->host();
        $found = $host->search();
        if ($found !== null) {
            $this->response->addHeader('Content-Type: application/json');
            $this->response->setOutput($found);

            return;
        }
        $this->document->setTitle('Tempora SOLΞ');
        $go = '';
        $html = $host->screen($this->user->hasPermission('modify', self::ROUTE), $go);
        if ($html === null) {
            $this->response->redirect($go, 303);
        }
        $this->response->setOutput($this->load->controller('common/header') . $this->load->controller('common/column_left') . $html . $this->load->controller('common/footer'));
    }

    /** Lo llama el menú del panel. */
    public function menu(&$route = '', &$data = []): void
    {
        $this->host()->refreshEvents();
        if (isset($data['menus']) && $this->user->hasPermission('access', self::ROUTE)) {
            $data['menus'][] = ['id' => 'menu-tempora', 'icon' => 'fa-clock-o', 'name' => 'Tempora', 'href' => $this->url->link(self::ROUTE, 'user_token=' . $this->session->data['user_token'], true), 'children' => []];
        }
    }

    public function install(): void
    {
        if (!$this->user->hasPermission('modify', 'extension/extension/module')) {
            return;
        }
        $this->host()->install();
    }

    public function uninstall(): void
    {
        if (!$this->user->hasPermission('modify', 'extension/extension/module')) {
            return;
        }
        $this->host()->uninstall();
    }
}
