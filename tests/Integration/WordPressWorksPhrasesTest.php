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
}
