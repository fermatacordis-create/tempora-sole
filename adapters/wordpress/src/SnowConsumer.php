<?php

declare(strict_types=1);

namespace Tempora\Adapters\WordPress;

use Tempora\Actions\ActionMessage;

final class SnowConsumer
{
    private bool $requested = false;

    /** Suscriptor del Action Bus. Lo que no acepta, lo ignora en silencio. */
    public function __invoke(ActionMessage $message): void
    {
        if ($this->accepts($message)) {
            $this->requested = true;
        }
    }

    public function isRequested(): bool
    {
        return $this->requested;
    }

    public function accepts(ActionMessage $message): bool
    {
        return $message->action === 'effect.snow'
            && $message->mode === 'persistent'
            && $message->durationMs === 0;
    }

    /**
     * @param list<ActionMessage> $messages
     * @return list<ActionMessage>
     */
    public function filter(array $messages): array
    {
        return array_values(array_filter(
            $messages,
            fn (ActionMessage $message): bool => $this->accepts($message)
        ));
    }
}
