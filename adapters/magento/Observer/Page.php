<?php

declare(strict_types=1);

namespace NotoriusVision\Tempora\Observer;

use Magento\Framework\App\Response\Http as Response;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use NotoriusVision\Tempora\Model\MagentoHost;
use Tempora\Web\Kit;

/** Añade a cada página lo que toca hoy, también a las que salen de la caché de Magento: siempre va al día. */
class Page implements ObserverInterface
{
    /** Donde se compra o se entra a la cuenta no se pone nada. */
    private const QUIET = ['checkout', 'customer', 'multishipping', 'paypal', 'sales', 'vault', 'wishlist'];

    public function __construct(private readonly MagentoHost $host) {}

    public function execute(Observer $observer): void
    {
        $request = $observer->getEvent()->getData('request');
        $response = $observer->getEvent()->getData('response');
        // Las páginas que salen de la caché no pasan por el enrutador: se mira la dirección.
        $module = explode('/', trim((string) $request?->getPathInfo(), '/'))[0];
        if (!$response instanceof Response || $request->isAjax() || in_array($module, self::QUIET, true)) {
            return;
        }
        $html = (string) $response->getContent();
        if (stripos(substr($html, 0, 1000), '<html') === false) {
            return;
        }
        try {
            $this->host->start(false);
            if (Kit::isPreview()) {
                $response->setNoCacheHeaders();
            }
            $this->host->designFrom($html);
            $response->setContent(Kit::front($html));
        } catch (\Throwable) {
            // Un adorno nunca tumba la tienda.
        }
    }
}
