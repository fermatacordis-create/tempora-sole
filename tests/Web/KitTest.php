<?php

declare(strict_types=1);

namespace Tempora\Tests\Web;

use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;
use Tempora\Web\Denied;
use Tempora\Web\Kit;
use Tempora\Web\Plural;

/** El motor común, montado como en los ZIP, con un sistema de mentira. */
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class KitTest extends TestCase
{
    private static string $engine = '';
    private MemoryHost $host;

    protected function setUp(): void
    {
        self::$engine = sys_get_temp_dir() . '/tempora-engine-' . md5(dirname(__DIR__, 2)) . '-' . getmypid();
        exec('php ' . escapeshellarg(dirname(__DIR__, 2) . '/bin/build-engine.php') . ' ' . escapeshellarg(self::$engine) . ' 9.9.9', $out, $code);
        $this->assertSame(0, $code, implode("\n", $out));
        require_once self::$engine . '/boot.php';
        $this->host = new MemoryHost();
        $_GET = $_POST = [];
    }

    protected function tearDown(): void
    {
        exec('rm -rf ' . escapeshellarg(self::$engine));
    }

    private static function row(array $row = []): array
    {
        return $row + ['id' => 'abcdef01', 'on' => '1', 'what' => 'banner', 'from' => date('Y-m-d', time() - 86400), 'to' => date('Y-m-d', time() + 5 * 86400), 'text' => 'Rebajas <b>ya</b>', 'url' => '/ofertas/'];
    }

    public function test_screens_show_up_in_spanish_and_carry_the_address_of_the_panel(): void
    {
        Kit::start($this->host, true);
        $html = Kit::admin();
        $this->assertStringContainsString('Abrir el asistente', $html);
        $this->assertStringContainsString('Tempora <span', $html);
        $this->assertStringContainsString('9.9.9', $html);
        $this->assertStringContainsString('name="token" value="bueno"', $html);
        // Lo que aquí no existe no se ofrece.
        $this->assertStringNotContainsString('tp-tile-commerce', $html);
        $this->assertStringNotContainsString('tp-tile-page', $html);
        $this->assertStringNotContainsString('WordPress', $html);
        $this->assertStringNotContainsString('WooCommerce', $html);

        $_GET = [Kit::PAGE => 'tempora-assistant'];
        $html = Kit::admin();
        // Un formulario GET pierde la dirección: sus parámetros van como campos.
        $this->assertStringContainsString('<input type="hidden" name="controller" value="Tempora" /><input type="hidden" name="clave" value="abc" /><input type="hidden" name="tempora_page" value="tempora-assistant" />', $html);

        $_GET += ['tipo' => 'services', 'pais' => 'ES', 'hemisferio' => 'north'];
        $html = Kit::admin();
        $this->assertStringContainsString('Cerrado por vacaciones', $html);
        $this->assertStringNotContainsString('data-pick="own-page"', $html);
    }

    public function test_saves_the_schedule_and_rejects_forged_forms(): void
    {
        Kit::start($this->host, true);
        $_POST = ['action' => 'tempora_save_settings', 'tempora_end' => '1', 'token' => 'bueno', 'tempora_packs' => ['civic-es', 'inventado'], 'tempora_agenda' => [self::row()], 'tempora_country' => 'ES'];
        $this->assertTrue(Kit::isPost());
        $this->assertStringContainsString('saved=1', Kit::post());
        $saved = $this->host->get('tempora_settings');
        $this->assertSame(['civic-es'], $saved['packs']);
        $this->assertSame('Rebajas ya', $saved['agenda'][0]['text']);
        $this->assertSame(1, $this->host->purged);

        // Lo que está mal se vuelve a enseñar y no se guarda.
        $_POST['tempora_agenda'] = [self::row(['text' => ''])];
        Kit::post();
        $this->assertSame('Rebajas ya', $this->host->get('tempora_settings')['agenda'][0]['text']);
        $this->assertStringContainsString('Escribe el texto del aviso', Kit::admin());

        $_POST['token'] = 'malo';
        $this->expectException(Denied::class);
        Kit::post();
    }

    public function test_assistant_adds_a_campaign(): void
    {
        Kit::start($this->host, true);
        $_POST = ['action' => 'tempora_wizard', 'tempora_end' => '1', 'token' => 'bueno', 'tipo' => 'services', 'pais' => 'ES', 'hemisferio' => 'north', 'encender' => '1', 'tw' => ['holidays' => [
            'pick' => '1', 'from' => '2027-08-01', 'to' => '2027-08-31', 'p' => ['window' => ['on' => '1', 'text' => 'Vacaciones', 'detail' => 'Volvemos el {vuelta}.'], 'notice' => ['on' => '1', 'text' => 'Cerrado']],
        ]]];
        $this->assertStringContainsString('added=2', Kit::post());
        $saved = $this->host->get('tempora_settings');
        $this->assertCount(2, $saved['agenda']);
        $this->assertCount(1, $saved['campaigns']);
        $_POST = [];
        $this->assertStringContainsString('Volvemos el {vuelta}.', Kit::admin());
    }

    /** Uno de cada cuarenta códigos es todo cifras. Sin sus líneas en la pantalla, al guardar se perdían. */
    public function test_a_campaign_whose_code_is_all_digits_shows_its_lines(): void
    {
        $camp = static fn (string $id): array => ['id' => $id, 'name' => 'Campaña ' . $id, 'on' => '1', 'from' => '2027-08-01', 'to' => '2027-08-31'];
        $this->host->set('tempora_settings', [
            'agenda' => [self::row(['camp' => '0ba7ec69', 'text' => 'Línea primera']), self::row(['id' => 'abcdef02', 'camp' => '35721748', 'text' => 'Línea segunda'])],
            'campaigns' => [$camp('0ba7ec69'), $camp('35721748')],
        ]);
        Kit::start($this->host, true);
        $html = Kit::admin();
        $this->assertStringContainsString('Línea primera', $html);
        $this->assertStringContainsString('Línea segunda', $html);
        // Cada hueco para añadir lleva su número: si dos lo comparten, uno pisa al otro.
        preg_match_all('/name="tempora_agenda\[(\d+)\]\[id\]"/', $html, $m);
        $this->assertSame(count($m[1]), count(array_unique($m[1])), implode(',', $m[1]));
    }

    public function test_site_gets_the_notice_the_effects_and_the_hours(): void
    {
        $this->host->set('tempora_settings', [
            'agenda' => [self::row(), self::row(['id' => 'abcdef02', 'what' => 'snow', 'mode' => 'micro'])],
            'hours' => ['on' => '1', 'week' => [1 => [['09:00', '14:00']]], 'place' => 'left'],
        ]);
        Kit::start($this->host);
        $page = '<html><head></head><BODY class="a"><main><p>[tempora_hours]</p><input value="[tempora_hours]"><textarea>[tempora_hours]</textarea></main></body></html>';
        $html = Kit::front($page);

        $this->assertMatchesRegularExpression('~<BODY class="a"><style nonce="n0">.*?</style><div class="tempora-slot">~s', $html);
        $this->assertStringContainsString('Rebajas &lt;b&gt;ya&lt;/b&gt;', $html);
        $this->assertStringContainsString('"type":"snow"', $html);
        // Los textos del botón también van en la página, para que los traduzcan los traductores de webs.
        $this->assertStringContainsString('<div id="tempora-text" hidden><span data-k="pause">Parar la animación</span><span data-k="resume">', $html);
        $this->assertStringContainsString('src="/modulo/assets/front.js?v=9.9.9" nonce="n0"', $html);
        $this->assertStringContainsString('src="/modulo/assets/hours.js?v=9.9.9"', $html);
        // El horario entero sustituye al código, menos dentro de etiquetas y campos; y además está el flotante.
        $this->assertStringContainsString('<main><div class="tempora-hours is-inline"', $html);
        $this->assertStringContainsString('<input value="[tempora_hours]"><textarea>[tempora_hours]</textarea>', $html);
        $this->assertStringContainsString('<details class="tempora-hours is-float is-left"', $html);
        $this->assertStringContainsString('lunes', $html);
        $this->assertStringContainsString("9:00\u{A0}–\u{2060}\u{A0}14:00", $html);
        $this->assertStringEndsWith('</script></body></html>', $html);
    }

    public function test_the_site_only_speaks_when_asked_to(): void
    {
        $page = '<html><head></head><body></body></html>';
        $this->host->set('tempora_settings', ['agenda' => []]);
        Kit::start($this->host);
        $this->assertSame($page, Kit::front($page));
        $this->host->set('tempora_settings', ['agenda' => [], 'voice' => true]);
        $html = Kit::front($page);
        $this->assertStringContainsString('aside.js', $html);
        $this->assertStringContainsString('.mood={"night":', $html);
        // Las frases van también en la página, para que las traduzcan los traductores de webs.
        $this->assertMatchesRegularExpression('~<div class="tempora-lines" hidden data-nosnippet><span data-k="mood\.night\.0">[^<]*%s[^<]*</span>~', $html);
        $this->assertStringContainsString('<span data-k="mood.stay.2.0">', $html);
        $this->assertStringContainsString('<span data-k="mood.hush">', $html);
    }

    /** Lo guardado vuelve a la pantalla tal cual: si no, el siguiente «Guardar» lo estropea. */
    public function test_the_settings_come_back_to_the_form_as_they_were_saved(): void
    {
        $events = '{"aniversario": {"type": "fixed", "month": 6, "day": 24}}';
        $this->host->set('tempora_settings', ['agenda' => [], 'wipe' => true, 'egg' => true, 'voice' => true, 'events_json' => $events]);
        Kit::start($this->host, true);
        $page = new \DOMDocument();
        @$page->loadHTML('<?xml encoding="utf-8">' . Kit::admin());
        $path = new \DOMXPath($page);
        $this->assertSame($events, $path->evaluate('string(//textarea[@name="tempora_events"])'));
        foreach (['tempora_wipe', 'tempora_egg', 'tempora_voice'] as $name) {
            $this->assertSame(1, $path->query('//input[@name="' . $name . '"][@value="1"][@checked]')->length, $name);
        }
    }

    #[DataProvider('surprises')]
    public function test_the_hidden_surprise_needs_to_be_on_and_a_countdown(string $what, string $egg, bool $there): void
    {
        $this->host->set('tempora_settings', ['agenda' => [self::row(['what' => $what])], 'egg' => $egg]);
        Kit::start($this->host);
        $this->assertSame($there, str_contains(Kit::front('<html><head></head><body></body></html>'), 'egg.js'));
    }

    public static function surprises(): array
    {
        return ['countdown, on' => ['countdown', '1', true], 'countdown, off' => ['countdown', '', false], 'no countdown' => ['banner', '1', false]];
    }

    public function test_site_is_left_alone_when_there_is_nothing_to_say(): void
    {
        $this->host->set('tempora_settings', ['agenda' => [self::row(['from' => '2020-01-01', 'to' => '2020-01-02'])]]);
        Kit::start($this->host);
        $this->assertSame('<body>a</body>', Kit::front('<body>a</body>'));
        $this->assertSame('{"json":"</body>"}', Kit::front('{"json":"</body>"}'));
    }

    public function test_preview_needs_its_signed_link(): void
    {
        $this->host->set('tempora_settings', [
            'agenda' => [self::row(['camp' => '0000aaaa', 'from' => '2030-01-01', 'to' => '2030-01-02'])],
            'campaigns' => [['id' => '0000aaaa', 'name' => 'C', 'on' => '1', 'from' => '2030-01-01', 'to' => '2030-01-02']],
        ]);
        Kit::start($this->host);
        $_GET = ['tempora_preview' => '0000aaaa', 'tempora_key' => 'x'];
        $this->assertFalse(Kit::isPreview());
        $_GET['tempora_key'] = Kit::previewKey('0000aaaa', intdiv(time(), 86400));
        $this->assertTrue(Kit::isPreview());
        $this->assertStringContainsString('Rebajas', Kit::front('<body>a</body>'));
    }

    public function test_cached_pages_are_renewed_only_when_something_changes(): void
    {
        $this->host->set('tempora_settings', ['agenda' => [self::row()]]);
        Kit::start($this->host);
        Kit::refresh();
        Kit::refresh();
        $this->assertSame(1, $this->host->purged);
        $this->host->set('tempora_settings', ['agenda' => []]);
        Kit::refresh();
        $this->assertSame(2, $this->host->purged);
    }

    public function test_translations_come_from_a_plain_po_file(): void
    {
        file_put_contents(self::$engine . '/languages/tempora-pl_PL.po', "msgid \"\"\nmsgstr \"\"\n\"Plural-Forms: nplurals=3; plural=(n==1 ? 0 : n%10>=2 && n%10<=4 && (n%100<12 || n%100>14) ? 1 : 2);\\n\"\n\nmsgid \"Open the assistant\"\nmsgstr \"\"\n\"Otwórz \"\n\"\\\"asystenta\\\"\"\n\nmsgid \"%d item\"\nmsgid_plural \"%d items\"\nmsgstr[0] \"%d a\"\nmsgstr[1] \"%d b\"\nmsgstr[2] \"%d c\"\n\n#, fuzzy\nmsgid \"Save\"\nmsgstr \"Mal\"\n");
        $this->host->locale = 'pl';
        Kit::start($this->host, true);
        $c = Kit::catalogue();
        $this->assertSame('Otwórz "asystenta"', $c->text('Open the assistant'));
        $this->assertSame('Save', $c->text('Save'));
        $this->assertSame(['%d a', '%d b', '%d c', '%d b', '%d c'], array_map(static fn (int $n): string => $c->number('%d item', '%d items', $n), [1, 3, 5, 22, 12]));

        // Cualquier español usa el de España; un idioma sin traducir, inglés; una ruta rara, nada.
        foreach (['es-MX' => 'Guardar', 'fr_FR' => 'Save', '../es_ES' => 'Save'] as $locale => $text) {
            $this->host->locale = $locale;
            Kit::start($this->host, true);
            $this->assertSame($text, Kit::catalogue()->text('Save'), $locale);
        }
    }

    public function test_plural_rules_do_not_run_code(): void
    {
        $this->assertSame([0, 1, 2], array_map(static fn (int $n): int => Plural::form('n==0 ? 0 : (n==1 ? 1 : 2)', $n), [0, 1, 9]));
        $this->assertSame(1, Plural::form('phpinfo()', 2));
        $this->assertSame(0, Plural::form('n %', 1));
        $this->assertSame(0, Plural::form('0', 4));
    }

    public function test_a_shop_offers_discounts_and_nothing_else_it_cannot_do(): void
    {
        $shop = new MemoryShop();
        $shop->set('tempora_settings', ['agenda' => [self::row(['what' => 'discount', 'amount' => '20', 'products' => [7, 99]])]]);
        Kit::start($shop, true);
        $html = Kit::admin();
        $this->assertStringContainsString('value="discount"', $html);
        foreach (['coupon', 'label', 'presale'] as $what) {
            $this->assertStringNotContainsString('name="tempora_agenda[1][what]" value="' . $what . '"', $html);
        }
        $this->assertStringNotContainsString('[max]', $html, 'sin contar compras no se ofrecen límites');
        $this->assertStringContainsString('<option value="7" selected>Taza roja</option><option value="99" selected>#99</option>', $html);
        $this->assertStringContainsString('<option value="3">Menaje</option>', $html);
        $this->assertStringContainsString('picker.js', $html);
        $this->assertStringNotContainsString('WooCommerce', $html);

        $_GET = [Kit::PAGE => 'tempora-assistant', 'tipo' => 'shop', 'pais' => 'ES', 'hemisferio' => 'north'];
        $html = Kit::admin();
        $this->assertStringContainsString('data-pick="own-discount"', $html);
        foreach (['own-coupon', 'own-new', 'own-launch', 'own-campaign'] as $id) {
            $this->assertStringNotContainsString('data-pick="' . $id . '"', $html);
        }

        $_GET = [Kit::SEARCH => 'taza'];
        $this->assertSame('[{"id":7,"name":"Taza roja"}]', Kit::search());
        $_GET = [Kit::SEARCH => 't'];
        $this->assertSame('[]', Kit::search());
        $_GET = [];
        $this->assertNull(Kit::search());
    }

    public function test_offers_in_force(): void
    {
        $row = static fn (string $id, array $more): array => self::row(['id' => $id, 'what' => 'discount', 'text' => '', 'url' => ''] + $more);
        $shop = new MemoryShop();
        $shop->set('tempora_settings', ['agenda' => [
            $row('aaaaaaaa', ['amount' => '10']),
            $row('bbbbbbbb', ['amount' => '30', 'cats' => [3]]),
            $row('cccccccc', ['amount' => '50', 'products' => [7], 'from' => date('Y-m-d', time() + 3 * 86400)]),
            $row('dddddddd', ['amount' => '60', 'max' => '5']),
            $row('eeeeeeee', ['amount' => '70', 'on' => '']),
            $row('ffffffff', ['amount' => '99']),
        ]]);
        Kit::start($shop);
        $asked = 0;
        $cats = static function (int ...$ids) use (&$asked): callable {
            return static function () use ($ids, &$asked): array {
                $asked++;

                return $ids;
            };
        };
        $this->assertSame([0.1, 0.3], [\Tempora\Web\Offers::share(7, $cats(2)), \Tempora\Web\Offers::share(7, $cats(2, 3))], 'ni la futura, ni la apagada, ni la que tiene un límite que aquí no se cuenta, ni la mal escrita');
        $this->assertSame(2, $asked);
        $this->assertNotSame('', $mark = \Tempora\Web\Offers::mark());

        $shop->set('tempora_settings', ['agenda' => [$row('aaaaaaaa', ['amount' => '12.5', 'products' => [7]])]]);
        \Tempora\Web\Offers::forget();
        $this->assertSame([0.125, 0.0, 2], [\Tempora\Web\Offers::share(7, $cats(1)), \Tempora\Web\Offers::share(8, $cats(1)), $asked], 'sin categorías elegidas no se preguntan');
        $this->assertNotSame($mark, \Tempora\Web\Offers::mark());

        $shop->set('tempora_settings', []);
        \Tempora\Web\Offers::forget();
        $this->assertSame([0.0, ''], [\Tempora\Web\Offers::share(7, $cats(1)), \Tempora\Web\Offers::mark()]);
    }

    /** Una barra de campaña sin nada delante sale ya puesta: si la enseñara front.js, la página daría un salto. */
    public function test_a_campaign_bar_with_nothing_before_it_is_printed_visible(): void
    {
        $camp = ['camp' => 'c0ffee01'];
        $this->host->set('tempora_settings', ['agenda' => [
            self::row($camp + ['id' => 'aaaaaaa1', 'text' => 'Primera']),
            self::row($camp + ['id' => 'aaaaaaa2', 'what' => 'fireworks', 'mode' => 'micro']),
            self::row($camp + ['id' => 'aaaaaaa3', 'text' => 'Despues']),
        ]]);
        Kit::start($this->host);
        $html = Kit::front('<html><head></head><body></body></html>');
        preg_match_all('~<div class="tempora-notice[^>]*>~', $html, $bars);
        $this->assertCount(2, $bars[0]);
        $this->assertStringNotContainsString(' hidden', $bars[0][0]);
        $this->assertStringNotContainsString('data-waits', $bars[0][0]);
        // La segunda espera a los fuegos: el navegador sabe a qué, y la enseña ya puesta si esa visita los vio.
        $this->assertStringContainsString(' hidden', $bars[0][1]);
        $this->assertStringContainsString('m-agenda-aaaaaaa2', $bars[0][1]);
    }
}
