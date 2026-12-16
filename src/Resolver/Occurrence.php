<?php

declare(strict_types=1);

namespace Tempora\Resolver;

final readonly class Occurrence
{
    public function __construct(
        public \DateTimeImmutable $start,
        public \DateTimeImmutable $end,
        public string $timezone,
        public string $source,
    ) {}

    /** Compara por segundos: el último segundo del día cuenta entero. */
    public function contains(\DateTimeImmutable $now): bool
    {
        return $now->getTimestamp() >= $this->start->getTimestamp()
            && $now->getTimestamp() <= $this->end->getTimestamp();
    }

    /**
     * @return array{start:string,end:string,timezone:string,source:string}
     */
    public function toArray(): array
    {
        return [
            'start' => $this->start->format('c'),
            'end' => $this->end->format('c'),
            'timezone' => $this->timezone,
            'source' => $this->source,
        ];
    }
}
