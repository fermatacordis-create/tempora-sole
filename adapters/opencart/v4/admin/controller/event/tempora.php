<?php

namespace Opencart\Admin\Controller\Extension\Tempora\Event;

/** Tempora en el menú, para quien tiene permiso. */
class Tempora extends \Opencart\System\Engine\Controller
{
    public function menu(string &$route = '', array &$data = []): void
    {
        if (isset($data['menus']) && $this->user->hasPermission('access', 'extension/tempora/module/tempora')) {
            $data['menus'][] = ['id' => 'menu-tempora', 'icon' => 'fa-solid fa-clock', 'name' => 'Tempora', 'href' => $this->url->link('extension/tempora/module/tempora', 'user_token=' . $this->session->data['user_token']), 'children' => []];
        }
    }
}
