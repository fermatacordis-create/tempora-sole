<?php

declare(strict_types=1);

namespace Tempora\Tests\Integration;

use PHPUnit\Framework\TestCase;
use Tempora\Site\Agenda;
use Tempora\Site\PackLoader;
use Tempora\Site\SiteRuntime;
use Tempora\Site\Templates;
use Tempora\Authority\AuthorityProviders;
use Tempora\Liturgy\LiturgyAuthority;
use Tempora\Resolver\Resolver;
use Tempora\Rules\RuleEngine;

/** Asistente: de la plantilla elegida a la agenda. */
final class WordPressTemplatesTest extends TestCase
{
    private const TZ = 'Europe/Madrid';

    protected function setUp(): void
    {
        require_once __DIR__ . '/../wordpress-stubs.php';
        require_once dirname(__DIR__, 2) . '/adapters/wordpress/includes/templates.php';
    }

    private static function day(\DateTimeImmutable $d): string
    {
        return $d->format('j/n');
    }

    public function test_every_template_gives_valid_items_with_a_date(): void
    {
        $root = dirname(__DIR__, 2);
        $now = new \DateTimeImmutable('2026-12-16 12:00', new \DateTimeZone(self::TZ));
        $runtime = new SiteRuntime(new PackLoader("$root/packs"), new Resolver(new RuleEngine(), AuthorityProviders::fromDirectory("$root/data/authority")));

        foreach (['', 'ES', 'MX', 'FR', 'DE', 'US', 'CN', 'JP'] as $country) {
            foreach (['north', 'south'] as $hemisphere) {
                foreach (tempora_templates($country, $hemisphere, $now, true) as $id => $template) {
                    $this->assertArrayHasKey($template['group'], tempora_template_groups());
                    $input = (($template['dates'][0] ?? null) === '' ? ['from' => '2027-08-01', 'to' => '2027-08-31'] : []) + (empty($template['products']) ? [] : ['products' => ['5']]);
                    $registry = $runtime->registry(['packs' => $template['packs']]);
                    $rows = Templates::rows($id, $template, $input, true, self::day(...));
                    $this->assertCount(count(array_filter($template['pieces'], static fn (array $p): bool => empty($p['off']))), $rows);
                    foreach ($rows as $row) {
                        $label = "$country $hemisphere {$row['tpl']}";
                        // La página la elige el administrador: sin ella, no se puede guardar.
                        $this->assertSame(Agenda::isPage($row) ? ['agenda_page'] : [], Agenda::errors($row), $label);
                        $this->assertStringStartsWith("$id:", $row['tpl'], $label);
                        $this->assertStringNotContainsString('{', $row['text'] . $row['detail'], $label);
                        $rule = Agenda::rule($row, $registry);
                        $this->assertNotNull($rule, $label);
                        $this->assertNotNull($runtime->next($rule, self::TZ, $now), $label);
                    }
                }
            }
        }
    }

