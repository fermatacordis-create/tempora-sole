<?php

declare(strict_types=1);

namespace Tempora\Rules;

final readonly class AuthorityRule implements Rule
{
    public function __construct(
        public string $provider,
        public string $key,
    ) {}

    public function type(): string
    {
        return 'authority';
    }
}
