<?php

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

use Tempora\Site\Agenda;
use Tempora\Site\Templates;

/*
 * «Lo que viene»: para que el administrador se prepare con tiempo. Sale en el Escritorio y arriba de la agenda.
 * Solo lee: no cambia nada de la web.
 */

/** Días que se mira por delante: lo que empieza pronto, lo que falta por escribir y las fechas sin preparar. */
const TEMPORA_COMING_DAYS = 14;
const TEMPORA_COMING_BLANK_DAYS = 30;
const TEMPORA_COMING_IDEAS_DAYS = 21;

/**
 * @return list<array{text:string,url:string,kind:string,at:int}> lo más cercano primero
 */
function tempora_coming(array $settings, \DateTimeImmutable $now): array
{
    $runtime = tempora_runtime();
    $registry = $runtime->registry($settings);
    $timezone = $now->getTimezone()->getName();
    $campaigns = Agenda::campaigns($settings);
    $days = static fn (\DateTimeImmutable $at): int => (int) max(0, ceil(($at->getTimestamp() - $now->getTimestamp()) / 86400));
    $agenda = admin_url('admin.php?page=tempora');

    $shop = tempora_has_shop();
    $templates = tempora_templates((string) ($settings['country'] ?? ''), (string) ($settings['hemisphere'] ?? '') === 'south' ? 'south' : 'north', $now, $shop, (string) ($settings['faith'] ?? ''), (string) ($settings['liturgy'] ?? 'general'));

    // Lo que empieza pronto y lo que falta por escribir: una línea por campaña o por plantilla, no por cada aviso.
    $starts = [];
    $blanks = [];
    $running = [];
    foreach (Agenda::rows($settings) as $row) {
        if (!$row['on']) {
            continue;
        }
        $rule = Agenda::rule($row, $registry);
        $next = $rule === null ? null : $runtime->next($rule, $timezone, $now);
        if ($next === null) {
            continue;
        }
        $tpl = strstr($row['tpl'], ':', true) ?: '';
        [$key, $title] = match (true) {
            $row['camp'] !== '' && isset($campaigns[$row['camp']]) => ['c' . $row['camp'], $campaigns[$row['camp']]['name']],
            isset($templates[$tpl]) => ['t' . $tpl, $templates[$tpl]['name']],
            default => ['r' . $row['id'], trim((string) preg_replace(Agenda::BLANK, '…', $row['text'] !== '' ? $row['text'] : tempora_row_title($row)))],
        };
        $start = $next->start->getTimestamp();
        // Lo que ya está en marcha no «empieza»: se ve en la agenda.
        $running[$key] = ($running[$key] ?? false) || $next->contains($now);
        if ($start > $now->getTimestamp() && $start <= $now->getTimestamp() + TEMPORA_COMING_DAYS * 86400
            && (!isset($starts[$key]) || $start < $starts[$key]['at'])) {
            $starts[$key] = ['title' => $title, 'at' => $start, 'date' => $next->start];
        }
        if (Agenda::unfinished($row) && $start <= $now->getTimestamp() + TEMPORA_COMING_BLANK_DAYS * 86400) {
            $blanks[$key] ??= ['title' => $title, 'at' => $start, 'count' => 0];
            $blanks[$key]['count']++;
            $blanks[$key]['at'] = min($blanks[$key]['at'], $start);
        }
    }
    $starts = array_diff_key($starts, array_filter($running));

    $list = [];
    foreach ($starts as $item) {
        $left = $days($item['date']);
        $list[] = [
            'text' => $left <= 1
                /* translators: 1: name of what starts, 2: date */
                ? sprintf(__('“%1$s” starts tomorrow, %2$s.', 'tempora-sole'), $item['title'], tempora_date($item['date']))
                /* translators: 1: name of what starts, 2: number of days, 3: date */
                : sprintf(__('“%1$s” starts in %2$d days, on %3$s.', 'tempora-sole'), $item['title'], $left, tempora_date($item['date'])),
            'url' => $agenda, 'kind' => 'next', 'at' => $item['at'],
        ];
    }
    foreach ($blanks as $item) {
        $list[] = [
            'text' => sprintf(
                /* translators: 1: campaign or notice name, 2: how many texts */
                _n('“%1$s”: %2$d text is still for you to write. Until you do, it does not appear on the site.', '“%1$s”: %2$d texts are still for you to write. Until you do, they do not appear on the site.', $item['count'], 'tempora-sole'),
                $item['title'],
                $item['count']
            ),
            'url' => $agenda, 'kind' => 'blank', 'at' => $item['at'] - 1,
        ];
    }

    // Fechas señaladas que llegan sin nada preparado, de los calendarios marcados.
    $enabled = is_array($settings['packs'] ?? null) ? array_map('strval', $settings['packs']) : [];
    $used = Templates::used(Agenda::plain($settings));
    $ideas = [];
    foreach ($templates as $id => $template) {
        if (isset($template['dates']) || in_array($id, $used, true) || $template['packs'] === [] || array_diff($template['packs'], $enabled) !== []
            || ($shop ? !in_array('shop', $template['for'], true) : array_diff($template['for'], ['shop']) === [])) {
            continue;
        }
        $first = min(array_map(static fn (array $piece): array => tempora_piece_dates($piece, $registry, $now), $template['pieces']))[0];
        if ($first > $now->getTimestamp() && $first <= $now->getTimestamp() + TEMPORA_COMING_IDEAS_DAYS * 86400) {
            $ideas[] = [
                'text' => sprintf(
                    /* translators: 1: template name, such as “Halloween”, 2: number of days */
                    __('“%1$s” starts in %2$d days and you have nothing ready. There is a template for it.', 'tempora-sole'),
                    $template['name'],
                    $days($now->setTimestamp($first))
                ),
                'url' => tempora_wizard_url(), 'kind' => 'idea', 'at' => $first,
            ];
        }
    }
    usort($ideas, static fn (array $a, array $b): int => $a['at'] <=> $b['at']);

    usort($list, static fn (array $a, array $b): int => $a['at'] <=> $b['at']);

    return [...$list, ...array_slice($ideas, 0, 3)];
}

