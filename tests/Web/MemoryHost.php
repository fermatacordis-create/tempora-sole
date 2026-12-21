<?php

declare(strict_types=1);

namespace Tempora\Tests\Web;

use Tempora\Web\Host;

/** Un sistema de mentira, con lo mínimo. Es la referencia de cómo debe comportarse cualquier adaptador. */
final class MemoryHost implements Host
{
    /** @var array<string, string> */
    public array $store = [];
    public int $purged = 0;
    public string $locale = 'es_ES';
    public string $token = 'bueno';

    public function get(string $key): mixed
    {
        return isset($this->store[$key]) ? json_decode($this->store[$key], true) : null;
    }

    public function set(string $key, mixed $value): void
    {
        if ($value === null) {
            unset($this->store[$key]);
        } else {
            $this->store[$key] = json_encode($value, JSON_THROW_ON_ERROR);
        }
    }

    public function locale(): string
    {
        return $this->locale;
    }

    public function timezone(): string
    {
        return 'Europe/Madrid';
    }

    public function homeUrl(): string
    {
        return 'https://example.com/tienda/';
    }

    public function adminUrl(array $args): string
    {
        return 'https://example.com/panel/index.php?' . http_build_query(['controller' => 'Tempora', 'clave' => 'abc'] + $args);
    }

    public function assetUrl(string $file): string
    {
        return '/modulo/assets/' . $file;
    }

    public function tokenField(): string
    {
        return '<input type="hidden" name="token" value="bueno" />';
    }

    public function tokenIsValid(): bool
    {
        return ($_POST['token'] ?? '') === $this->token;
    }

    public function userId(): string
    {
        return '7';
    }

    public function secret(): string
    {
        return 'secreto';
    }

    public function purge(): void
    {
        $this->purged++;
    }

    public function nonce(): string
    {
        return 'n0';
    }
}