    public function test_each_religion_gets_its_year(): void
    {
        $root = dirname(__DIR__, 2);
        $now = new \DateTimeImmutable('2027-01-02 12:00', new \DateTimeZone(self::TZ));
        $runtimes = [];
        $runtime = static function (string $region) use ($root, &$runtimes): SiteRuntime {
            if (!isset($runtimes[$region])) {
                $authority = AuthorityProviders::fromDirectory("$root/data/authority");
                LiturgyAuthority::register($authority, $region);
                $runtimes[$region] = new SiteRuntime(new PackLoader("$root/packs"), new Resolver(new RuleEngine(), $authority));
            }

            return $runtimes[$region];
        };
        // Sin religión, el asistente no enseña ningún calendario religioso propio.
        $this->assertSame([], array_filter(tempora_templates('ES', 'north', $now), static fn (array $t): bool => $t['group'] === 'faith'));

        $calendars = ['catholic' => ['general', 'es-menorca'], 'orthodox' => array_keys(tempora_byzantine_calendars()), 'eastern-catholic' => array_keys(tempora_byzantine_calendars())];
        foreach (array_keys(tempora_faiths()) as $faith) {
            foreach ($calendars[$faith] ?? [''] as $region) {
                $templates = array_filter(tempora_templates('ES', 'north', $now, false, $faith, $region), static fn (array $t): bool => $t['group'] === 'faith');
                $this->assertNotSame([], $templates, $faith);
                foreach ($templates as $id => $template) {
                    $registry = $runtime($region)->registry(['packs' => $template['packs']]);
                    foreach (Templates::rows($id, $template, [], true, self::day(...)) as $row) {
                        $label = "$faith $region {$row['tpl']}";
                        $this->assertSame([], Agenda::errors($row), $label);
                        $this->assertNotNull($runtime($region)->next(Agenda::rule($row, $registry), self::TZ, $now), $label);
                    }
                }
            }
        }

        // El año católico de Menorca: sus propios, lo que viene marcado y los textos.
        $year = tempora_templates('ES', 'north', $now, false, 'catholic', 'es-menorca')['liturgical-year'];
        $this->assertSame(['liturgy-roman', 'liturgy-roman-europe', 'liturgy-roman-es', 'liturgy-roman-es-menorca'], $year['packs']);
        $this->assertArrayHasKey('roman-our-lady-of-toro', $year['pieces']);
        $this->assertFalse($year['pieces']['roman-saint-anthony-abbot']['off'], 'Solemnidad en Menorca');
        $this->assertTrue($year['pieces']['roman-saint-andrew-apostle']['off'], 'Fiesta');
        $this->assertFalse($year['pieces']['roman-christmas']['off']);
        $this->assertSame('¡Feliz Navidad!', $year['pieces']['roman-christmas']['text']);
        $this->assertSame('Hoy: Viernes Santo en la Pasión del Señor', $year['pieces']['roman-good-friday']['text']);
        $this->assertStringStartsWith('Hoy celebramos: ', $year['pieces']['roman-the-assumption-of-the-blessed-virgin-mary']['text']);
        $this->assertArrayNotHasKey('roman-our-lady-of-toro', tempora_templates('ES', 'north', $now, false, 'catholic', 'es')['liturgical-year']['pieces']);

        $registry = $runtime('es-menorca')->registry(['packs' => $year['packs']]);
        $next = static fn (string $event): string => $runtime('es-menorca')->next(Agenda::rule(Agenda::normalize(['what' => 'banner', 'when' => $event, 'text' => 'x']), $registry), self::TZ, $now)->start->format('Y-m-d');
        $this->assertSame('2027-01-17', $next('roman-saint-anthony-abbot'));
        $this->assertSame('2027-03-28', $next('roman-easter'));
        $this->assertSame('2027-11-28', $next('roman-new-year'));

        // Rito bizantino: el calendario elegido decide el paquete; lo que no vale, al calendario nuevo.
        $east = static fn (string $faith, string $cal): array => tempora_templates('ES', 'north', $now, false, $faith, $cal);
        $old = $east('orthodox', 'byzantine-old')['faith-year-byzantine-old'];
        $this->assertSame(['byzantine-old'], $old['packs']);
        $this->assertSame('El año del rito bizantino', $old['name']);
        $this->assertSame('¡Cristo ha resucitado! ¡En verdad ha resucitado!', $old['pieces']['byz-old-pascha']['text']);
        $this->assertSame('¡Cristo nace! ¡Glorificadle!', $old['pieces']['byz-old-nativity']['text']);
        $this->assertSame('Gran Cuaresma', $old['pieces']['byz-old-great-lent']['text']);
        $this->assertSame('Hoy: Año nuevo eclesiástico (Indicción)', $old['pieces']['byz-old-church-new-year']['text']);
        $this->assertArrayHasKey('faith-year-byzantine-new', $east('eastern-catholic', 'es-menorca'));
        $this->assertArrayHasKey('faith-year-byzantine-gregorian', $east('eastern-catholic', 'byzantine-gregorian'));

        $at = static function (string $pack, string $event) use ($runtime, $now): string {
            $o = $runtime('general')->next(Agenda::rule(Agenda::normalize(['what' => 'banner', 'when' => $event, 'text' => 'x']), $runtime('general')->registry(['packs' => [$pack]])), self::TZ, $now);

            return $o->start->format('Y-m-d') . '/' . $o->end->format('Y-m-d');
        };
        // A 2 de enero de 2027: Navidad del calendario antiguo el 7 de enero, dentro de su ayuno; Pascua oriental el 2 de mayo.
        $this->assertSame('2027-01-07/2027-01-07', $at('byzantine-old', 'byz-old-nativity'));
        $this->assertSame('2026-11-28/2027-01-06', $at('byzantine-old', 'byz-old-nativity-fast'));
        $this->assertSame('2027-09-14/2027-09-14', $at('byzantine-old', 'byz-old-church-new-year'));
        $this->assertSame('2027-05-02/2027-05-02', $at('byzantine-new', 'byz-new-pascha'));
        $this->assertSame('2027-09-01/2027-09-01', $at('byzantine-new', 'byz-new-church-new-year'));
        $this->assertSame('2027-03-28/2027-03-28', $at('byzantine-gregorian', 'byz-greg-pascha'));
        $this->assertSame('2027-03-15/2027-04-23', $at('byzantine-new', 'byz-new-great-lent'));
    }

