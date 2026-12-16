<?php

declare(strict_types=1);

namespace Tempora\Rules;

final class RuleFactory
{
    public static function fromArray(array $data): ?Rule
    {
        $type = $data['type'] ?? null;

        if ($type === 'fixed') {
            return new FixedRule(
                (int) ($data['month'] ?? 0),
                (int) ($data['day'] ?? 0),
            );
        }

        if ($type === 'relative') {
            $relative = $data['relative'] ?? null;

            if ($relative === 'nth_weekday') {
                $rule = new NthWeekdayRule(
                    (int) ($data['month'] ?? 0),
                    (int) ($data['weekday'] ?? 0),
                    (int) ($data['nth'] ?? 0),
                );

                if (isset($data['offset_days'])) {
                    $rule = new OffsetDaysRule($rule, (int) $data['offset_days']);
                }

                return $rule;
            }

            if ($relative === 'offset_days' && isset($data['base']) && is_array($data['base'])) {
                $base = self::fromArray($data['base']);
                if ($base !== null) {
                    return new OffsetDaysRule($base, (int) ($data['offset_days'] ?? 0));
                }
            }
        }

        if ($type === 'authority') {
            return new AuthorityRule(
                (string) ($data['provider'] ?? ''),
                (string) ($data['key'] ?? ''),
            );
        }

        return null;
    }
}
