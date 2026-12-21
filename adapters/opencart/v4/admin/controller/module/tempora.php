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

    public function install(): void
    {
        if (!$this->user->hasPermission('modify', 'extension/module')) {
            return;
        }
        $this->host()->install();
    }

    public function uninstall(): void
    {
        if (!$this->user->hasPermission('modify', 'extension/module')) {
            return;
        }
        $this->host()->uninstall();
    }
}