    public function test_whole_campaigns_cover_the_season(): void
    {
        $root = dirname(__DIR__, 2);
        $now = new \DateTimeImmutable('2026-10-01 12:00', new \DateTimeZone(self::TZ));
        $runtime = new SiteRuntime(new PackLoader("$root/packs"));
        $starts = static function (array $template, string $id) use ($runtime, $now): array {
            $registry = $runtime->registry(['packs' => $template['packs']]);
            $out = [];
            foreach (Templates::rows($id, $template, [], true, static fn (\DateTimeImmutable $d): string => $d->format('j/n')) as $row) {
                $next = $runtime->next(Agenda::rule($row, $registry), self::TZ, $now);
                $out[explode(':', $row['tpl'])[1]] = $next->start->format('Y-m-d') . '/' . $next->end->format('Y-m-d');
            }

            return $out;
        };

        // Black Friday: cuenta atrás la semana antes del lunes, una oferta por día, el viernes, el lunes cibernético.
        $bf = $starts(tempora_templates('ES', 'north', $now, true)['black-friday'], 'black-friday');
        $this->assertSame('2026-11-16/2026-11-22', $bf['count']);
        $this->assertSame('2026-11-23/2026-11-23', $bf['mon']);
        $this->assertSame('2026-11-26/2026-11-26', $bf['thu']);
        $this->assertSame('2026-11-27/2026-11-27', $bf['window']);
        $this->assertSame('2026-11-30/2026-11-30', $bf['cyber']);
        $this->assertSame('2026-11-23/2026-11-30', $bf['notice']);

        // Navidad entera: de la cuenta atrás a Reyes, con Navidad y Año Nuevo cerrados.
        $es = tempora_templates('ES', 'north', $now, false)['christmas-season'];
        $xmas = $starts($es, 'christmas-season');
        $this->assertSame('2026-12-01/2026-12-24', $xmas['count']);
        $this->assertSame('2026-12-25/2026-12-25', $xmas['xmas']);
        $this->assertSame('2027-01-05/2027-01-06', $xmas['kings']);
        $this->assertSame('1', $es['pieces']['xmas']['shut']);
        $this->assertTrue(tempora_templates('FR', 'north', $now, false)['christmas-season']['pieces']['kings']['off']);

        // San Valentín: el aviso acaba antes de que salga el de última hora.
        $val = $starts(tempora_templates('ES', 'north', $now, true)['valentine'], 'valentine');
        $this->assertSame('2027-02-07/2027-02-12', $val['notice']);
        $this->assertSame('2027-02-13/2027-02-14', $val['late']);

        // Rebajas: aviso dos días antes y la última semana al final, en enero y en verano.
        $jan = $starts(tempora_templates('ES', 'north', $now, true)['winter-sales'], 'winter-sales');
        $this->assertSame('2027-01-05/2027-01-06', $jan['soon']);
        $this->assertSame('2027-02-22/2027-02-28', $jan['last']);
        $summer = $starts(tempora_templates('ES', 'north', $now, true)['summer-sales'], 'summer-sales');
        $this->assertSame('2027-08-25/2027-08-31', $summer['last']);

        // Madre: el agradecimiento sale el día después.
        $mother = $starts(tempora_templates('ES', 'north', $now, true)['mothers-day'], 'mothers-day');
        $this->assertSame('2027-05-03/2027-05-03', $mother['thanks']);

        // Citas antes de las fiestas: del 20 de noviembre al 20 de diciembre.
        $dates = $starts(tempora_templates('ES', 'north', $now, false)['appointments-christmas'], 'appointments-christmas');
        $this->assertSame('2026-11-20/2026-12-20', $dates['notice']);
        $this->assertSame('2026-12-13/2026-12-20', $dates['window']);
    }

