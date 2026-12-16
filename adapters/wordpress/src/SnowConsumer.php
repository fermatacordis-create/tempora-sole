<?php

declare(strict_types=1);

namespace Tempora\Adapters\WordPress;

use Tempora\Actions\ActionMessage;

final class SnowConsumer
{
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
