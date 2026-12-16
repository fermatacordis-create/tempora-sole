<?php

declare(strict_types=1);

namespace Tempora\Rules;

/** Alarga otra regla: empieza unos días antes y acaba al empezar el evento o unos días después. */
final readonly class SpanRule implements Rule
{
    public function __construct(
        public Rule $base,
        public int $before,
        public int $after,
        public bool $untilStart,
    ) {}

    public function type(): string
    {
        return 'span';
    }
}
