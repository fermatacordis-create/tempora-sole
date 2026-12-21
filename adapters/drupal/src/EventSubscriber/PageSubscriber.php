<?php

declare(strict_types=1);

namespace Drupal\tempora\EventSubscriber;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\PageCache\ResponsePolicy\KillSwitch;
use Drupal\Core\Render\HtmlResponse;
use Drupal\Core\Routing\AdminContext;
use Drupal\tempora\DrupalHost;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Tempora\Web\Kit;

/**
 * Añade a cada página de la web lo que toca hoy.
 */
final class PageSubscriber implements EventSubscriberInterface {

  /**
   * Donde se compra o se entra a la cuenta no se pone nada.
   */
  private const QUIET = '/^(user\.|commerce_cart\.|commerce_checkout\.|commerce_payment\.|entity\.user\.)/';

  public function __construct(
    private readonly DrupalHost $host,
    private readonly AdminContext $adminContext,
    private readonly KillSwitch $killSwitch,
  ) {}

  public static function getSubscribedEvents(): array {
    // Con la página ya montada y antes de que BigPipe la reparta en trozos.
    return [KernelEvents::RESPONSE => ['onResponse', -50]];
  }

  public function onResponse(ResponseEvent $event): void {
    $response = $event->getResponse();
    if (!$event->isMainRequest() || !$response instanceof HtmlResponse || $this->adminContext->isAdminRoute()
      || preg_match(self::QUIET, (string) $event->getRequest()->attributes->get('_route')) === 1) {
      return;
    }
    try {
      $this->host->start(FALSE);
      $response->addCacheableDependency((new CacheableMetadata())->setCacheTags([DrupalHost::CACHE_TAG]));
      if (Kit::isPreview()) {
        $this->killSwitch->trigger();
        $response->headers->set('Cache-Control', 'no-store, private');
      }
      $response->setContent(Kit::front((string) $response->getContent()));
    }
    catch (\Throwable) {
      // Un adorno nunca tumba la web.
    }
  }

}
