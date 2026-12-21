<?php

declare(strict_types=1);

namespace Drupal\tempora\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Render\Markup;
use Drupal\tempora\DrupalHost;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Tempora\Web\Denied;
use Tempora\Web\Kit;

/**
 * Pantalla de Tempora. Drupal ya ha comprobado el permiso.
 */
final class AdminController extends ControllerBase {

  public function __construct(private readonly DrupalHost $host) {}

  public static function create(ContainerInterface $container): self {
    return new self($container->get('tempora.host'));
  }

  public function page(Request $request): array|RedirectResponse {
    $this->host->start(TRUE);
    if ($request->isMethod('POST')) {
      try {
        return new RedirectResponse(Kit::post(), 303);
      }
      catch (Denied $e) {
        throw new AccessDeniedHttpException('Tempora: ' . $e->getMessage(), $e);
      }
    }

    // Cada dato va ya escapado: las pantallas son las mismas que en WordPress.
    return ['#markup' => Markup::create(Kit::admin()), '#cache' => ['max-age' => 0]];
  }

}
