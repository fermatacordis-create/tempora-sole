<?php

declare(strict_types=1);

namespace Tempora\Rules;

final readonly class NthWeekdayRule implements Rule
{
    /**
     * @param int $month     1..12
     * @param int $weekday   1=Monday .. 7=Sunday (ISO-8601)
     * @param int $nth       1..5, or -1 for the last occurrence in the month
     * @param int $offsetDays optional day offset applied to the computed date
     */
    public function __construct(
        public int $month,
        public int $weekday,
        public int $nth,
        public int $offsetDays = 0,
    ) {}

    public function type(): string
    {
        return 'relative';
    }
}
