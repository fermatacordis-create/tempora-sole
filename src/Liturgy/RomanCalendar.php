<?php

declare(strict_types=1);

namespace Tempora\Liturgy;

use Tempora\Rules\MovableDates;

/**
 * Every day of a civil year in the Roman liturgical calendar: the celebration of the day first,
 * then the ones that may be kept instead (optional memorials, commemorations).
 *
 * It follows the Universal Norms on the Liturgical Year and the Calendar: the table of liturgical
 * days decides which celebration wins, impeded solemnities move to the next free day and memorials
 * in Lent, late Advent and the Christmas octave become commemorations.
 * Regions (general, Europe, Spain, a diocese) add or change saints on top of their parent.
 */
final class RomanCalendar
{
    private const TRIDUUM = 10;
    private const MAJOR = 20;
    private const SOLEMNITY = 30;
    private const SOLEMNITY_PROPER = 40;
    private const FEAST_LORD = 50;
    private const SUNDAY = 60;
    private const FEAST = 70;
    private const FEAST_PROPER = 80;
    private const PRIVILEGED = 90;
    private const TEMPORAL_MEMORIAL = 95;
    private const MEMORIAL = 100;
    private const MEMORIAL_PROPER = 110;
    private const OPTIONAL = 120;
    private const WEEKDAY = 130;

    /** @param array<string, mixed> $data */
    public function __construct(private array $data) {}

    public static function fromFile(?string $path = null): self
    {
        $path ??= dirname(__DIR__, 2) . '/data/liturgy/roman.json';
        $data = json_decode((string) file_get_contents($path), true);
        if (!is_array($data) || !isset($data['sanctorale'], $data['names'], $data['regions'])) {
            throw new \RuntimeException('Invalid liturgical calendar file: ' . $path);
        }

        return new self($data);
    }

    /** @return array<string, array{title: string, parent: ?string}> */
    public function regions(string $lang = 'en'): array
    {
        $out = [];
        foreach ($this->data['regions'] as $id => $r) {
            $out[$id] = ['title' => $this->pick($r['titles'] ?? [], $lang) ?: $id, 'parent' => $r['parent'] ?? null];
        }

        return $out;
    }

