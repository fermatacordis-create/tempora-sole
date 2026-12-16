<?php

declare(strict_types=1);

namespace Tempora\Rules;

final readonly class OffsetDaysRule implements Rule
{
    public function __construct(
        public Rule $base,
        public int $offsetDays,
    ) {}

    public function type(): string
    {
        return 'relative';
    }
}
