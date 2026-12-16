<?php

declare(strict_types=1);

namespace Tempora\Adapters\WordPress;

use Tempora\Actions\ActionMessage;

/** Suscriptor del Action Bus para una sola acción persistente y sin límite. Lo demás lo ignora en silencio. */
abstract class PersistentConsumer
{
    protected const ACTION = '';

    /** @var list<string> */
    private array $eventIds = [];

    public function __invoke(ActionMessage $message): void
    {
        if ($this->accepts($message) && !in_array($message->eventId, $this->eventIds, true)) {
            $this->eventIds[] = $message->eventId;
        }
    }

    public function accepts(ActionMessage $message): bool
    {
        return $message->action === static::ACTION
            && $message->mode === 'persistent'
            && $message->durationMs === 0;
    }

    public function isRequested(): bool
    {
        return $this->eventIds !== [];
    }

    /** @return list<string> eventos que la han pedido */
    public function eventIds(): array
    {
        return $this->eventIds;
    }
}
