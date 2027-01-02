<?php

declare(strict_types=1);

namespace Tempora\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Tempora\Liturgy\RomanCalendar;

final class RomanCalendarTest extends TestCase
{
    private static RomanCalendar $cal;

    public static function setUpBeforeClass(): void
    {
        self::$cal = RomanCalendar::fromFile();
    }

    /** @return array{string, string, string} rank, color and title of the day */
    private function day(int $year, string $date, string $region = 'es', string $lang = 'es'): array
    {
        $p = self::$cal->year($year, $region, $lang)["$year-$date"][0];

        return [$p['rank'], $p['color'], $p['title']];
    }

    public function testEveryDayHasOneCelebrationFirst(): void
    {
        foreach ([2027, 2028, 2029, 2030] as $y) {
            $days = self::$cal->year($y, 'es-menorca');
            self::assertCount($y === 2028 ? 366 : 365, $days);
            foreach ($days as $date => $list) {
                self::assertNotSame([], $list, $date);
                self::assertNotSame('', $list[0]['title'], $date);
                self::assertNotSame('m', $list[0]['rank'], "$date: an optional memorial never takes the day");
            }
        }
    }

    public function testSeasonsAndWeeks(): void
    {
        self::assertSame(['', 'purple', 'Miércoles de Ceniza'], $this->day(2029, '02-14'));
        self::assertSame(['', 'white', 'Domingo de Pascua de la Resurrección del Señor'], $this->day(2029, '04-01'));
        self::assertSame(['', 'green', 'Viernes de la I Semana del Tiempo Ordinario'], $this->day(2027, '01-15'));
        self::assertSame(['', 'purple', 'IV Domingo de Cuaresma «Laetare»'], $this->day(2027, '03-07'));
        self::assertSame(['', 'purple', 'Feria de Adviento (17 de diciembre)'], $this->day(2027, '12-17'));
        self::assertSame(['', 'white', 'Día V dentro de la Octava de la Natividad del Señor'], $this->day(2027, '12-29'));
        self::assertSame(['', 'purple', 'I Domingo de Adviento'], $this->day(2029, '12-02'));
        self::assertSame(['S', 'white', 'Nuestro Señor Jesucristo, Rey del Universo'], $this->day(2030, '11-24'));
        self::assertSame(['', 'green', 'Friday in the 1st Week in Ordinary Time'], $this->day(2027, '01-15', 'es', 'en'));
    }

    public function testImpededSolemnitiesMove(): void
    {
        // 25 March 2029 is Palm Sunday: the Annunciation goes to the Monday after the Easter octave.
        self::assertSame('La Anunciación del Señor', $this->day(2029, '04-09')[2]);
        // 8 December 2030 is a Sunday of Advent: the Immaculate Conception moves to Monday, in blue in Spain.
        self::assertSame(['S', 'blue', 'La Inmaculada Concepción de la Bienaventurada Virgen María'], $this->day(2030, '12-09'));
        self::assertSame(['S', 'white', 'The Immaculate Conception of the Blessed Virgin Mary'], $this->day(2030, '12-09', 'general', 'en'));
        // 19 March 2028 is a Sunday of Lent: Saint Joseph on Monday.
        self::assertSame('San José, esposo de la Bienaventurada Virgen María', $this->day(2028, '03-20')[2]);
    }

    public function testRegions(): void
    {
        self::assertSame(['S', 'red', 'Santiago, apóstol'], $this->day(2029, '07-25'));
        self::assertSame(['F', 'red', 'Saint James, apostle'], $this->day(2029, '07-25', 'general', 'en'));
        self::assertSame(['S', 'white', 'San Antonio, abad'], $this->day(2029, '01-17', 'es-menorca'));
        self::assertSame(['M', 'white', 'San Antonio, abad'], $this->day(2029, '01-17'));
        // Spain keeps the Ascension on Sunday; the general calendar on Thursday.
        self::assertSame('La Ascensión del Señor', $this->day(2029, '05-13')[2]);
        self::assertSame('Ascension of the Lord', $this->day(2029, '05-10', 'general', 'en')[2]);
        // Menorca: Our Lady Help of Christians outranks the Spanish feast of Christ the High Priest.
        self::assertSame('María, Auxilio de los cristianos', $this->day(2029, '05-24', 'es-menorca')[2]);
        self::assertSame('Nuestro Señor Jesucristo, Sumo y Eterno Sacerdote', $this->day(2029, '05-24')[2]);
    }

    public function testMemorialsInLentBecomeCommemorations(): void
    {
        $list = self::$cal->year(2027, 'es')['2027-03-17'];
        self::assertSame('', $list[0]['rank']);
        self::assertSame(['m*', 'San Patricio, obispo'], [$list[1]['rank'], $list[1]['title']]);
    }

    public function testNumerals(): void
    {
        self::assertSame('XXXIV', RomanCalendar::roman(34));
        self::assertSame('22nd', RomanCalendar::ordinal(22));
        self::assertSame('11th', RomanCalendar::ordinal(11));
    }
}
