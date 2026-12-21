<?php

namespace Opencart\Catalog\Controller\Extension\Tempora\Event;

/** Se llama al acabar cada parte de la página; solo actúa cuando ya está entera. */
class Tempora extends \Opencart\System\Engine\Controller
{
    public function page(): void
    {
        require_once DIR_EXTENSION . 'tempora/system/library/tempora/OpenCartHost.php';
        (new \TemporaOpenCartHost($this->registry, 'extension/tempora/module/tempora', 'extension/tempora/catalog/view/tempora/'))->page();
    }
}
