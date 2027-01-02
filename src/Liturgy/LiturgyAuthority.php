<?php

declare(strict_types=1);

namespace Tempora\Liturgy;

use Tempora\Authority\AuthorityProviders;

/**
 * The Roman calendar as an authority table, worked out year by year instead of read from a file.
 *
 * Each day gives the id of the celebration kept that day, so a transferred solemnity is found on the
 * day it moved to, and a feast omitted because of a Sunday is simply not there that year.
 * It also gives the four great seasons and the start of the liturgical year (the first Sunday of Advent).
 * Packs name them with {"type": "authority", "provider": "roman", "key": "<id>"}.
 */
final class LiturgyAuthority
{
    public const PROVIDER = 'roman';
    public const NEW_YEAR = 'new-year';

    /** Season of the engine => key. Ordinary Time and the Triduum have no season notice of their own. */
    public const SEASONS = [
        'advent' => 'season-advent',
        'christmas' => 'season-christmas',
        'lent' => 'season-lent',
        'easter' => 'season-easter',
    ];

    /** The calendar follows $region (a diocese, a country, or "general"); an unknown one falls back to general. */
    public static function register(AuthorityProviders $providers, string $region = 'general', ?string $path = null): void
    {
        $calendar = null;
        $providers->compute(self::PROVIDER, static function (int $year) use (&$calendar, $region, $path): array {
            $calendar ??= RomanCalendar::fromFile($path);

            return self::entries($calendar, $year, isset($calendar->regions()[$region]) ? $region : 'general');
        });
    }

    /** @return list<array{key: string, month: int, day: int, days?: int}> */
    public static function entries(RomanCalendar $calendar, int $year, string $region = 'general'): array
    {
        $entries = [];
        $runs = [];
        $run = null;

        foreach ($calendar->year($year, $region, 'en') as $date => $list) {
            $month = (int) substr($date, 5, 2);
            $day = (int) substr($date, 8, 2);
            $first = $list[0];
            $entries[] = ['key' => $first['id'], 'month' => $month, 'day' => $day];
            if ($first['id'] === 'advent-sunday-1') {
                $entries[] = ['key' => self::NEW_YEAR, 'month' => $month, 'day' => $day];
            }

            // The Triduum closes with Easter Sunday, which also opens the fifty days of Easter.
            $season = $first['id'] === 'easter' ? 'easter' : $first['season'];
            if ($run !== null && $run['season'] === $season) {
                $run['days']++;
                continue;
            }
            if ($run !== null) {
                $runs[] = $run;
            }
            $run = ['season' => $season, 'month' => $month, 'day' => $day, 'days' => 1];
        }
        if ($run !== null) {
            $runs[] = $run;
        }

        // Christmas comes twice in a civil year: its end in January and its start on December 25.
        foreach ($runs as $r) {
            if (isset(self::SEASONS[$r['season']])) {
                $entries[] = ['key' => self::SEASONS[$r['season']], 'month' => $r['month'], 'day' => $r['day'], 'days' => $r['days']];
            }
        }

        return $entries;
    }
}