    public function test_greetings_in_the_visitor_language(): void
    {
        $all = tempora_templates('ES', 'north', new \DateTimeImmutable('2026-10-01'), false);
        $pieces = $all['lunar-new-year-greetings']['pieces'];
        $this->assertSame(['zh', 'ko', 'vi'], array_keys($pieces));
        foreach ($pieces as $code => $piece) {
            $this->assertSame([$code], Agenda::normalize($piece)['langs']);
        }
        $this->assertSame('seollal', $pieces['ko']['when']);
        $this->assertSame(['chuseok'], array_column(array_filter($all['mid-autumn-greetings']['pieces'], static fn (array $p): bool => $p['langs'] === ['ko']), 'when'));
    }

    public function test_greetings_and_easter_respect_each_country(): void
    {
        $now = new \DateTimeImmutable('2026-10-01 12:00', new \DateTimeZone(self::TZ));
        $es = tempora_templates('ES', 'north', $now, false);
        $greet = $es['public-greetings-es']['pieces'];
        $this->assertNotEmpty($greet);
        // Los días de duelo o recuerdo no se felicitan.
        $this->assertArrayNotHasKey('es-good-friday', $greet);
        $this->assertArrayNotHasKey('es-all-saints', $greet);
        $this->assertArrayNotHasKey('us-memorial', tempora_templates('US', 'north', $now, false)['public-greetings-us']['pieces']);
        foreach ($greet as $piece) {
            $this->assertSame('banner', $piece['what']);
            $this->assertArrayNotHasKey('shut', $piece);
        }

        // Viernes Santo cerrado solo donde es festivo en todo el país.
        $this->assertFalse($es['easter-hours']['pieces']['friday']['off']);
        $this->assertTrue(tempora_templates('FR', 'north', $now, false)['easter-hours']['pieces']['friday']['off']);
    }

    public function test_launch_is_a_presale_with_its_price(): void
    {
        $template = tempora_templates('ES', 'north', new \DateTimeImmutable('2026-12-16'), true)['own-launch'];
        $rows = Templates::rows('own-launch', $template, ['from' => '2026-12-17', 'to' => '2027-01-14', 'products' => ['5']], true, self::day(...), [Templates::BACK]);
        $by = array_column($rows, null, 'what');
        $this->assertSame(['banner', 'label', 'presale', 'discount'], array_keys($by));
        $this->assertSame([5], $by['presale']['products']);
        $this->assertTrue($by['discount']['launch']);
        $this->assertStringContainsString('{back}', Templates::canon($by['banner']['text']));
        $this->assertArrayNotHasKey('own-launch', tempora_templates('ES', 'north', new \DateTimeImmutable('2026-12-16')));
    }

