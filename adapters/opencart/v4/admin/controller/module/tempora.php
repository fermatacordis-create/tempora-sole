<?php

namespace Opencart\Admin\Controller\Extension\Tempora\Module;

/** Pantalla de Tempora. OpenCart ya ha comprobado la sesión y el permiso de acceso. */
class Tempora extends \Opencart\System\Engine\Controller
{
    private const ROUTE = 'extension/tempora/module/tempora';

    private function host(): \TemporaOpenCartHost
    {
        require_once DIR_EXTENSION . 'tempora/system/library/tempora/OpenCartHost.php';

        return new \TemporaOpenCartHost($this->registry, self::ROUTE, 'extension/tempora/catalog/view/tempora/');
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

    public function install(): void
    {
        if (!$this->user->hasPermission('modify', 'extension/module')) {
            return;
        }
        $this->host();
        \TemporaOpenCartHost::install($this->db);
        $this->load->model('setting/event');
        $this->model_setting_event->deleteEventByCode('tempora');
        $this->model_setting_event->deleteEventByCode('tempora_menu');
        $this->model_setting_event->addEvent(['code' => 'tempora', 'description' => 'Tempora: adds the notices of the day to each page', 'trigger' => 'catalog/controller/*/after', 'action' => 'extension/tempora/event/tempora.page', 'status' => true, 'sort_order' => 1000]);
        $this->model_setting_event->addEvent(['code' => 'tempora_menu', 'description' => 'Tempora: entry in the menu', 'trigger' => 'admin/view/common/column_left/before', 'action' => 'extension/tempora/event/tempora.menu', 'status' => true, 'sort_order' => 1]);
    }

    public function uninstall(): void
    {
        if (!$this->user->hasPermission('modify', 'extension/module')) {
            return;
        }
        $this->host()->uninstall();
        $this->load->model('setting/event');
        $this->model_setting_event->deleteEventByCode('tempora');
        $this->model_setting_event->deleteEventByCode('tempora_menu');
    }
}
