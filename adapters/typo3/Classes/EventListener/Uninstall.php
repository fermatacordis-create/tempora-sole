<?php

declare(strict_types=1);

namespace NotoriusVision\Tempora\EventListener;

use NotoriusVision\Tempora\Typo3Host;
use TYPO3\CMS\Core\Package\Event\AfterPackageDeactivationEvent;

/** La agenda se conserva por si se vuelve, salvo que en Ajustes se haya marcado borrarla. */
final class Uninstall
{
    public function __construct(private readonly Typo3Host $host) {}

    public function __invoke(AfterPackageDeactivationEvent $event): void
    {
        if ($event->getPackageKey() === 'tempora' && !empty($this->host->get('tempora_settings')['wipe'])) {
            $this->host->forget();
        }
    }
}
