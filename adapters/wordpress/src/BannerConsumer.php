<?php

declare(strict_types=1);

namespace Tempora\Adapters\WordPress;

final class BannerConsumer extends PersistentConsumer
{
    protected const ACTION = 'content.banner';
}
