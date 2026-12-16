<?php

declare(strict_types=1);

namespace Tempora\Authority;

final class AuthorityProviders
{
    /** @var array<string, array<int, list<array<string, mixed>>>> */
    private array $providers = [];

    /** @param array<int, list<array<string, mixed>>> $byYear */
    public function register(string $name, array $byYear): void
    {
        $this->providers[$name] = $byYear;
    }

    public function has(string $name, int $year): bool
    {
        return isset($this->providers[$name][$year]);
    }

    /** @return list<array<string, mixed>> */
    public function get(string $name, int $year, ?string $key = null): array
    {
        $entries = $this->providers[$name][$year] ?? [];

        if ($key === null) {
            return $entries;
        }

        return array_values(array_filter(
            $entries,
            static fn (array $entry): bool => ($entry['key'] ?? null) === $key
        ));
    }
}
