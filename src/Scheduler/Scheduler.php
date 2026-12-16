<?php

declare(strict_types=1);

namespace Tempora\Scheduler;

use Tempora\Actions\ActionBus;
use Tempora\Actions\ActionMessage;
use Tempora\Resolver\Occurrence;

final class Scheduler
{
    public function __construct(private ActionBus $bus) {}

    public function triggerAt(Occurrence $occurrence, Phase $phase, int $amount = 0): \DateTimeImmutable
    {
        return match ($phase) {
            Phase::OffsetDays => $occurrence->start->modify(sprintf('%+d days', $amount)),
            Phase::OffsetHours => $occurrence->start->modify(sprintf('%+d hours', $amount)),
            Phase::During => $occurrence->start,
            Phase::After => $occurrence->end,
        };
    }

    public function isDue(
        Occurrence $occurrence,
        Phase $phase,
        \DateTimeImmutable $now,
        int $amount = 0,
    ): bool {
        return $now >= $this->triggerAt($occurrence, $phase, $amount);
    }

    public function emit(ActionMessage $message): void
    {
        $this->bus->emit($message);
    }

    public function bus(): ActionBus
    {
        return $this->bus;
    }
}
