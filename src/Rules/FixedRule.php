<?php

declare(strict_types=1);

namespace Tempora\Rules;

final readonly class FixedRule implements Rule
{
    public function __construct(
        public int $month,
        public int $day,
    ) {}

    public function type(): string
    {
        return 'fixed';
    }
}
