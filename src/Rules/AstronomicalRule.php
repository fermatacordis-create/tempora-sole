<?php

declare(strict_types=1);

namespace Tempora\Rules;

/** Día del equinoccio o solsticio: march, june, september o december, en la zona horaria del sitio. */
final readonly class AstronomicalRule implements Rule
{
    public function __construct(
        public string $event,
    ) {}

    public function type(): string
    {
        return 'astronomical';
    }
}
