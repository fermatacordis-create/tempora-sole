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

    /** @return array{id:string,title:string,class:string,note:string,events:array<string,string>} */
    public function describe(string $packId, string $locale, string $hemisphere = ''): array
    {
        $data = $this->read($packId);
        $lang = str_starts_with($locale, 'es') ? 'es' : 'en';
        $titles = $data['titles'] ?? [];
        // Con hemisferio, las estaciones llevan el nombre que les toca allí.
        $labels = ($data['hemisphere_invert'] ?? false) === true ? ($data['hemisphere_labels'][$hemisphere] ?? []) : [];
        $events = [];

        foreach ($data['rules'] ?? [] as $rule) {
            $eventId = (string) ($rule['id'] ?? '');
            if ($eventId !== '') {
                $events[$eventId] = (string) ($labels[(string) ($rule['month'] ?? '')][$lang] ?? $rule['titles'][$lang] ?? $eventId);
            }
        }

        return [
            'id' => $packId,
            'title' => (string) ($titles[$locale] ?? $titles[$lang === 'es' ? 'es_ES' : 'en_US'] ?? $packId),
            'class' => (string) ($data['class'] ?? ''),
            'note' => $lang === 'es' ? (string) ($data['note'] ?? '') : '',
            'events' => $events,
        ];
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
