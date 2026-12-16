<?php

declare(strict_types=1);

namespace Tempora\Resolver;

use Tempora\Authority\AuthorityProviders;
use Tempora\Rules\AuthorityRule;
use Tempora\Rules\Rule;
use Tempora\Rules\RuleEngine;
use Tempora\Rules\SpanRule;

final class Resolver
{
    public function __construct(
        private RuleEngine $engine = new RuleEngine(),
        private AuthorityProviders $authority = new AuthorityProviders(),
    ) {}

    /** @return list<Occurrence> */
    public function resolve(Rule $rule, int $year, string $timezone): array
    {
        if ($rule instanceof AuthorityRule) {
            return $this->resolveAuthority($rule, $year, $timezone);
        }

        if ($rule instanceof SpanRule) {
            return array_map(static fn (Occurrence $o): Occurrence => new Occurrence(
                $o->start->modify('-' . $rule->before . ' days'),
                $rule->untilStart ? $o->start->modify('-1 second') : $o->end->modify('+' . $rule->after . ' days'),
                $o->timezone,
                $o->source
            ), $this->resolve($rule->base, $year, $timezone));
        }

        return $this->engine->resolve($rule, $year, $timezone);
    }

    /**
     * @param list<Rule> $rules
     * @return list<Occurrence>
     */
    public function resolveCalendar(array $rules, int $year, string $timezone): array
    {
        $occurrences = [];

        foreach ($rules as $rule) {
            foreach ($this->resolve($rule, $year, $timezone) as $occurrence) {
                $occurrences[] = $occurrence;
            }
        }

        return $occurrences;
    }

    public function authority(): AuthorityProviders
    {
        return $this->authority;
    }

    /** @return list<Occurrence> */
    private function resolveAuthority(AuthorityRule $rule, int $year, string $timezone): array
    {
        $tz = new \DateTimeZone($timezone);
        $occurrences = [];

        foreach ($this->authority->get($rule->provider, $year, $rule->key) as $entry) {
            if (!checkdate((int) ($entry['month'] ?? 0), (int) ($entry['day'] ?? 0), $year)) {
                continue;
            }

            $start = new \DateTimeImmutable(
                sprintf('%04d-%02d-%02d 00:00:00', $year, (int) $entry['month'], (int) $entry['day']),
                $tz
            );

            $occurrences[] = new Occurrence(
                $start,
                $start->modify('+' . (max(1, (int) ($entry['days'] ?? 1)) - 1) . ' days')->setTime(23, 59, 59),
                $timezone,
                'authority'
            );
        }

        return $occurrences;
    }
}
