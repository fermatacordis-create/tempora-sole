<?php

declare(strict_types=1);

namespace Tempora\Rules;

interface Rule
{
    public function type(): string;
}