/** La lista, con sus enlaces. */
function tempora_render_coming(array $items, bool $hideEmpty): void
{
    if ($items === []) {
        if (!$hideEmpty) {
            echo '<p class="tp-coming-none">' . esc_html__('Nothing coming in the next two weeks.', 'tempora-sole') . ' <a href="' . esc_url(tempora_wizard_url()) . '">' . esc_html__('Open the assistant', 'tempora-sole') . '</a></p>';
        }

        return;
    }
    $links = [
        'next' => __('See it in the schedule', 'tempora-sole'),
        'blank' => __('Write it', 'tempora-sole'),
        'idea' => __('Prepare it', 'tempora-sole'),
    ];
    echo '<ul class="tp-coming-list">';
    foreach ($items as $item) {
        echo '<li class="is-' . esc_attr($item['kind']) . '"><span>' . esc_html($item['text']) . '</span> <a href="' . esc_url($item['url']) . '">' . esc_html($links[$item['kind']]) . '</a></li>';
    }
    echo '</ul>';
}

add_action('wp_dashboard_setup', static function (): void {
    if (!current_user_can('manage_options')) {
        return;
    }
    wp_add_dashboard_widget('tempora_coming', __('Tempora: what is coming', 'tempora-sole'), static function (): void {
        $settings = tempora_get_settings();
        $now = new \DateTimeImmutable('now', new \DateTimeZone(tempora_resolve_timezone($settings)));
        $items = tempora_coming($settings, $now);
        echo '<p>' . esc_html__('So you have time to get ready. Only you see this.', 'tempora-sole') . '</p>';
        tempora_render_coming($items, false);
    });
});