    /**
     * @return array<string, list<array{id: string, rank: string, color: string, title: string, season: string, level: int}>>
     *   Keyed by Y-m-d. rank: S solemnity, F feast, M memorial, m optional memorial, m* commemoration, '' day of the season.
     */
    public function year(int $year, string $region = 'general', string $lang = 'es'): array
    {
        $chain = $this->chain($region);
        $opt = [];
        foreach (array_reverse($chain) as $r) {
            $opt += $this->data['regions'][$r]['options'] ?? [];
        }
        $names = $this->names($lang);
        $t = $this->anchors($year, $opt);
        $saints = $this->saints($chain, $lang);

        // Fixed-date saints, with the two special transfers of the norms.
        $byDate = [];
        foreach ($saints as $s) {
            $date = sprintf('%04d-%02d-%02d', $year, $s['month'], $s['day']);
            if (!checkdate($s['month'], $s['day'], $year)) {
                continue;
            }
            $d = new \DateTimeImmutable($date);
            if ($s['id'] === 'saint-joseph-husband-of-mary' && $d >= $t['palm'] && $d <= $t['easter']) {
                $d = $t['palm']->modify('-1 day');
            }
            if ($s['id'] === 'the-annunciation-of-the-lord' && $d >= $t['palm'] && $d <= $t['easter']->modify('+7 days')) {
                $d = $t['easter']->modify('+8 days');
            }
            $byDate[$d->format('Y-m-d')][] = $s;
        }

        $out = [];
        $pending = [];
        $day = new \DateTimeImmutable("$year-01-01");
        $end = new \DateTimeImmutable("$year-12-31");
        for (; $day <= $end; $day = $day->modify('+1 day')) {
            $key = $day->format('Y-m-d');
            $tem = $this->temporal($day, $t, $opt, $names);
            $cands = $byDate[$key] ?? [];
            foreach ($tem['extra'] as $x) {
                $cands[] = $x;
            }

            // A transferred solemnity takes the first day not held by anything of rank feast or higher.
            $busy = $tem['level'] <= self::FEAST_PROPER;
            foreach ($cands as $c) {
                $busy = $busy || $c['level'] <= self::FEAST_PROPER;
            }
            if ($pending !== [] && !$busy) {
                $cands[] = array_shift($pending);
            }

            // An optional memorial never takes the day: it is offered next to it.
            usort($cands, static fn (array $a, array $b): int => [$a['rank'] === 'm', $a['level']] <=> [$b['rank'] === 'm', $b['level']]);
            $top = isset($cands[0]) && $cands[0]['rank'] !== 'm' ? $cands[0] : null;
            $winnerIsTemporal = $top === null || $tem['level'] <= $top['level'];
            $list = [];
            if ($winnerIsTemporal) {
                $list[] = $this->row($tem['id'], $tem['rank'], $tem['color'], $tem['title'], $tem['season'], $tem['level']);
            }
            $hasMemorial = false;
            foreach ($cands as $i => $c) {
                $isWinner = !$winnerIsTemporal && $i === 0;
                if ($isWinner) {
                    $list[] = $this->row($c['id'], $c['out'], $c['color'], $c['title'], $tem['season'], $c['level']);
                    $hasMemorial = $c['rank'] === 'M';
                    continue;
                }
                if ($c['rank'] === 'S' || $c['transfer']) {
                    // An impeded solemnity is never lost: it moves to the next free day.
                    $pending[] = $c;
                    continue;
                }
                if (!in_array($c['rank'], ['M', 'm'], true) || !empty($c['temporal'])) {
                    continue;
                }
                $winLevel = $winnerIsTemporal ? $tem['level'] : $top['level'];
                if ($winnerIsTemporal && $tem['level'] === self::PRIVILEGED) {
                    // Lent, 17–24 December, Christmas octave: memorials become commemorations.
                    $list[] = $this->row($c['id'], 'm*', $tem['color'], $c['title'], $tem['season'], self::OPTIONAL);
                } elseif ($c['rank'] === 'm' && ($winLevel === self::WEEKDAY || ($winLevel >= self::MEMORIAL && $winLevel <= self::MEMORIAL_PROPER && $top !== null && empty($top['temporal']) && $top['rank'] === 'M'))) {
                    $list[] = $this->row($c['id'], 'm', $c['color'], $c['title'], $tem['season'], self::OPTIONAL);
                }
            }
            if ($winnerIsTemporal && $tem['season'] === 'ordinary' && $day->format('N') === '6' && $tem['level'] === self::WEEKDAY && !$hasMemorial) {
                $list[] = $this->row('saturday-mary', 'm', 'white', $names['saturday_mary'], 'ordinary', self::OPTIONAL);
            }
            $out[$key] = $list;
        }

        return $out;
    }

    /** @return array<string, string> saint id => rank (S, F, M, m, T) in $region, after the changes each region makes */
    public function ranks(string $region = 'general'): array
    {
        $out = [];
        foreach ($this->saints($this->chain($region), 'en') as $s) {
            $out[$s['id']] = $s['rank'];
        }

        return $out;
    }

    /** @return list<string> the region and its parents, general last; an unknown region gives the general calendar */
    public function chain(string $region): array
    {
        $chain = [];
        for ($r = $region; $r !== null && isset($this->data['regions'][$r]) && !in_array($r, $chain, true); $r = $this->data['regions'][$r]['parent'] ?? null) {
            $chain[] = $r;
        }
        if ($chain === []) {
            $chain = ['general'];
        }

        return $chain;
    }

    /**
     * @param list<string> $chain
     * @return list<array<string, mixed>>
     */
    private function saints(array $chain, string $lang): array
    {
        $order = array_flip(array_reverse($chain));
        $rows = array_filter($this->data['sanctorale'], static fn (array $s): bool => isset($order[$s['region']]));
        usort($rows, static fn (array $a, array $b): int => $order[$a['region']] <=> $order[$b['region']]);
        $merged = [];
        foreach ($rows as $s) {
            $id = $s['id'];
            $proper = $s['region'] !== 'general';
            if (!isset($merged[$id])) {
                if (!isset($s['month'], $s['day'], $s['rank'])) {
                    continue;
                }
                $merged[$id] = $s + ['proper' => $proper];
                continue;
            }
            foreach (['month', 'day', 'rank', 'color', 'titles', 'transfer'] as $k) {
                if (array_key_exists($k, $s)) {
                    $merged[$id][$k] = $s[$k];
                    if ($k === 'rank') {
                        $merged[$id]['proper'] = $proper;
                    }
                }
            }
        }
        $out = [];
        foreach ($merged as $s) {
            $lord = !empty($s['lord']);
            $level = match ($s['rank']) {
                'S' => $s['id'] === 'the-epiphany-of-the-lord' ? self::MAJOR : ($s['proper'] ? self::SOLEMNITY_PROPER : self::SOLEMNITY),
                'F' => $lord ? self::FEAST_LORD : ($s['proper'] ? self::FEAST_PROPER : self::FEAST),
                'M' => $s['proper'] ? self::MEMORIAL_PROPER : self::MEMORIAL,
                'T' => self::MEMORIAL_PROPER,
                default => self::OPTIONAL,
            };
            $out[] = [
                'id' => $s['id'], 'month' => (int) $s['month'], 'day' => (int) $s['day'], 'rank' => $s['rank'],
                'out' => $s['rank'] === 'T' ? '' : $s['rank'], 'color' => $s['color'] ?? 'white',
                'title' => $this->pick($s['titles'] ?? [], $lang), 'level' => $level, 'transfer' => !empty($s['transfer']),
            ];
        }

        return $out;
    }

