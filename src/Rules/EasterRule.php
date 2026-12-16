<?php

declare(strict_types=1);

namespace Tempora\Rules;

/** Domingo de Pascua, occidental u ortodoxa, en el calendario civil. */
final readonly class EasterRule implements Rule
{
    public function __construct(
        public bool $orthodox = false,
    ) {}

    public function type(): string
    {
        return 'easter';
    }
}
