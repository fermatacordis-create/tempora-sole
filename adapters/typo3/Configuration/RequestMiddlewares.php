<?php

use NotoriusVision\Tempora\Middleware\Page;

// Por dentro del que escribe la longitud y del que escribe los permisos (CSP): la página ya sale completa.
return [
    'frontend' => [
        'notoriusvision/tempora' => [
            'target' => Page::class,
            'after' => ['typo3/cms-frontend/content-length-headers', 'typo3/cms-frontend/csp-headers', 'typo3/cms-frontend/prepare-tsfe-rendering'],
        ],
    ],
];
