<?php

declare(strict_types=1);

namespace Tempora\Authority;

final class AuthorityProviders
{
    /** @var array<string, array<int, list<array<string, mixed>>>> */
    private array $providers = [];

    /** Lee cada <nombre>.json de una carpeta: {"source": "...", "years": {"2026": [...]}}. */
    public static function fromDirectory(string $dir): self
    {
        $providers = new self();

        foreach (glob(rtrim($dir, '/') . '/*.json') ?: [] as $file) {
            $data = json_decode((string) file_get_contents($file), true);
            if (is_array($data['years'] ?? null)) {
                $providers->register(basename($file, '.json'), $data['years']);
            }
        }

        return $providers;
    }

    /** Último año con fechas, o null si no hay tabla. */
    public function lastYear(string $name): ?int
    {
        $years = array_keys($this->providers[$name] ?? []);

        return $years === [] ? null : max($years);
    }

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
