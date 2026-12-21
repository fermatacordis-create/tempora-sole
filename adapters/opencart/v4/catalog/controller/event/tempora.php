<?php

namespace Opencart\Catalog\Controller\Extension\Tempora\Event;

/** Lo que OpenCart avisa desde la tienda. */
class Tempora extends \Opencart\System\Engine\Controller
{
    private function host(): \TemporaOpenCartHost
    {
        require_once DIR_EXTENSION . 'tempora/system/library/tempora/OpenCartHost.php';

        return new \TemporaOpenCartHost($this->registry, 'extension/tempora/module/tempora', 'extension/tempora/catalog/view/tempora/');
    }

    /** Antes de montar la página. */
    public function start(): void
    {
        static $done = false;
        if (!$done) {
            $done = true;
            $this->host()->start();
        }
    }

    /** Cuando la tienda acaba de leer un producto o una lista. */
    public function price(&$route = '', &$args = [], &$output = null): void
    {
        if (class_exists('TemporaPrices', false)) {
            \TemporaPrices::model((string) $route, (array) $args, $output);
        }
    }

    /** Se llama al acabar cada parte de la página; solo actúa cuando ya está entera. */
    public function page(): void
    {
        $this->host()->page();
    }
}
