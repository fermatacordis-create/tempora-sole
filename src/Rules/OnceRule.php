<?php

declare(strict_types=1);

namespace Tempora\Rules;

/** Una sola vez, con hora. Las fechas son locales: la zona horaria la pone quien resuelve. */
final readonly class OnceRule implements Rule
{
    public const FORMAT = 'Y-m-d H:i:s';

    /**
     * @param string $start en FORMAT
     * @param string $end   en FORMAT, incluido
     */
    public function __construct(
        public string $start,
        public string $end,
    ) {}

    public function type(): string
    {
        return 'once';
    }
}
