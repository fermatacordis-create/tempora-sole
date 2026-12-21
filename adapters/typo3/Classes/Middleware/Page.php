<?php

declare(strict_types=1);

namespace NotoriusVision\Tempora\Middleware;

use NotoriusVision\Tempora\Typo3Host;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Tempora\Web\Kit;

/** Añade a cada página lo que toca hoy, también a las que salen de la caché de TYPO3: siempre va al día. */
final class Page implements MiddlewareInterface
{
    public function __construct(private readonly Typo3Host $host, private readonly StreamFactoryInterface $streams) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $response = $handler->handle($request);
        if (!str_starts_with($response->getHeaderLine('Content-Type'), 'text/html')) {
            return $response;
        }
        try {
            $html = (string) $response->getBody();
            // Donde se entra a la cuenta no se pone nada.
            if (preg_match('/name="logintype"|class="[^"]*\btx-felogin/i', $html) === 1) {
                return $response;
            }
            $this->host->start(false, $request);
            $new = Kit::front($html);
            if (Kit::isPreview()) {
                $response = $response->withHeader('Cache-Control', 'no-store, private');
            }

            return $new === $html ? $response : $response->withoutHeader('Content-Length')->withBody($this->streams->createStream($new));
        } catch (\Throwable) {
            // Un adorno nunca tumba la web.
            return $response;
        }
    }
}
