<?php

declare(strict_types=1);

namespace Tempora\Tests\Integration;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tempora\Site\PackLoader;
use Tempora\Authority\AuthorityProviders;
use Tempora\CalendarReview;
use Tempora\Liturgy\LiturgyAuthority;
use Tempora\Resolver\Resolver;
use Tempora\Rules\AuthorityRule;
use Tempora\Rules\RuleEngine;

/** Fechas publicadas de cada año. Se amplía en la revisión anual (docs/REVISION-ANUAL.md). */
final class CalendarYearTest extends TestCase
{
    private static function root(): string
    {
        return dirname(__DIR__, 2);
    }

    #[DataProvider('published')]
    public function test_published_dates(string $pack, int $year, array $expected): void
    {
        $resolver = new Resolver(new RuleEngine(), AuthorityProviders::fromDirectory(self::root() . '/data/authority'));
        $dates = [];
        foreach ((new PackLoader(self::root() . '/packs'))->load($pack) as $rule) {
            foreach ($resolver->resolve($rule, $year, 'Europe/Madrid') as $o) {
                $dates[] = $o->start->format('m-d');
            }
        }
        sort($dates);

        $this->assertSame($expected, $dates);
    }

    public static function published(): iterable
    {
        yield 'España 2027, BOE-A-2026-21254' => ['civic-es', 2027, ['01-01', '01-06', '03-26', '05-01', '08-15', '10-12', '11-01', '12-06', '12-08', '12-25']];
        yield 'Francia 2027' => ['civic-fr', 2027, ['01-01', '03-29', '05-01', '05-06', '05-08', '05-17', '07-14', '08-15', '11-01', '11-11', '12-25']];
        yield 'Alemania 2027' => ['civic-de', 2027, ['01-01', '03-26', '03-29', '05-01', '05-06', '05-17', '10-03', '12-25', '12-26']];
        yield 'México 2027' => ['civic-mx', 2027, ['01-01', '02-01', '03-15', '05-01', '09-16', '11-15', '12-25']];
        yield 'China 2027, aviso del Consejo de Estado' => ['civic-cn', 2027, ['01-01', '02-05', '04-05', '05-01', '06-09', '09-15', '10-01']];
        yield 'Japón 2027, Observatorio Astronómico Nacional' => ['civic-jp', 2027, ['01-01', '01-11', '02-11', '02-23', '03-21', '04-29', '05-03', '05-04', '05-05', '07-19', '08-11', '09-20', '09-23', '10-11', '11-03', '11-23']];
        yield 'Hinduismo 2027' => ['religious-hinduism', 2027, ['01-14', '03-06', '03-23', '04-15', '08-17', '08-25', '09-04', '09-30', '10-09', '10-29']];
        yield 'Hinduismo 2030' => ['religious-hinduism', 2030, ['01-14', '03-02', '03-20', '04-12', '08-13', '08-21', '09-01', '09-28', '10-06', '10-26']];
        yield 'Sijismo 2027' => ['religious-sikhism', 2027, ['03-23', '04-14', '06-16', '10-29', '11-14', '11-24']];
        yield 'Mayas 2027' => ['people-maya', 2027, ['02-18', '03-09', '11-24']];
        yield 'Estados Unidos 2027' => ['civic-us', 2027, ['01-01', '01-18', '02-15', '05-31', '06-19', '07-04', '09-06', '10-11', '11-11', '11-25', '12-25']];
    }

    public function test_every_event_of_every_pack_happens_next_year(): void
    {
        $loader = new PackLoader(self::root() . '/packs');
        $authority = AuthorityProviders::fromDirectory(self::root() . '/data/authority');
        // La diócesis más concreta contiene todas las regiones del calendario litúrgico.
        LiturgyAuthority::register($authority, 'es-menorca');
        $resolver = new Resolver(new RuleEngine(), $authority);
        $this->assertCount(31, $loader->available());

        foreach ($loader->available() as $pack) {
            $rules = $loader->load($pack);
            $this->assertSame(array_keys($loader->describe($pack, 'es_ES')['events']), array_keys($rules), $pack);
            foreach ($rules as $id => $rule) {
                // Una fiesta litúrgica que cae en domingo no se celebra ese año: basta con que salga en cuatro.
                $years = $rule instanceof AuthorityRule && $authority->isComputed($rule->provider) ? range(2027, 2030) : [2027];
                $found = array_filter($years, static fn (int $y): bool => $resolver->resolve($rule, $y, 'Europe/Madrid') !== []);
                $this->assertNotSame([], $found, "$pack/$id");
            }
        }
    }

    public function test_annual_review(): void
    {
        $at = static fn (string $d): int => CalendarReview::targetYear(new \DateTimeImmutable($d));
        $this->assertSame(2027, $at('2027-09-30'));
        $this->assertSame(2028, $at('2027-10-01'));

        $review = new CalendarReview(['a' => ['year' => 2027], 'b' => ['year' => null]]);
        $this->assertSame(['b', 'c'], $review->pending(['a', 'b', 'c'], 2027));
        $this->assertSame(['a'], $review->pending(['a'], 2028));
    }
}
