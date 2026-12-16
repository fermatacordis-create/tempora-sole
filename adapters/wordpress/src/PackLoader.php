<?php

declare(strict_types=1);

namespace Tempora\Adapters\WordPress;

use Tempora\Rules\Rule;
use Tempora\Rules\RuleFactory;

final class PackLoader
{
    public function __construct(private string $packsDir) {}

    /** @return array<string, Rule> */
    public function load(string $packId): array
    {
        $rules = [];

        foreach ($this->read($packId)['rules'] ?? [] as $ruleData) {
            $eventId = (string) ($ruleData['id'] ?? '');
            $rule = $eventId === '' ? null : RuleFactory::fromArray($ruleData);

            if ($rule !== null) {
                $rules[$eventId] = $rule;
            }
        }

        return $rules;
    }

    /** Nombre del paquete en el idioma del sitio. */
    public function title(string $packId, string $locale): string
    {
        $titles = $this->read($packId)['titles'] ?? [];
        $fallback = str_starts_with($locale, 'es') ? 'es_ES' : 'en_US';

        return (string) ($titles[$locale] ?? $titles[$fallback] ?? $packId);
    }

    /**
     * Nombre de cada evento. Con hemisferio, las estaciones llevan el nombre que les toca allí.
     *
     * @return array<string, string>
     */
    public function eventTitles(string $packId, string $hemisphere = ''): array
    {
        $data = $this->read($packId);
        $labels = ($data['hemisphere_invert'] ?? false) === true
            ? ($data['hemisphere_labels'][$hemisphere] ?? [])
            : [];
        $titles = [];

        foreach ($data['rules'] ?? [] as $ruleData) {
            $eventId = (string) ($ruleData['id'] ?? '');
            if ($eventId !== '') {
                $titles[$eventId] = (string) ($labels[(string) ($ruleData['month'] ?? '')] ?? $ruleData['title'] ?? $eventId);
            }
        }

        return $titles;
    }

    /** @return list<string> */
    public function available(): array
    {
        if (!is_dir($this->packsDir)) {
            return [];
        }

        return array_values(array_filter(
            scandir($this->packsDir) ?: [],
            fn (string $entry): bool => $this->read($entry) !== []
        ));
    }

    private function read(string $packId): array
    {
        if (preg_match('/^[a-z0-9-]+$/D', $packId) !== 1) {
            return [];
        }

        $file = rtrim($this->packsDir, '/') . '/' . $packId . '/pack.json';
        $data = is_readable($file) ? json_decode((string) file_get_contents($file), true) : null;

        if (!is_array($data) || !is_array($data['rules'] ?? null)) {
            return [];
        }

        $data['rules'] = array_filter($data['rules'], 'is_array');

        return $data;
    }
}