    public function test_seasons_follow_the_hemisphere(): void
    {
        $when = static fn (string $hemisphere): string => tempora_templates('ES', $hemisphere, new \DateTimeImmutable('2026-12-16'))['summer']['pieces']['notice']['when'];
        $this->assertSame('solstice-june', $when('north'));
        $this->assertSame('solstice-december', $when('south'));
    }

    public function test_holidays_say_when_you_are_back_and_respect_choices(): void
    {
        $template = tempora_templates('ES', 'north', new \DateTimeImmutable('2026-12-16'))['holidays'];
        $rows = Templates::rows('holidays', $template, [
            'from' => '2027-08-01', 'to' => '2027-08-31', 'url' => '/contacto/', 'color' => '#123456',
            'p' => ['window' => ['on' => '1', 'text' => 'Hasta pronto', 'detail' => 'Abrimos el {vuelta}'], 'notice' => ['text' => 'No']],
        ], false, self::day(...));

        $this->assertCount(1, $rows);
        $this->assertSame(
            ['Hasta pronto', 'Abrimos el 1/9', '/contacto/', '#123456', false],
            [$rows[0]['text'], $rows[0]['detail'], $rows[0]['url'], $rows[0]['color'], $rows[0]['on']]
        );
        $this->assertSame(['holidays'], Templates::used($rows));
        $this->assertContains('agenda_dates', Agenda::errors(Templates::rows('holidays', $template, [], true, self::day(...))[0]));
    }

    public function test_discounts_need_a_shop_and_come_unticked(): void
    {
        $now = new \DateTimeImmutable('2026-12-16');
        foreach (tempora_templates('ES', 'north', $now) as $id => $template) {
            $this->assertSame([], array_filter($template['pieces'], static fn (array $p): bool => isset($p['amount'])), $id);
        }

        $friday = tempora_templates('ES', 'north', $now, true)['black-friday'];
        $kinds = static fn (array $input): array => array_column(Templates::rows('black-friday', $friday, $input, true, self::day(...)), 'what');
        $this->assertNotContains('discount', $kinds([]));
        $this->assertSame(['discount'], $kinds(['p' => ['price' => ['on' => '1', 'amount' => '30']]]));
    }

    public function test_coupon_notice_says_its_code(): void
    {
        $template = tempora_templates('ES', 'north', new \DateTimeImmutable('2026-12-16'), true)['own-coupon'];
        $rows = Templates::rows('own-coupon', $template, [
            'from' => '2027-03-01', 'to' => '2027-03-08',
            'p' => ['coupon' => ['on' => '1', 'code' => 'MARZO', 'amount' => '12,5', 'max' => '100', 'each' => '1'], 'notice' => ['on' => '1', 'text' => '{codigo}: {descuento}']],
        ], true, self::day(...), [], static fn (array $row): string => str_replace('.', ',', $row['amount']) . " %");

        $this->assertSame(['MARZO', '12.5', true], [$rows[0]['code'], $rows[0]['amount'], $rows[0]['nosale']]);
        $this->assertSame(['100', '1'], [$rows[0]['max'], $rows[0]['each']]);
        $this->assertSame('MARZO: 12,5 %', $rows[1]['text']);
    }

