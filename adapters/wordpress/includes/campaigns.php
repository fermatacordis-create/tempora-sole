<?php

declare(strict_types=1);

use Tempora\Site\Agenda;
use Tempora\Site\Templates;

if (!defined('ABSPATH')) {
    exit;
}

/* Campañas: varias líneas con las mismas fechas que salen en orden. Los textos pueden citar la oferta de su campaña. */

/**
 * Lo que va entre llaves en los textos de una línea. Solo lo que existe: lo demás se queda como está escrito.
 *
 * @param list<array<string, mixed>> $rows toda la agenda
 * @return array<string, string>
 */
function tempora_tokens(array $row, array $rows, ?\DateTimeImmutable $end): array
{
    $tokens = $end === null ? [] : [Templates::BACK => tempora_day($end->modify('+1 day'))];
    if ($row['camp'] === '') {
        return $tokens;
    }
    foreach ($rows as $other) {
        if ($other['camp'] !== $row['camp'] || !in_array($other['what'], ['discount', 'coupon'], true)) {
            continue;
        }
        $money = $other['unit'] === 'fixed' && tempora_has_shop() ? ' ' . html_entity_decode(get_woocommerce_currency_symbol()) : '';
        $tokens += [Templates::AMOUNT => tempora_amount_text($other) . $money];
        if ($other['what'] === 'coupon') {
            $tokens += [Templates::CODE => $other['code']];
        }
        if ($other['max'] !== '') {
            $tokens += [Templates::FIRST => $other['max'], Templates::LEFT => $other['max'], 'left_id' => $other['id']];
        }
    }

    return $tokens;
}

/** «10 %» o «5», sin moneda, como se escribe en cada idioma. */
function tempora_amount_text(array $row): string
{
    $amount = str_replace('.', _x('.', 'decimal separator', 'tempora'), $row['amount']);

    return $row['unit'] === 'percent' ? tempora_percent($amount) : $amount;
}

function tempora_day(\DateTimeImmutable $day): string
{
    return (string) wp_date(tempora_format('day'), $day->getTimestamp(), $day->getTimezone());
}

/** @param array<string, string> $tokens */
function tempora_fill(string $text, array $tokens): string
{
    return strtr(Templates::canon($text), array_diff_key($tokens, ['left_id' => '']));
}

/** Igual, para la web: «{quedan}» lo rellena el navegador con el número de ese momento. */
function tempora_fill_html(string $text, array $tokens, bool $preview): string
{
    if (!$preview && isset($tokens['left_id'])) {
        $tokens[Templates::LEFT] = '[[tempora-left]]';
    }

    return str_replace('[[tempora-left]]', '<span data-tempora-n="' . esc_attr($tokens['left_id'] ?? '') . '"></span>', esc_html(tempora_fill($text, $tokens)));
}

/**
 * Campañas cuya oferta ya se ha agotado: sus carteles dirían algo que no es verdad.
 *
 * @param list<array<string, mixed>> $rows
 * @return list<string>
 */
function tempora_soldout_campaigns(array $rows): array
{
    $limited = array_filter($rows, static fn (array $row): bool => $row['camp'] !== '' && $row['on'] && $row['max'] !== '' && in_array($row['what'], ['discount', 'coupon'], true));
    if ($limited === [] || !tempora_has_shop()) {
        return [];
    }
    $left = tempora_offers_left();

    return array_values(array_unique(array_column(array_filter($limited, static fn (array $row): bool => ($left[$row['id']] ?? 1) === 0), 'camp')));
}

/**
 * Líneas de una campaña que citan algo que la campaña no tiene.
 *
 * @param list<array<string, mixed>> $rows
 * @return list<int>
 */
function tempora_token_errors(array $rows): array
{
    $wrong = [];
    foreach ($rows as $i => $row) {
        $text = in_array($row['what'], \Tempora\Site\ActionConsumer::CONTENT, true) && $row['camp'] !== '' ? Templates::canon($row['text'] . $row['detail']) : '';
        $has = tempora_tokens($row, $rows, null);
        foreach ([Templates::AMOUNT, Templates::CODE, Templates::FIRST, Templates::LEFT] as $token) {
            if (str_contains($text, $token) && !isset($has[$token])) {
                $wrong[$i] = $i;
            }
        }
    }

    return array_values($wrong);
}

/** Campaña que el administrador quiere ver antes de su fecha (?tempora_preview=…). */
function tempora_preview(): string
{
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- A link to look at a campaign; it changes nothing and needs permission.
    $id = is_string($_GET['tempora_preview'] ?? null) ? sanitize_key(wp_unslash($_GET['tempora_preview'])) : '';

    return $id !== '' && current_user_can('manage_options') ? $id : '';
}
