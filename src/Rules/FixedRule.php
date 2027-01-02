<?php

declare(strict_types=1);

namespace Tempora\Rules;

/** Un día del año. Con $julian, el día es del calendario juliano (estilo antiguo): hoy cae trece días después. */
final readonly class FixedRule implements Rule
{
    public function __construct(
        public int $month,
        public int $day,
        public bool $julian = false,
    ) {}

    public function type(): string
    {
        return 'fixed';
    }
}
