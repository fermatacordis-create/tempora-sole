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
