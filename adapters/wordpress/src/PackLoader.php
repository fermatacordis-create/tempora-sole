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
        $file = rtrim($this->packsDir, '/') . '/' . $packId . '/pack.json';
        if (!is_readable($file)) {
            return [];
        }

        $raw = file_get_contents($file);
        if ($raw === false) {
            return [];
        }

        $data = json_decode($raw, true);
        if (!is_array($data) || !is_array($data['rules'] ?? null)) {
            return [];
        }

        $rules = [];

        foreach ($data['rules'] as $ruleData) {
            if (!is_array($ruleData)) {
                continue;
            }

            $eventId = (string) ($ruleData['id'] ?? '');
            if ($eventId === '') {
                continue;
            }

            $rule = RuleFactory::fromArray($ruleData);
            if ($rule !== null) {
                $rules[$eventId] = $rule;
            }
        }

        return $rules;
    }

    /** @return list<string> */
    public function available(): array
    {
        if (!is_dir($this->packsDir)) {
            return [];
        }

        $packs = [];

        foreach (scandir($this->packsDir) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }

            $file = $this->packsDir . '/' . $entry . '/pack.json';
            if (is_readable($file)) {
                $packs[] = $entry;
            }
        }

        return $packs;
    }
}
