<?php

declare(strict_types=1);

namespace NotoriusVision\Tempora\Controller;

use NotoriusVision\Tempora\Typo3Host;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Tempora\Web\Denied;
use Tempora\Web\Kit;
use TYPO3\CMS\Backend\Template\ModuleTemplateFactory;
use TYPO3\CMS\Core\Http\HtmlResponse;
use TYPO3\CMS\Core\Http\RedirectResponse;

/** Pantalla de Tempora. TYPO3 ya ha comprobado la sesión, el permiso y la clave de la dirección. */
final class AdminController
{
    public function __construct(private readonly Typo3Host $host, private readonly ModuleTemplateFactory $templates) {}

    public function page(ServerRequestInterface $request): ResponseInterface
    {
        $this->host->start(true, $request);
        if ($request->getMethod() === 'POST') {
            try {
                return new RedirectResponse(Kit::post(), 303);
            } catch (Denied) {
                return new HtmlResponse('Tempora: invalid request. Go back, reload the page and try again.', 403);
            }
        }
        $view = $this->templates->create($request);
        $view->setTitle('Tempora SOLΞ');
        $view->assign('html', Kit::admin());

        return $view->renderResponse('Schedule');
    }
}
