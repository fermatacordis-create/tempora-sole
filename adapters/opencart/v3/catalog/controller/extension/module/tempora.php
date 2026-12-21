<?php

/** Se llama al acabar cada parte de la página; solo actúa cuando ya está entera. */
class ControllerExtensionModuleTempora extends Controller
{
    public function page(): void
    {
        require_once DIR_SYSTEM . 'library/tempora/OpenCartHost.php';
        (new TemporaOpenCartHost($this->registry, 'extension/module/tempora', 'catalog/view/javascript/tempora/'))->page();
    }
}
