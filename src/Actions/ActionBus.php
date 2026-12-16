<?php

declare(strict_types=1);

namespace Tempora\Actions;

final class ActionBus
{
    /** @var list<callable(ActionMessage): void> */
    private array $consumers = [];

    public function subscribe(callable $consumer): void
    {
        $this->consumers[] = $consumer;
    }

    public function emit(ActionMessage $message): void
    {
        foreach ($this->consumers as $consumer) {
            $consumer($message);
        }
    }

    public function consumerCount(): int
    {
        return count($this->consumers);
    }
}
