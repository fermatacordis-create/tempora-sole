<?php

declare(strict_types=1);

namespace Tempora\Rules;

/** Cada año, desde el inicio de una regla hasta el final de otra. Puede acabar al año siguiente. */
final readonly class PeriodRule implements Rule
{
    public function __construct(
        public Rule $from,
        public Rule $to,
    ) {}

    public function type(): string
    {
        return 'period';
    }
}
