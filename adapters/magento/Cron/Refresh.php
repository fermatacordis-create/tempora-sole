<?php

declare(strict_types=1);

namespace NotoriusVision\Tempora\Cron;

use NotoriusVision\Tempora\Model\MagentoHost;
use Tempora\Web\Kit;

/** Con Varnish, renueva las páginas guardadas cuando algo empieza o acaba. */
class Refresh
{
    public function __construct(private readonly MagentoHost $host) {}

    public function execute(): void
    {
        $this->host->start(false);
        Kit::refresh();
    }
}
