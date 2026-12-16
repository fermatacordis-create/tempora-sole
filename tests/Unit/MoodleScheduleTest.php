<?php

declare(strict_types=1);

namespace Tempora\Tests\Unit;

use local_tempora\schedule;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../adapters/moodle/classes/schedule.php';

final class MoodleScheduleTest extends TestCase
{
    private static function at(string $local, string $timezone = 'Europe/Madrid'): int
    {
        return (new \DateTimeImmutable($local, new \DateTimeZone($timezone)))->getTimestamp();
    }

    public function testRemindersFallSevenDaysOneDayAndTwoHoursBefore(): void
    {
        $triggers = (new schedule('Europe/Madrid'))->triggers(self::at('2027-01-04 10:30'), ['2h', '7d', '1d']);

        self::assertSame([
            '7d' => self::at('2026-12-28 10:30'),
            '1d' => self::at('2027-01-03 10:30'),
            '2h' => self::at('2027-01-04 08:30'),
        ], $triggers);
    }

    public function testDaysKeepTheHourWhenClocksChange(): void
    {
        // El cambio de hora es el 28 de marzo de 2027.
        $triggers = (new schedule('Europe/Madrid'))->triggers(self::at('2027-03-29 09:00'), ['7d', '2h']);

        self::assertSame(self::at('2027-03-22 09:00'), $triggers['7d']);
        self::assertSame(self::at('2027-03-29 07:00'), $triggers['2h']);
    }

    public function testOnlyTheLatestReminderIsDue(): void
    {
        $schedule = new schedule('Europe/Madrid');
        $exam = self::at('2027-01-14 10:00');
        $due = static fn (string $now): ?string => $schedule->due($exam, schedule::DEFAULTS, self::at($now));

        self::assertNull($due('2027-01-07 09:59:59'));
        self::assertSame('7d', $due('2027-01-07 10:00'));
        self::assertSame('7d', $due('2027-01-11 10:00'));
        self::assertSame('1d', $due('2027-01-13 10:00'));
        self::assertSame('2h', $due('2027-01-14 09:55'));
        self::assertNull($due('2027-01-14 10:00'));
        self::assertNull($schedule->due($exam, [], self::at('2027-01-14 09:00')));
    }

    public function testBannerStartsWithTheFirstReminder(): void
    {
        $schedule = new schedule('Europe/Madrid');
        $exam = self::at('2027-01-14 10:00');

        self::assertSame(self::at('2027-01-13 10:00'), $schedule->banner_from($exam, ['2h', '1d']));
        self::assertSame(self::at('2027-01-07 10:00'), $schedule->banner_from($exam, ['']));
    }

    public function testUnknownRemindersAreIgnored(): void
    {
        self::assertSame(['14d', '1h'], schedule::clean(['1h', '9d', '', '14d']));
    }

    public function testTheBusCarriesOnlyTheContract(): void
    {
        $schedule = new schedule('UTC');
        $seen = [];
        $schedule->subscribe(static function ($message) use (&$seen): void {
            $seen[] = $message->toArray();
        });
        $schedule->announce('exam-7');

        self::assertSame([['event_id' => 'exam-7', 'action' => 'notify.exam', 'mode' => 'micro', 'duration_ms' => 0, 'context' => []]], $seen);
    }
}
