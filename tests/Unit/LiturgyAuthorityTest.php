<?php

declare(strict_types=1);

namespace Tempora\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Tempora\Authority\AuthorityProviders;
use Tempora\Liturgy\LiturgyAuthority;
use Tempora\Resolver\Resolver;
use Tempora\Rules\RuleEngine;
use Tempora\Site\PackLoader;

/** The Roman calendar as dates for the packs: each celebration on the day it is kept. */
final class LiturgyAuthorityTest extends TestCase
{
    private const TZ = 'Europe/Madrid';

    /** @return array<string, list<string>> event id => "Y-m-d/Y-m-d" of each occurrence */
    private static function dates(string $region, int $year, string ...$packs): array
    {
        $providers = new AuthorityProviders();
        LiturgyAuthority::register($providers, $region);
        $resolver = new Resolver(new RuleEngine(), $providers);
        $loader = new PackLoader(dirname(__DIR__, 2) . '/packs');
        $out = [];
        foreach ($packs as $pack) {
            foreach ($loader->load($pack) as $id => $rule) {
                foreach ($resolver->resolve($rule, $year, self::TZ) as $o) {
                    $out[$id][] = $o->start->format('Y-m-d') . '/' . $o->end->format('Y-m-d');
                }
            }
        }

        return $out;
    }

    public function test_seasons_and_the_start_of_the_liturgical_year(): void
    {
        $d = self::dates('general', 2027, 'liturgy-roman');

        $this->assertSame(['2027-11-28/2027-11-28'], $d['roman-new-year']);
        $this->assertSame(['2027-11-28/2027-12-24'], $d['roman-season-advent']);
        // Christmas ends with the Baptism of the Lord and starts again on December 25.
        $this->assertSame(['2027-01-01/2027-01-10', '2027-12-25/2027-12-31'], $d['roman-season-christmas']);
        $this->assertSame(['2027-02-10/2027-03-24'], $d['roman-season-lent']);
        // Fifty days, from Easter Sunday to Pentecost.
        $this->assertSame(['2027-03-28/2027-05-16'], $d['roman-season-easter']);
        $this->assertSame(['2027-03-26/2027-03-26'], $d['roman-good-friday']);
    }

    public function test_celebrations_are_found_where_they_were_moved(): void
    {
        // 2029: the Annunciation falls on Palm Sunday and moves to the Monday after the Easter octave.
        $this->assertSame(['2029-04-09/2029-04-09'], self::dates('general', 2029, 'liturgy-roman')['roman-the-annunciation-of-the-lord']);
        // 2030: the Immaculate Conception falls on the second Sunday of Advent and moves to Monday.
        $this->assertSame(['2030-12-09/2030-12-09'], self::dates('es', 2030, 'liturgy-roman')['roman-the-immaculate-conception-of-the-blessed-virgin-mary']);
    }

    public function test_each_region_keeps_its_own(): void
    {
        $menorca = self::dates('es-menorca', 2027, 'liturgy-roman', 'liturgy-roman-es', 'liturgy-roman-es-menorca');
        $this->assertSame(['2027-05-08/2027-05-08'], $menorca['roman-our-lady-of-toro']);
        $this->assertSame(['2027-01-17/2027-01-17'], $menorca['roman-saint-anthony-abbot']);
        // In Spain the Ascension is on Sunday; in the general calendar, on Thursday.
        $this->assertSame(['2027-05-09/2027-05-09'], $menorca['roman-ascension']);
        $this->assertSame(['2027-05-06/2027-05-06'], self::dates('general', 2027, 'liturgy-roman')['roman-ascension']);

        // A diocese's own celebrations do not exist anywhere else.
        $this->assertArrayNotHasKey('roman-our-lady-of-toro', self::dates('es', 2027, 'liturgy-roman-es-menorca'));
        // An unknown region falls back to the general calendar.
        $this->assertSame(['2027-05-06/2027-05-06'], self::dates('nowhere', 2027, 'liturgy-roman')['roman-ascension']);
    }

    public function test_a_year_is_worked_out_once(): void
    {
        $calls = 0;
        $providers = new AuthorityProviders();
        $providers->compute('x', static function (int $year) use (&$calls): array {
            $calls++;

            return [['key' => 'a', 'month' => 1, 'day' => 1]];
        });

        $this->assertTrue($providers->isComputed('x'));
        $this->assertFalse($providers->isComputed('hebrew'));
        $this->assertTrue($providers->has('x', 2027));
        $this->assertCount(1, $providers->get('x', 2027, 'a'));
        $this->assertSame([], $providers->get('x', 2027, 'b'));
        $this->assertSame(1, $calls);
        // Outside the Gregorian calendar there is nothing to work out.
        $this->assertFalse($providers->has('x', 1500));
        $this->assertSame(1, $calls);
    }

    public function test_the_packs_are_up_to_date_with_the_calendar(): void
    {
        $root = dirname(__DIR__, 2);
        $before = [];
        foreach (glob("$root/packs/liturgy-roman*/pack.json") ?: [] as $file) {
            $before[$file] = file_get_contents($file);
        }
        $this->assertCount(4, $before);

        exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg("$root/bin/build-liturgy-packs.php"), $output, $code);
        $this->assertSame(0, $code, implode("\n", $output));
        foreach ($before as $file => $content) {
            $this->assertSame($content, file_get_contents($file), "Run php bin/build-liturgy-packs.php: $file is out of date");
        }
    }
}