    /**
     * @param array<string, mixed> $opt
     * @return array<string, \DateTimeImmutable>
     */
    private function anchors(int $year, array $opt): array
    {
        [$y, $m, $d] = MovableDates::easter($year, false);
        $easter = new \DateTimeImmutable(sprintf('%04d-%02d-%02d', $y, $m, $d));
        $christmas = new \DateTimeImmutable("$year-12-25");
        $advent4 = $christmas->modify('-1 day');
        $advent4 = $advent4->modify('-' . ((int) $advent4->format('N') % 7) . ' days');
        $epiphany = new \DateTimeImmutable("$year-01-06");
        if (!empty($opt['epiphany_sunday'])) {
            $epiphany = (new \DateTimeImmutable("$year-01-02"))->modify('+' . ((7 - (int) (new \DateTimeImmutable("$year-01-02"))->format('N')) % 7) . ' days');
        }
        $baptism = $epiphany->modify('+' . (7 - ((int) $epiphany->format('N') % 7)) . ' days');
        if (!empty($opt['epiphany_sunday']) && (int) $epiphany->format('j') >= 7) {
            $baptism = $epiphany->modify('+1 day');
        }

        return [
            'easter' => $easter, 'ash' => $easter->modify('-46 days'), 'palm' => $easter->modify('-7 days'),
            'ascension' => $easter->modify(!empty($opt['ascension_sunday']) ? '+42 days' : '+39 days'),
            'pentecost' => $easter->modify('+49 days'), 'advent1' => $advent4->modify('-21 days'),
            'epiphany' => $epiphany, 'baptism' => $baptism, 'christmas' => $christmas,
        ];
    }

