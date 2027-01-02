<?php

declare(strict_types=1);

namespace Tempora\Authority;

final class AuthorityProviders
{
    /** @var array<string, array<int, list<array<string, mixed>>>> */
    private array $providers = [];

    /** @var array<string, bool> */
    private array $announced = [];

    /** @var array<string, \Closure(int): list<array<string, mixed>>> */
    private array $computed = [];

    /** Lee cada <nombre>.json de una carpeta: {"source": "...", "years": {"2026": [...]}}. */
    public static function fromDirectory(string $dir): self
    {
        $providers = new self();

        foreach (glob(rtrim($dir, '/') . '/*.json') ?: [] as $file) {
            $data = json_decode((string) file_get_contents($file), true);
            if (is_array($data['years'] ?? null)) {
                $providers->register(basename($file, '.json'), $data['years']);
                $providers->announced[basename($file, '.json')] = ($data['announced'] ?? false) === true;
            }
        }

        return $providers;
    }

    /** Fechas que alguien anuncia año a año: no se pueden adelantar. */
    public function isAnnounced(string $name): bool
    {
        return $this->announced[$name] ?? false;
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

    /**
     * Fechas que se calculan año a año en vez de leerse de una tabla: no se acaban nunca.
     * Cada año se calcula una sola vez, la primera vez que se pide.
     *
     * @param \Closure(int): list<array<string, mixed>> $year
     */
    public function compute(string $name, \Closure $year): void
    {
        $this->computed[$name] = $year;
        unset($this->providers[$name]);
    }

    public function isComputed(string $name): bool
    {
        return isset($this->computed[$name]);
    }

    public function has(string $name, int $year): bool
    {
        $this->fill($name, $year);

        return isset($this->providers[$name][$year]);
    }

    /** @return list<array<string, mixed>> */
    public function get(string $name, int $year, ?string $key = null): array
    {
        $this->fill($name, $year);
        $entries = $this->providers[$name][$year] ?? [];

        if ($key === null) {
            return $entries;
        }

        return array_values(array_filter(
            $entries,
            static fn (array $entry): bool => ($entry['key'] ?? null) === $key
        ));
    }

    /** El calendario gregoriano empieza en 1583; más allá de 9999 las fechas no caben en Y-m-d. */
    private function fill(string $name, int $year): void
    {
        if (isset($this->computed[$name]) && !isset($this->providers[$name][$year]) && $year >= 1583 && $year <= 9999) {
            $this->providers[$name][$year] = ($this->computed[$name])($year);
        }
    }
}