    public function test_campaign_shares_dates_and_keeps_order(): void
    {
        $all = tempora_templates('ES', 'north', new \DateTimeImmutable('2026-12-16'), true);
        $rows = Templates::rows('own-campaign', $all['own-campaign'], ['from' => '2027-03-01', 'to' => '2027-03-08'], true, self::day(...), [Templates::AMOUNT, Templates::LEFT]);
        $this->assertSame('{descuento} de descuento: quedan {quedan}', $rows[2]['text'], 'se rellena al enseñarlo');
        [$campaign, $rows] = Templates::campaign('Marzo', $rows, false);
        $this->assertSame(['confetti', 'popup', 'banner', 'discount'], array_column($rows, 'what'));
        $this->assertSame([$campaign['id']], array_values(array_unique(array_column($rows, 'camp'))));
        $this->assertSame([false], array_values(array_unique(array_column($rows, 'own'))));

        // Apagar la campaña apaga todo; las líneas siguen encendidas para cuando se vuelva a encender.
        $settings = ['agenda' => $rows, 'campaigns' => [$campaign]];
        $this->assertSame([false], array_values(array_unique(array_column(Agenda::rows($settings), 'on'))));
        $this->assertSame([true], array_values(array_unique(array_column(Agenda::plain($settings), 'on'))));

        // Mover la campaña mueve sus líneas, menos las que tienen otras fechas.
        $moved = Agenda::campaign(['from' => '2027-04-01', 'to' => '2027-04-02'] + $campaign);
        $this->assertSame('2027-04-01', Agenda::follow($rows[0], $moved)['from']);
        $this->assertSame('2027-03-01', Agenda::follow(['own' => true] + $rows[0], $moved)['from']);

        [$christmas, $rows] = Templates::campaign('Navidad', Templates::rows('christmas', $all['christmas'], [], true, self::day(...)), true);
        $this->assertSame(['christmas-campaign', [false, true, true]], [$christmas['when'], array_column($rows, 'own')]);
    }

    public function test_braces_work_in_both_languages(): void
    {
        $this->assertSame('{discount} {left}', Templates::canon('{descuento} {quedan}'));
        $this->assertSame('3 3', strtr('{left} {quedan}', Templates::both([Templates::LEFT => '3'])));
    }

    /** Un texto sin traducir saldría en inglés en una web en español. */
    public function test_spanish_is_complete(): void
    {
        $po = (string) file_get_contents(dirname(__DIR__, 2) . '/adapters/wordpress/languages/tempora-sole-es_ES.po');
        preg_match_all('/\nmsgid ((?:"[^\n]*"\n)+)(?:msgid_plural [^\n]*\n)?msgstr(?:\[0\])? ""\n(?!")/', $po, $empty);
        $this->assertSame([], $empty[1]);
        $this->assertStringNotContainsString('#, fuzzy', $po);
    }

    public function test_page_with_dates(): void
    {
        $template = tempora_templates('ES', 'north', new \DateTimeImmutable('2026-12-16'))['own-page'];
        $rows = Templates::rows('own-page', $template, [
            'from' => '2027-03-01', 'to' => '2027-03-08', 'color' => '#112233',
            'p' => ['page' => ['on' => '1', 'page' => '42'], 'notice' => ['on' => '1', 'text' => 'Entra']],
        ], true, self::day(...));

        $this->assertSame(['page', 42, '#112233', 'message'], [$rows[0]['what'], $rows[0]['page'], $rows[0]['outcolor'], $rows[0]['out']]);
        $this->assertSame([], Agenda::errors($rows[0]));
        $this->assertSame('page.open', Agenda::message($rows[0])->action);
    }

    public function test_closed_in_christmas_starts_with_the_current_season(): void
    {
        $dates = static fn (string $now): array => tempora_templates('ES', 'north', new \DateTimeImmutable($now))['closed-christmas']['dates'];
        $this->assertSame(['2026-12-24', '2027-01-06'], $dates('2026-12-16'));
        $this->assertSame(['2026-12-24', '2027-01-06'], $dates('2027-01-03'));
        $this->assertSame(['2027-12-24', '2028-01-06'], $dates('2027-01-07'));
    }

