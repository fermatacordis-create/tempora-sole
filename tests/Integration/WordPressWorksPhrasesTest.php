<?php

declare(strict_types=1);

namespace Tempora\Tests\Integration;

use PHPUnit\Framework\TestCase;

/** Las frases de la página «en construcción»: un bloque por tema, con sus frases largas y cortas juntas. */
final class WordPressWorksPhrasesTest extends TestCase
{
    protected function setUp(): void
    {
        require_once __DIR__ . '/../wordpress-stubs.php';
        require_once dirname(__DIR__, 2) . '/adapters/wordpress/includes/works-phrases.php';
    }

    /** La etiqueta del bloque sale en el globo: tras «Arreglemos el SEO» no puede venir «…: frases cortas» (1-ene-2027). */
    public function test_short_ones_and_last_words_live_inside_their_theme(): void
    {
        foreach (tempora_works_phrases() as $group) {
            self::assertDoesNotMatchRegularExpression('/short (ones|labels)|last words|^short /i', $group['key'] . ' ' . $group['label'], $group['key']);
            self::assertDoesNotMatchRegularExpression('/^(quick|short|end|stamp|[a-z]*short|[bdgl]end)$/', $group['key'], 'un bloque aparte de cortas o despedidas');
            self::assertNotSame([], $group['items'], $group['key']);
        }
    }

    public function test_every_phrase_keeps_its_id_so_saved_choices_still_apply(): void
    {
        $ids = [];
        foreach (tempora_works_phrases() as $group) {
            $ids = array_merge($ids, array_column($group['items'], 0));
        }

        self::assertCount(710, $ids);
        self::assertSame($ids, array_values(array_unique($ids)), 'sin repetidas');
        self::assertSame([], array_values(array_diff(TEMPORA_WORKS_QUIET, $ids)), 'las apagadas de serie siguen existiendo');
        foreach (['quick-01', 'short-15', 'end-09', 'stamp-01', 'bshort-15', 'bend-03', 'labshort-10'] as $id) {
            self::assertContains($id, $ids);
        }
    }

    /** «Mis frases»: una por línea, texto llano, sin vacías ni repetidas, dentro de los límites. */
    public function test_own_phrases_are_cleaned_and_limited(): void
    {
        self::assertSame(['Hola', 'Vuelve pronto'], tempora_works_own_clean("  Hola \r\n\n<b>Hola</b>\nVuelve <i>pronto</i>\n   "), 'las etiquetas se quitan y la repetida no entra');
        self::assertSame([], tempora_works_own_clean(''));
        self::assertSame(['Una', 'Dos'], tempora_works_own_clean(['Una', 7, ['x'], 'Dos', 'Una']), 'lo guardado que no es texto se ignora');
        self::assertSame(['Dos palabras juntas'], tempora_works_own_clean("Dos\t  palabras   juntas"), 'los espacios seguidos quedan en uno');

        $many = tempora_works_own_clean(implode("\n", array_map(static fn (int $n): string => "Frase $n", range(1, 50))));
        self::assertCount(TEMPORA_WORKS_OWN_MAX, $many);
        self::assertSame('Frase 1', $many[0]);

        $long = tempora_works_own_clean(str_repeat('ñ', 400));
        self::assertSame(TEMPORA_WORKS_OWN_LENGTH, mb_strlen($long[0]), 'se corta por letras, no por bytes');
    }

    /** Las propias salen delante, con un id que no cambia mientras no cambie el texto, y no chocan con las de Tempora. */
    public function test_own_phrases_come_first_with_stable_ids(): void
    {
        self::assertSame(tempora_works_phrases(), tempora_works_groups(), 'sin frases propias, lo de siempre');

        $groups = tempora_works_groups(['Abrimos el lunes', 'Traed paraguas']);
        self::assertSame('own', $groups[0]['key']);
        self::assertSame('Con nuestras palabras', $groups[0]['label']);
        self::assertSame(['Abrimos el lunes', 'Traed paraguas'], array_column($groups[0]['items'], 1));
        self::assertSame(tempora_works_own_id('Abrimos el lunes'), $groups[0]['items'][0][0]);
        self::assertSame(tempora_works_own_id('Abrimos el lunes'), tempora_works_groups(['Otra', 'Abrimos el lunes'])[0]['items'][1][0], 'el id va con el texto, no con el orden');
        self::assertNotSame(tempora_works_own_id('Abrimos el lunes'), tempora_works_own_id('Abrimos el martes'));
        self::assertMatchesRegularExpression('/^own-[0-9a-f]{12}$/', tempora_works_own_id('x'), 'sobrevive a sanitize_key al guardar');
        self::assertSame([], $groups[0]['items'][0][2], 'valen para todas las escenas');
        self::assertSame('', $groups[0]['items'][0][3], 'y salen en cualquier momento');
        self::assertCount(count(tempora_works_phrases()) + 1, $groups);
    }

    /** Otro plugin puede añadir bloques con el filtro; lo que devuelva mal formado no llega a la página. */
    public function test_filter_adds_blocks_and_malformed_ones_are_dropped(): void
    {
        if (!function_exists('apply_filters')) {
            // El filtro de WordPress, reducido a uno: lo que haya en la prueba.
            eval('function apply_filters(string $hook, mixed $value): mixed { $f = $GLOBALS["tempora_test_filters"][$hook] ?? null; return $f === null ? $value : $f($value); }');
        }
        $GLOBALS['tempora_test_filters']['tempora_works_phrases'] = static fn (array $groups): array => [...$groups,
            ['key' => 'shop', 'label' => 'La tienda', 'items' => [['shop-01', 'Rebajas pronto', ['works'], ''], ['human-01', 'Repetida', [], ''], ['shop-02', '   '], 'nada']],
            ['key' => 'broken', 'items' => [['b-01', 'Sin etiqueta']]],
            ['key' => 'empty', 'label' => 'Vacío', 'items' => []],
            'no es un bloque',
        ];
        try {
            $groups = tempora_works_groups(['Mía']);
        } finally {
            unset($GLOBALS['tempora_test_filters']['tempora_works_phrases']);
        }

        self::assertSame('own', $groups[0]['key']);
        $last = $groups[count($groups) - 1];
        self::assertSame('shop', $last['key']);
        self::assertSame([['shop-01', 'Rebajas pronto', ['works'], '']], $last['items'], 'sin la repetida, la vacía ni lo que no es frase');
        self::assertNotContains('broken', array_column($groups, 'key'));
        self::assertNotContains('empty', array_column($groups, 'key'));
    }
}
