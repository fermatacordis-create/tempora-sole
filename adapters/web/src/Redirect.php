<?php

declare(strict_types=1);

namespace Tempora\Web;

/** Las pantallas acaban un envío mandando a otra dirección; la redirección la hace cada sistema. */
final class Redirect extends \RuntimeException
{
    public function __construct(public readonly string $url)
    {
        parent::__construct('redirect');
    }
}