    public function test_year_round_templates_fall_on_their_days(): void
    {
        $root = dirname(__DIR__, 2);
        $now = new \DateTimeImmutable('2026-12-16 12:00', new \DateTimeZone(self::TZ));
        $runtime = new SiteRuntime(new PackLoader("$root/packs"));
        $starts = static function (string $country, string $hemisphere, string $id, bool $shop = false) use ($runtime, $now): array {
            $template = tempora_templates($country, $hemisphere, $now, $shop)[$id];
            $registry = $runtime->registry(['packs' => $template['packs']]);
            $out = [];
            foreach (Templates::rows($id, $template, [], true, self::day(...)) as $row) {
                $next = $runtime->next(Agenda::rule($row, $registry), self::TZ, $now);
                $out[explode(':', $row['tpl'])[1]] = $next->start->format('Y-m-d') . '/' . $next->end->format('Y-m-d');
            }

            return $out;
        };

        // Blue Monday: el tercer lunes de enero. Carnaval: del Jueves Lardero al Martes de Carnaval (Pascua de 2027, 28 de marzo).
        $this->assertSame('2027-01-18/2027-01-18', $starts('ES', 'north', 'blue-monday')['notice']);
        $this->assertSame('2027-01-30/2027-02-09', $starts('ES', 'north', 'carnival')['notice']);
        $this->assertSame('2027-02-04/2027-02-09', $starts('ES', 'north', 'carnival')['party']);

        // Fin de curso: junio en el norte, julio en México, diciembre en el sur.
        $school = $starts('ES', 'north', 'school-year-end');
        $this->assertSame('2027-05-30/2027-07-04', $school['summer']);
        $this->assertSame('2027-06-20/2027-07-20', $school['enrol']);
        $this->assertArrayNotHasKey('gifts', $school);
        $this->assertArrayHasKey('gifts', $starts('ES', 'north', 'school-year-end', true));
        $this->assertSame('2027-07-15/2027-07-15', $starts('MX', 'north', 'school-year-end')['confetti']);
        $this->assertSame('2027-12-15/2027-12-15', $starts('ES', 'south', 'school-year-end')['confetti']);
        $this->assertSame('2026-12-15/2026-12-22', $starts('ES', 'north', 'term-ends')['christmas']);
        $this->assertArrayNotHasKey('term-ends', tempora_templates('ES', 'south', $now));

        // Abuelos: 26 de julio en España; en Estados Unidos, el domingo después del Día del Trabajo.
        $grand = $starts('ES', 'north', 'grandparents-day');
        $this->assertSame('2027-07-19/2027-07-25', $grand['notice']);
        $this->assertSame('2027-07-26/2027-07-26', $grand['day']);
        $this->assertSame('2027-09-12/2027-09-12', $starts('US', 'north', 'grandparents-day')['day']);
        $this->assertArrayNotHasKey('grandparents-day', tempora_templates('FR', 'north', $now));

        // Solo en España: Sant Joan, la renta, las escapadas y las fiestas de las comunidades, que vienen desmarcadas.
        $this->assertSame('2027-06-18/2027-06-24', $starts('ES', 'north', 'sant-joan')['notice']);
        $book = $starts('ES', 'north', 'book-day');
        $this->assertSame('2027-04-20/2027-04-23', $book['notice']);
        $this->assertSame('2027-04-23/2027-04-23', $book['petals']);
        $this->assertSame('2027-04-20/2027-04-23', $starts('FR', 'north', 'book-day')['notice']);
        $this->assertArrayNotHasKey('petals', $starts('FR', 'north', 'book-day'));
        $this->assertSame('2027-11-29/2027-12-08', $starts('ES', 'north', 'getaways-es')['es-constitution']);
        $this->assertSame([], $starts('ES', 'north', 'regional-greetings-es'));
        $all = tempora_templates('FR', 'north', $now);
        foreach (['sant-joan', 'tax-return-es', 'getaways-es', 'regional-greetings-es'] as $id) {
            $this->assertArrayNotHasKey($id, $all, $id);
        }

        // Fechas de partida que se cambian: la temporada en curso o la siguiente, según el hemisferio.
        $snow = tempora_templates('ES', 'north', $now)['snow-season'];
        $this->assertSame(['2026-12-01', '2027-03-31'], $snow['dates']);
        $this->assertSame(['2027-06-15', '2027-09-30'], tempora_templates('ES', 'south', $now)['snow-season']['dates']);
        $closing = tempora_templates('ES', 'north', $now)['season-closing'];
        $this->assertSame(['2027-10-01', '2027-10-31'], $closing['dates']);
        $this->assertStringContainsString('1/11', Templates::rows('season-closing', $closing, [], true, self::day(...))[0]['text']);
    }
}