    /**
     * The day of the liturgical season, plus movable celebrations that are not Sundays or weekdays.
     *
     * @param array<string, \DateTimeImmutable> $t
     * @param array<string, mixed> $opt
     * @param array<string, mixed> $n
     * @return array{id: string, rank: string, color: string, title: string, season: string, level: int, extra: list<array<string, mixed>>}
     */
    private function temporal(\DateTimeImmutable $d, array $t, array $opt, array $n): array
    {
        $dow = (int) $d->format('N');
        $sun = $dow === 7;
        $days = static fn (\DateTimeImmutable $a, \DateTimeImmutable $b): int => (int) round(($a->getTimestamp() - $b->getTimestamp()) / 86400);
        $weekStart = $sun ? $d : $d->modify("-$dow days");
        $fmt = fn (string $k, int $num = 0): string => $this->format($n[$k], $n, $dow, $num, (int) $d->format('j'));
        $x = static fn (string $id, string $rank, string $color, string $title, string $season, int $level): array => compact('id', 'rank', 'color', 'title', 'season', 'level') + ['extra' => []];
        $e = $t['easter'];
        $year = (int) $d->format('Y');
        $md = $d->format('m-d');
        $extra = [];
        $mov = function (string $id, string $rank, string $color, string $key, int $level) use ($n): array {
            return ['id' => $id, 'rank' => $rank, 'out' => $rank, 'color' => $color, 'title' => $n[$key], 'level' => $level, 'temporal' => true, 'transfer' => false];
        };

        if ($md === '11-02') {
            return $x('all-souls', '', 'purple', $n['all_souls'], 'ordinary', self::SOLEMNITY);
        }
        // Christmas season at the start of the year.
        if ($d < $t['baptism']) {
            if ($md === '01-01' || $d == $t['epiphany']) {
                return $x('christmas-weekday', '', 'white', '', 'christmas', self::WEEKDAY);
            }
            if ($d > $t['epiphany']) {
                return $x('after-epiphany', '', 'white', $fmt('after_epiphany'), 'christmas', self::WEEKDAY);
            }
            if ($sun) {
                return $x('christmas-sunday-2', '', 'white', $n['christmas_sunday'], 'christmas', self::SUNDAY);
            }
            $second = null;
            for ($i = 2; $i <= 5; $i++) {
                $c = new \DateTimeImmutable(sprintf('%04d-01-%02d', $year, $i));
                if ($c->format('N') === '7') {
                    $second = $c;
                }
            }

            return $x('christmas-weekday', '', 'white', $second !== null && $d > $second ? $fmt('christmas_week') : $fmt('christmas_day'), 'christmas', self::WEEKDAY);
        }
        if ($d == $t['baptism']) {
            return $x('baptism', 'F', 'white', $n['baptism'], 'christmas', self::FEAST_LORD);
        }
        // Lent and the Triduum.
        if ($d >= $t['ash'] && $d < $e) {
            $back = $days($e, $d);
            if ($back === 46) {
                return $x('ash-wednesday', '', 'purple', $n['ash_wednesday'], 'lent', self::MAJOR);
            }
            if ($back > 42) {
                return $x('after-ash', '', 'purple', $fmt('after_ash'), 'lent', self::PRIVILEGED);
            }
            if ($back <= 3) {
                return match ($back) {
                    3 => $x('holy-thursday', '', 'white', $n['holy_thursday'], 'triduum', self::TRIDUUM),
                    2 => $x('good-friday', '', 'red', $n['good_friday'], 'triduum', self::TRIDUUM),
                    default => $x('holy-saturday', '', 'white', $n['holy_saturday'], 'triduum', self::TRIDUUM),
                };
            }
            if ($d >= $t['palm']) {
                return $sun ? $x('palm-sunday', '', 'red', $n['palm_sunday'], 'lent', self::MAJOR)
                    : $x('holy-week', '', 'purple', $fmt('holy_week'), 'lent', self::MAJOR);
            }
            $week = intdiv($days($weekStart, $t['ash']) + 4, 7);
            if ($sun) {
                return $x('lent-sunday-' . $week, '', 'purple', $week === 4 ? $n['lent_sunday_4'] : $fmt('lent_sunday', $week), 'lent', self::MAJOR);
            }

            return $x('lent-weekday', '', 'purple', $fmt('lent_weekday', $week), 'lent', self::PRIVILEGED);
        }
        // Easter season.
        if ($d >= $e && $d <= $t['pentecost']) {
            $after = $days($d, $e);
            if ($after === 0) {
                return $x('easter', '', 'white', $n['easter'], 'triduum', self::TRIDUUM);
            }
            if ($after < 7) {
                return $x('easter-octave', 'S', 'white', $fmt('easter_octave'), 'easter', self::MAJOR);
            }
            if ($d == $t['pentecost']) {
                return $x('pentecost', 'S', 'red', $n['pentecost'], 'easter', self::MAJOR);
            }
            if ($d == $t['ascension']) {
                return $x('ascension', 'S', 'white', $n['ascension'], 'easter', self::MAJOR);
            }
            $week = intdiv($after, 7) + 1;
            if ($sun) {
                return $x('easter-sunday-' . $week, '', 'white', $week === 2 ? $n['easter_sunday_2'] : $fmt('easter_sunday', $week), 'easter', self::MAJOR);
            }

            return $x('easter-weekday', '', 'white', $fmt('easter_weekday', $week), 'easter', self::WEEKDAY);
        }
        // Advent and Christmas at the end of the year.
        if ($d >= $t['advent1'] && $d < $t['christmas']) {
            $week = intdiv($days($weekStart, $t['advent1']), 7) + 1;
            if ($sun) {
                return $x('advent-sunday-' . $week, '', 'purple', $week === 3 ? $n['advent_sunday_3'] : $fmt('advent_sunday', $week), 'advent', self::MAJOR);
            }
            if ((int) $d->format('j') >= 17 && $d->format('n') === '12') {
                return $x('advent-late', '', 'purple', $fmt('advent_late'), 'advent', self::PRIVILEGED);
            }

            return $x('advent-weekday', '', 'purple', $fmt('advent_weekday', $week), 'advent', self::WEEKDAY);
        }
        if ($d >= $t['christmas']) {
            $c = $t['christmas'];
            if ($d == $c) {
                return $x('christmas', 'S', 'white', $n['christmas'], 'christmas', self::MAJOR);
            }
            $family = $c->format('N') === '7' ? $c->modify('+5 days') : $c->modify('+' . (7 - (int) $c->format('N')) . ' days');
            if ($d == $family) {
                return $x('holy-family', 'F', 'white', $n['holy_family'], 'christmas', self::FEAST_LORD);
            }

            return $x('octave-day', '', 'white', $fmt('octave_day', $days($d, $c) + 1), 'christmas', self::PRIVILEGED);
        }

        // Ordinary Time, with the movable celebrations after Pentecost.
        $p = $t['pentecost'];
        $king = $t['advent1']->modify('-7 days');
        $corpus = $p->modify(!empty($opt['corpus_sunday']) ? '+14 days' : '+11 days');
        $fixed = [
            [$p->modify('+7 days'), 'trinity', 'S', 'white', self::SOLEMNITY],
            [$corpus, 'corpus', 'S', 'white', self::SOLEMNITY],
            [$p->modify('+19 days'), 'sacred_heart', 'S', 'white', self::SOLEMNITY],
            [$king, 'christ_king', 'S', 'white', self::SOLEMNITY],
        ];
        foreach ($fixed as [$when, $key, $rank, $color, $level]) {
            if ($d == $when) {
                return $x(str_replace('_', '-', $key), $rank, $color, $n[$key], 'ordinary', $level);
            }
        }
        if ($d == $p->modify('+1 day')) {
            $extra[] = $mov('mother-church', 'M', 'white', 'mother_church', self::TEMPORAL_MEMORIAL);
        }
        if ($d == $p->modify('+20 days')) {
            $extra[] = $mov('immaculate-heart', 'M', 'white', 'immaculate_heart', self::TEMPORAL_MEMORIAL);
        }
        if (!empty($opt['high_priest']) && $d == $p->modify('+4 days')) {
            $extra[] = $mov('high-priest', 'F', 'white', 'high_priest', self::FEAST_PROPER);
        }
        $week = $d < $t['ash']
            ? intdiv($days($weekStart, $t['baptism']), 7) + 1
            : 34 - intdiv($days($t['advent1'], $weekStart), 7) + 1;
        $row = $sun ? $x('ot-sunday-' . $week, '', 'green', $fmt('ot_sunday', $week), 'ordinary', self::SUNDAY)
            : $x('ot-weekday', '', 'green', $fmt('ot_weekday', $week), 'ordinary', self::WEEKDAY);
        $row['extra'] = $extra;

        return $row;
    }

