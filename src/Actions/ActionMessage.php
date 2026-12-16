<?php

declare(strict_types=1);

namespace Tempora\Actions;

final readonly class ActionMessage
{
    public function __construct(
        public string $eventId,
        public string $action,
        public string $mode,
        public int $durationMs,
        public array $context = [],
    ) {}

    /**
     * @return array{event_id:string,action:string,mode:string,duration_ms:int,context:array}
     */
    public function toArray(): array
    {
        return [
            'event_id' => $this->eventId,
            'action' => $this->action,
            'mode' => $this->mode,
            'duration_ms' => $this->durationMs,
            'context' => $this->context,
        ];
    }
}
