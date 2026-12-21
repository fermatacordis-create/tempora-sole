<?php

declare(strict_types=1);

namespace NotoriusVision\Tempora\Cron;

use NotoriusVision\Tempora\Model\MagentoHost;
use NotoriusVision\Tempora\Model\Prices;
use Tempora\Web\Kit;

/** Con Varnish, renueva las páginas guardadas cuando algo empieza o acaba. */
class Refresh
{
    public function __construct(private readonly MagentoHost $host, private readonly Prices $prices) {}

    public function execute(): void
    {
        $this->host->start(false);
        $this->prices->refresh();
        Kit::refresh();
    }
}
