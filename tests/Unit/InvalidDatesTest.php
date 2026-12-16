<?php

declare(strict_types=1);

namespace Tempora\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tempora\Authority\AuthorityProviders;
use Tempora\Resolver\Resolver;
use Tempora\Rules\AuthorityRule;
use Tempora\Rules\FixedRule;
use Tempora\Rules\NthWeekdayRule;
use Tempora\Rules\RuleEngine;
use Tempora\Rules\RuleFactory;

final class InvalidDatesTest extends TestCase
{
    #[DataProvider('impossible')]
    public function test_factory_rejects(array $data): void
    {
        $this->assertNull(RuleFactory::fromArray($data));
    }

    public static function impossible(): iterable
    {
        yield 'mes 13' => [['type' => 'fixed', 'month' => 13, 'day' => 1]];
        yield '30 de febrero' => [['type' => 'fixed', 'month' => 2, 'day' => 30]];
        yield 'sin dia' => [['type' => 'fixed', 'month' => 2]];
        yield 'texto' => [['type' => 'fixed', 'month' => 'mayo', 'day' => 1]];
        yield 'lista' => [['type' => 'fixed', 'month' => [5], 'day' => 1]];
        yield 'dia de la semana 8' => [['type' => 'relative', 'relative' => 'nth_weekday', 'month' => 5, 'weekday' => 8, 'nth' => 1]];
        yield 'nth 0' => [['type' => 'relative', 'relative' => 'nth_weekday', 'month' => 5, 'weekday' => 1, 'nth' => 0]];
        yield 'base imposible' => [['type' => 'relative', 'relative' => 'offset_days', 'offset_days' => 1, 'base' => ['type' => 'fixed', 'month' => 13, 'day' => 1]]];
        yield 'desplazamiento enorme' => [['type' => 'relative', 'relative' => 'offset_days', 'offset_days' => 99999, 'base' => ['type' => 'fixed', 'month' => 1, 'day' => 1]]];
        yield 'tipo desconocido' => [['type' => 'lunar']];
    }

    public function test_core_yields_nothing_for_impossible_rules(): void
    {
        $resolver = new Resolver();

        $this->assertSame([], $resolver->resolve(new FixedRule(13, 1), 2026, 'Europe/Madrid'));
        $this->assertSame([], $resolver->resolve(new NthWeekdayRule(13, 1, 1), 2026, 'Europe/Madrid'));
    }

    public function test_leap_day_occurs_only_in_leap_years(): void
    {
        $rule = RuleFactory::fromArray(['type' => 'fixed', 'month' => 2, 'day' => 29]);
        $this->assertNotNull($rule);

        $this->assertCount(0, (new Resolver())->resolve($rule, 2026, 'Europe/Madrid'));
        $this->assertCount(1, (new Resolver())->resolve($rule, 2028, 'Europe/Madrid'));
    }

    public function test_authority_skips_impossible_entries(): void
    {
        $providers = new AuthorityProviders();
        $providers->register('fixture', [2026 => [['key' => 'x', 'month' => 13, 'day' => 1]]]);

        $this->assertSame([], (new Resolver(new RuleEngine(), $providers))->resolve(new AuthorityRule('fixture', 'x'), 2026, 'UTC'));
    }
}
