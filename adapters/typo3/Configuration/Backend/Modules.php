<?php

use NotoriusVision\Tempora\Controller\AdminController;

return [
    'web_tempora' => [
        'parent' => 'web',
        'access' => 'user',
        'workspaces' => 'live',
        'inheritNavigationComponentFromMainModule' => false, // sin el árbol de páginas: aquí no se elige ninguna
        'path' => '/module/web/tempora',
        'iconIdentifier' => 'module-tempora',
        'labels' => 'LLL:EXT:tempora/Resources/Private/Language/locallang_mod.xlf',
        'routes' => ['_default' => ['target' => AdminController::class . '::page']],
    ],
];