    /** @param array<string, mixed> $n */
    private function format(string $tpl, array $n, int $dow, int $num, int $day): string
    {
        return strtr($tpl, [
            '{dow}' => $n['weekdays'][$dow - 1],
            '{n}' => self::roman($num),
            '{ord}' => self::ordinal($num),
            '{day}' => (string) $day,
        ]);
    }

    /** @return array<string, mixed> */
    private function names(string $lang): array
    {
        $l = strtolower(substr($lang, 0, 2));

        return $this->data['names'][$l] ?? $this->data['names']['en'];
    }

    /** @param array<string, string> $titles */
    private function pick(array $titles, string $lang): string
    {
        $l = strtolower(substr($lang, 0, 2));

        return $titles[$lang] ?? $titles[$l] ?? $titles['en'] ?? (string) reset($titles);
    }

    /** @return array{id: string, rank: string, color: string, title: string, season: string, level: int} */
    private function row(string $id, string $rank, string $color, string $title, string $season, int $level): array
    {
        return compact('id', 'rank', 'color', 'title', 'season', 'level');
    }

    public static function roman(int $n): string
    {
        $out = '';
        foreach (['XL' => 40, 'X' => 10, 'IX' => 9, 'V' => 5, 'IV' => 4, 'I' => 1] as $r => $v) {
            for (; $n >= $v; $n -= $v) {
                $out .= $r;
            }
        }

        return $out;
    }

    public static function ordinal(int $n): string
    {
        $s = ($n % 100 >= 11 && $n % 100 <= 13) ? 'th' : (['th', 'st', 'nd', 'rd'][$n % 10] ?? 'th');

        return $n . $s;
    }
}
