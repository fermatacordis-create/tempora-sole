<?php

declare(strict_types=1);

use Tempora\Site\Agenda;
use Tempora\Site\Templates;

if (!defined('ABSPATH')) {
    exit;
}

require_once __DIR__ . '/templates.php';

/** @return array<string, string> */
function tempora_countries(): array
{
    return [
        'ES' => __('Spain', 'tempora-sole'), 'MX' => __('Mexico', 'tempora-sole'), 'FR' => __('France', 'tempora-sole'), 'DE' => __('Germany', 'tempora-sole'),
        'US' => __('United States', 'tempora-sole'), 'CN' => __('China', 'tempora-sole'), 'JP' => __('Japan', 'tempora-sole'),
    ];
}

function tempora_wizard_url(array $args = []): string
{
    return add_query_arg($args, admin_url('admin.php?page=tempora-assistant'));
}

/** @return array<string, array{0:string,1:string}> */
function tempora_site_kinds(): array
{
    return [
        'shop' => [__('Shop', 'tempora-sole'), __('I sell products', 'tempora-sole')],
        'food' => [__('Restaurant or accommodation', 'tempora-sole'), __('I receive customers at my premises', 'tempora-sole')],
        'services' => [__('Services', 'tempora-sole'), __('Practice, workshop, office, academy…', 'tempora-sole')],
        'community' => [__('Blog or association', 'tempora-sole'), __('I inform people or bring them together', 'tempora-sole')],
        'faith' => [__('Parish or religious community', 'tempora-sole'), __('Church, temple, brotherhood, school of faith…', 'tempora-sole')],
    ];
}

/**
 * La religión y su calendario, como se eligen en el paso 1: la región católica o uno bizantino.
 *
 * @return array{0: string, 1: string}
 */
function tempora_wizard_faith(string $faith, string $calendar): array
{
    $faith = isset(tempora_faiths()[$faith]) ? $faith : '';

    return [$faith, tempora_faith_calendar($faith, $calendar)];
}

function tempora_render_wizard(): void
{
    if (!current_user_can('manage_options')) {
        return;
    }

    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- It only chooses which step is shown.
    $query = static fn (string $key): string => is_string($_GET[$key] ?? null) ? sanitize_key(wp_unslash($_GET[$key])) : '';
    $kind = isset(tempora_site_kinds()[$query('tipo')]) ? $query('tipo') : '';
    $settings = tempora_get_settings();

    echo '<div class="wrap tp tw"><h1 class="screen-reader-text">' . esc_html__('Tempora assistant', 'tempora-sole') . '</h1><hr class="wp-header-end" />';
    echo '<header class="tp-year tw-head"><div><p class="tp-brand"><img class="tp-logo" src="' . esc_url(tempora_asset('logo.png')) . '" alt="" width="56" height="56" />' . esc_html__('Assistant', 'tempora-sole') . '</p><p class="tw-lead">' . esc_html__('Four steps. Nothing changes on your site until the last one.', 'tempora-sole') . '</p></div><ol class="tw-steps">';
    foreach ([__('Your site', 'tempora-sole'), __('Choose', 'tempora-sole'), __('Adjust', 'tempora-sole'), __('Confirm', 'tempora-sole')] as $i => $step) {
        echo '<li' . ($i === ($kind === '' ? 0 : 1) ? ' aria-current="step"' : '') . ($kind !== '' && $i === 0 ? ' class="is-done"' : '') . '><b>' . (int) ($i + 1) . '</b> ' . esc_html($step) . '</li>';
    }
    echo '</ol></header>';

    if ($kind === '') {
        tempora_render_wizard_start($settings);
    } else {
        $country = strtoupper($query('pais'));
        [$faith, $region] = tempora_wizard_faith($query('fe'), $query('rito'));
        tempora_render_wizard_choose($settings, $kind, isset(tempora_countries()[$country]) ? $country : '', $query('hemisferio') === 'south' ? 'south' : 'north', $faith, $region);
    }
    tempora_render_foot();
    echo '</div>';
}

/** Paso 1: tres preguntas. No guarda nada. */
function tempora_render_wizard_start(array $settings): void
{
    $country = (string) ($settings['country'] ?? '') ?: substr(get_locale(), 3, 2);
    echo '<form method="get" action="' . esc_url(admin_url('admin.php')) . '" class="tp-box tw-start"><input type="hidden" name="page" value="tempora-assistant" />';
    echo '<fieldset><legend>' . esc_html__('What is your site?', 'tempora-sole') . '</legend><div class="tw-kinds">';
    foreach (tempora_site_kinds() as $value => [$name, $help]) {
        echo '<label class="tp-tile tw-kind"><input type="radio" name="tipo" value="' . esc_attr($value) . '"' . checked($value, tempora_has_shop() ? 'shop' : 'services', false) . ' /><strong>' . esc_html($name) . '</strong><small>' . esc_html($help) . '</small></label>';
    }
    echo '</div></fieldset><fieldset><legend>' . esc_html__('Where is your audience?', 'tempora-sole') . '</legend><div class="tp-grid">';
    echo '<div class="tp-field"><label for="tw-country">' . esc_html__('Country', 'tempora-sole') . '</label><select id="tw-country" name="pais">';
    foreach (tempora_countries() + ['' => __('Other', 'tempora-sole')] as $value => $name) {
        echo '<option value="' . esc_attr($value) . '"' . selected(isset(tempora_countries()[$country]) ? $country : '', $value, false) . '>' . esc_html($name) . '</option>';
    }
    echo '</select><p class="tp-help">' . esc_html__('For public holidays and Mother\'s or Father\'s Day.', 'tempora-sole') . '</p></div>';
    echo '<div class="tp-field"><label for="tw-hemisphere">' . esc_html__('Hemisphere', 'tempora-sole') . '</label><select id="tw-hemisphere" name="hemisferio">';
    foreach (['north' => __('Northern: summer in July', 'tempora-sole'), 'south' => __('Southern: summer in January', 'tempora-sole')] as $value => $name) {
        echo '<option value="' . esc_attr($value) . '"' . selected((string) ($settings['hemisphere'] ?? ''), $value, false) . '>' . esc_html($name) . '</option>';
    }
    echo '</select><p class="tp-help">' . esc_html__('So that each season starts when it should.', 'tempora-sole') . '</p></div></div></fieldset>';

    // La religión es opcional: sin ella, el asistente no enseña ningún calendario religioso propio.
    echo '<fieldset><legend>' . esc_html__('Does your community follow a religious calendar?', 'tempora-sole') . '</legend><div class="tp-grid">';
    echo '<div class="tp-field"><label for="tw-faith">' . esc_html__('Religion', 'tempora-sole') . '</label><select id="tw-faith" name="fe"><option value="">' . esc_html__('None', 'tempora-sole') . '</option>';
    foreach (tempora_faiths() as $value => [$name]) {
        echo '<option value="' . esc_attr($value) . '"' . selected((string) ($settings['faith'] ?? ''), $value, false) . '>' . esc_html($name) . '</option>';
    }
    echo '</select><p class="tp-help">' . esc_html__('Its whole year is set up for you, its new year included.', 'tempora-sole') . '</p></div>';
    // Un solo desplegable: las regiones católicas y los tres calendarios bizantinos. Cada religión usa los suyos.
    $current = tempora_settings_calendar($settings);
    $groups = [
        'catholic' => [tempora_faiths()['catholic'][0], tempora_liturgy_regions()],
        'orthodox eastern-catholic' => [__('Byzantine rite', 'tempora-sole'), tempora_byzantine_calendars()],
    ];
    echo '<div class="tp-field"><label for="tw-region">' . esc_html__('Calendar', 'tempora-sole') . '</label><select id="tw-region" name="rito">';
    foreach ($groups as $faiths => [$label, $options]) {
        echo '<optgroup label="' . esc_attr($label) . '" data-faith="' . esc_attr($faiths) . '">';
        foreach ($options as $value => $name) {
            echo '<option value="' . esc_attr($value) . '"' . selected($current, $value, false) . '>' . esc_html($name) . '</option>';
        }
        echo '</optgroup>';
    }
    echo '</select><p class="tp-help">' . esc_html__('Catholic: the saints and feasts of your country and diocese. Byzantine rite: with the new calendar Christmas is on December 25; with the old one, on January 7; with the Gregorian one, Easter is on the same day as in the Latin Church.', 'tempora-sole') . '</p></div></div></fieldset>';
    echo '<div class="tw-nav"><a class="tw-back" href="' . esc_url(admin_url('admin.php?page=tempora')) . '">' . esc_html__('Exit', 'tempora-sole') . '</a><button class="button button-primary button-hero">' . esc_html__('See templates', 'tempora-sole') . '</button></div></form>';
}

/**
 * Próxima vez de una pieza: [segundo en que empieza, texto].
 *
 * @param array<string, \Tempora\Rules\Rule> $registry
 * @return array{0:int,1:string}
 */
function tempora_piece_dates(array $piece, array $registry, \DateTimeImmutable $now, ?\Tempora\Site\SiteRuntime $runtime = null): array
{
    $rule = Agenda::rule(Agenda::normalize($piece), $registry);
    $next = $rule === null ? null : ($runtime ?? tempora_runtime())->next($rule, $now->getTimezone()->getName(), $now);
    if ($next === null) {
        return [PHP_INT_MAX, ''];
    }
    if ($next->start->format('Y-m-d') === $next->end->format('Y-m-d')) {
        return [$next->start->getTimestamp(), tempora_date($next->start)];
    }

    return [
        $next->start->getTimestamp(),
        tempora_date($next->start, $next->start->format('Y') === $next->end->format('Y') ? 'short' : 'full') . ' – ' . tempora_date($next->end),
    ];
}

/** Pasos 2 a 4: un solo formulario. Sin JavaScript se ve entero y funciona igual. */
function tempora_render_wizard_choose(array $settings, string $kind, string $country, string $hemisphere, string $faith = '', string $region = 'general'): void
{
    $now = new \DateTimeImmutable('now', new \DateTimeZone(tempora_resolve_timezone($settings)));
    $packs = tempora_packs();
    $used = Templates::used(Agenda::rows($settings));
    $effects = tempora_effect_names();

    // Lo rechazado vuelve tal como se escribió.
    $draftKey = 'tempora_wizard_' . get_current_user_id();
    $draft = get_transient($draftKey);
    $draft = is_array($draft) ? $draft : ['input' => [], 'errors' => []];
    delete_transient($draftKey);

    $cards = [];
    $runtime = tempora_runtime($faith === 'catholic' ? $region : null);
    foreach (tempora_templates($country, $hemisphere, $now, tempora_has_shop(), $faith, $region) as $id => $template) {
        $registry = [];
        foreach ($template['packs'] as $pack) {
            $registry += $packs->load($pack);
        }
        $when = array_map(
            static fn (array $piece): array => isset($template['dates']) ? [0, ''] : tempora_piece_dates($piece, $registry, $now, $runtime),
            $template['pieces']
        );
        // Los festivos y el año de cada religión, por orden de fecha.
        if (str_starts_with($id, 'public-holidays-') || $template['group'] === 'faith') {
            asort($when);
            $template['pieces'] = array_replace($when, $template['pieces']);
        }
        $cards[$template['group']][] = [
            'id' => $id, 'when' => $when, 'first' => min($when)[0],
            'good' => in_array($kind, $template['for'], true),
            'used' => empty($template['repeat']) && in_array($id, $used, true),
        ] + $template;
    }

    if ($draft['errors'] !== []) {
        echo '<div class="notice notice-error"><p>' . esc_html__('Nothing has been added yet: fix what is marked in red.', 'tempora-sole') . '</p></div>';
    }
    echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" class="tw-form" data-step="' . ($draft['errors'] !== [] ? 3 : 2) . '">';
    wp_nonce_field('tempora_wizard', 'tempora_nonce');
    foreach (['action' => 'tempora_wizard', 'tipo' => $kind, 'pais' => $country, 'hemisferio' => $hemisphere, 'fe' => $faith, 'rito' => $region] as $key => $value) {
        echo '<input type="hidden" name="' . esc_attr($key) . '" value="' . esc_attr($value) . '" />';
    }

    // Paso 2.
    echo '<section data-panel="2"><h2 tabindex="-1">' . esc_html__('Which dates do you want to prepare?', 'tempora-sole') . '</h2><p class="tp-lead">' . esc_html__('Choose as many as you like. In the next step you can change the texts, colors and dates.', 'tempora-sole') . '</p>';
    foreach (tempora_template_groups() as $group => $groupName) {
        if (!isset($cards[$group])) {
            continue;
        }
        // Primero lo recomendado; después, por cercanía.
        usort($cards[$group], static fn (array $a, array $b): int => [!$a['good'], $a['first']] <=> [!$b['good'], $b['first']]);
        echo '<h3>' . esc_html($groupName) . '</h3><div class="tw-cards">';
        foreach ($cards[$group] as $card) {
            tempora_render_wizard_card($card, isset($draft['input'][$card['id']]), $now);
        }
        echo '</div>';
    }
    echo '</section>';

    // Paso 3.
    echo '<section data-panel="3"><h2 tabindex="-1">' . esc_html__('Make it yours', 'tempora-sole') . '</h2><p class="tp-lead">' . esc_html__('You can leave it as it is. Untick what you do not want.', 'tempora-sole') . '</p>';
    foreach (array_merge(...array_values($cards)) as $card) {
        if (!$card['used']) {
            $in = $draft['input'][$card['id']] ?? null;
            tempora_render_wizard_edit($card, is_array($in) ? $in : [], $draft['errors'][$card['id']] ?? [], $effects);
        }
    }
    echo '</section>';

    // Paso 4.
    echo '<section data-panel="4"><h2 tabindex="-1">' . esc_html__('All good?', 'tempora-sole') . '</h2><div class="tp-box tw-summary" hidden></div>';
    echo '<fieldset class="tp-box"><legend>' . esc_html__('When it is added to the schedule', 'tempora-sole') . '</legend><div class="tp-choice">';
    echo '<label class="tp-pill"><input type="radio" name="encender" value="1" checked /><span>' . esc_html__('On: each thing will appear by itself on its date', 'tempora-sole') . '</span></label>';
    echo '<label class="tp-pill"><input type="radio" name="encender" value="0" /><span>' . esc_html__('Off: I will switch it on when I want', 'tempora-sole') . '</span></label></div></fieldset></section>';

    echo '<div class="tw-nav tp-save"><a class="tw-back" href="' . esc_url(tempora_wizard_url()) . '">' . esc_html__('Back', 'tempora-sole') . '</a><span class="tw-count" role="status"></span><button type="button" class="button button-primary button-hero tw-next" hidden>' . esc_html__('Continue', 'tempora-sole') . '</button><button class="button button-primary button-hero tw-send">' . esc_html__('Add to my schedule', 'tempora-sole') . '</button></div>';
    echo '<input type="hidden" name="tempora_end" value="1" /></form>';
}

function tempora_render_wizard_card(array $card, bool $picked, \DateTimeImmutable $now): void
{
    $shapes = [];
    $effect = '';
    foreach ($card['pieces'] as $piece) {
        if (!empty($piece['off'])) {
            continue;
        }
        if (isset(tempora_effect_names()[$piece['what']])) {
            $effect = '<canvas data-effect="' . esc_attr($piece['what']) . '"></canvas>';
        } else {
            $shapes[$piece['what']] = '<i class="is-' . esc_attr($piece['what']) . '"></i>';
        }
    }

    echo '<label class="tw-card' . ($card['used'] ? ' is-used' : '') . '"><input type="checkbox" data-pick="' . esc_attr($card['id']) . '" name="tw[' . esc_attr($card['id']) . '][pick]" value="1"' . disabled($card['used'], true, false) . checked($picked, true, false) . ' />';
    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $shapes and $effect are built and escaped just above.
    echo '<span class="tw-scene" style="--c:' . esc_attr($card['color']) . '" aria-hidden="true">' . implode('', $shapes) . $effect . '</span><span class="tw-text"><strong>' . esc_html($card['name']) . '</strong>';
    if ($card['used']) {
        echo '<em class="is-used">' . esc_html__('Already in your schedule', 'tempora-sole') . '</em>';
    } elseif ($card['good']) {
        echo '<em>' . esc_html__('Recommended', 'tempora-sole') . '</em>';
    }
    $start = $now->setTimestamp($card['first']);
    $when = match (true) {
        isset($card['dates']) => __('You set the dates', 'tempora-sole'),
        $card['first'] <= $now->getTimestamp() => __('It would start today', 'tempora-sole'),
        /* translators: %s: date */
        default => sprintf(__('Starts on %s', 'tempora-sole'), tempora_date($start)),
    };
    echo '<small>' . esc_html($card['help']) . '</small><small class="tw-when">' . esc_html($when) . '</small></span></label>';
}

/**
 * @param array<string, mixed> $in lo que se escribió y se rechazó
 * @param list<string> $errors
 * @param array<string, string> $effects
 */
function tempora_render_wizard_edit(array $card, array $in, array $errors, array $effects): void
{
    $name = static fn (string $key): string => esc_attr('tw[' . $card['id'] . ']' . $key);
    $id = static fn (string $key): string => esc_attr('tw-' . $card['id'] . '-' . $key);
    $packs = array_map(static fn (string $pack): string => tempora_packs()->describe($pack, get_locale())['title'], $card['packs']);

    echo '<fieldset class="tp-box tw-edit" data-edit="' . esc_attr($card['id']) . '" data-packs="' . esc_attr(implode('|', $packs)) . '"><legend>' . esc_html($card['name']) . '</legend>';
    foreach ($errors as $code) {
        echo '<p class="tp-error">' . esc_html(tempora_error_text(['code' => $code, 'item' => ''])) . '</p>';
    }
    echo '<div class="tw-cols"><div>';
    if (isset($card['dates'])) {
        echo '<div class="tw-dates">';
        foreach (['from' => __('From', 'tempora-sole'), 'to' => __('To, inclusive', 'tempora-sole')] as $key => $label) {
            echo '<div class="tp-field"><label for="' . esc_attr($id($key)) . '">' . esc_html($label) . '</label><input type="date" id="' . esc_attr($id($key)) . '" name="' . esc_attr($name('[' . $key . ']')) . '" value="' . esc_attr((string) ($in[$key] ?? $card['dates'][$key === 'from' ? 0 : 1])) . '" /></div>';
        }
        echo '<label class="tp-check"><input type="checkbox" name="' . esc_attr($name('[yearly]')) . '" value="1"' . checked($in === [] ? !empty($card['yearly']) : !empty($in['yearly']), true, false) . ' /> ' . esc_html__('Repeat every year', 'tempora-sole') . '</label></div>';
    }

    if (isset($card['products'])) {
        echo '<div class="tp-field tw-products"><label for="' . esc_attr($id('products')) . '">' . esc_html($card['products'] ? __('On which products', 'tempora-sole') : __('On which products (empty: the whole shop)', 'tempora-sole')) . '</label>';
        tempora_product_picker('tw[' . $card['id'] . '][products]', 'tw-' . $card['id'] . '-products', array_map(absint(...), (array) ($in['products'] ?? [])));
        echo '</div>';
    }

    $hasText = false;
    $hasBack = false;
    $hasBlank = false;
    echo '<ul class="tw-pieces">';
    foreach ($card['pieces'] as $key => $piece) {
        $edited = is_array($in['p'][$key] ?? null) ? $in['p'][$key] : [];
        $field = static fn (string $k): string => $name('[p][' . $key . '][' . $k . ']');
        echo '<li data-what="' . esc_attr($piece['what']) . '" data-look="' . esc_attr($piece['look'] ?? 'bar') . '"><label class="tp-check"><input type="checkbox" name="' . esc_attr($field('on')) . '" value="1"' . checked($in === [] ? empty($piece['off']) : !empty($edited['on']), true, false) . ' /> <strong>' . esc_html($piece['name'] ?? (tempora_content_names() + $effects + tempora_commerce_names() + tempora_page_names())[$piece['what']]) . '</strong></label><span class="tw-when">' . esc_html($card['when'][$key][1]) . '</span>';
        if (isset($piece['amount'])) {
            echo '<span class="tw-money">';
            if ($piece['what'] === 'coupon') {
                echo '<label>' . esc_html__('Code', 'tempora-sole') . ' <input type="text" maxlength="30" autocomplete="off" data-k="code" name="' . esc_attr($field('code')) . '" value="' . esc_attr((string) ($edited['code'] ?? $piece['code'])) . '" /></label>';
            }
            echo '<label>' . esc_html__('Discount', 'tempora-sole') . ' <input type="text" inputmode="decimal" maxlength="5" data-k="amount" name="' . esc_attr($field('amount')) . '" value="' . esc_attr((string) ($edited['amount'] ?? $piece['amount'])) . '" /> %</label>';
            foreach (isset($card['products']) && tempora_counts_purchases() ? tempora_limit_names() : [] as $limit => $label) {
                echo '<label>' . esc_html($label) . ' <input type="number" min="1" max="9999999" placeholder="' . esc_attr__('No limit', 'tempora-sole') . '" data-k="' . esc_attr($limit) . '" name="' . esc_attr($field($limit)) . '" value="' . esc_attr((string) ($edited[$limit] ?? $piece[$limit] ?? '')) . '" /></label>';
            }
            echo '</span>';
            if (!empty($piece['launch'])) {
                echo '<p class="tp-help">' . esc_html__('The shop says the launch price and what it will cost later, with nothing crossed out.', 'tempora-sole') . '</p>';
            }
        } elseif ($piece['what'] === 'label') {
            echo '<input type="text" maxlength="20" data-k="tag" name="' . esc_attr($field('tag')) . '" aria-label="' . esc_attr__('Badge text', 'tempora-sole') . '" value="' . esc_attr((string) ($edited['tag'] ?? $piece['tag'])) . '" />';
        } elseif ($piece['what'] === 'presale') {
            echo '<p class="tp-help">' . esc_html__('The button says “Pre-order” and the customer pays the full amount. It comes out the day after the last one, and customers see that day before paying.', 'tempora-sole') . '</p>';
        } elseif ($piece['what'] === 'page') {
            echo '<select data-k="page" name="' . esc_attr($field('page')) . '" aria-label="' . esc_attr__('Page', 'tempora-sole') . '"><option value="">' . esc_html__('Choose a page', 'tempora-sole') . '</option>';
            foreach (tempora_page_options() as $value => $title) {
                echo '<option value="' . esc_attr((string) $value) . '"' . selected((string) ($edited['page'] ?? ''), (string) $value, false) . '>' . esc_html($title) . '</option>';
            }
            echo '</select><p class="tp-help">' . esc_html__('Outside those dates visitors cannot see it: they are told that it is not open yet or that it has ended. The notice links to it by itself.', 'tempora-sole') . ' <a href="' . esc_url(admin_url('post-new.php?post_type=page')) . '" target="_blank">' . esc_html__('Create a page', 'tempora-sole') . '</a></p>';
        } elseif (!isset($effects[$piece['what']])) {
            $hasText = true;
            $hasBack = $hasBack || str_contains(Templates::canon($piece['text'] . ($piece['detail'] ?? '')), Templates::BACK);
            $hasBlank = $hasBlank || preg_match(Agenda::BLANK, $piece['text'] . ' ' . ($piece['detail'] ?? '')) === 1;
            echo '<input type="text" maxlength="200" data-k="text" name="' . esc_attr($field('text')) . '" aria-label="' . esc_attr__('Text', 'tempora-sole') . '" value="' . esc_attr((string) ($edited['text'] ?? $piece['text'])) . '" />';
            if ($piece['what'] === 'popup') {
                echo '<input type="text" maxlength="400" data-k="detail" name="' . esc_attr($field('detail')) . '" aria-label="' . esc_attr__('Explanation', 'tempora-sole') . '" value="' . esc_attr((string) ($edited['detail'] ?? $piece['detail'])) . '" />';
            }
        }
        echo '</li>';
    }
    echo '</ul>';
    if (array_filter($card['pieces'], static fn (array $piece): bool => $piece['what'] === 'discount') !== []) {
        echo '<p class="tp-help">' . esc_html(isset($card['products']) ? __('The discount really lowers the prices. To choose categories, open it in the schedule afterwards.', 'tempora-sole') : __('The discount applies to the whole shop and really lowers the prices. To limit it to some products or categories, open it in the schedule afterwards.', 'tempora-sole')) . '</p>';
    }
    if ($hasBlank) {
        echo '<p class="tp-help">' . esc_html__('What is between [ and …] is for you to write. Until you do, that piece does not appear on the site, and Tempora reminds you a week before.', 'tempora-sole') . '</p>';
    }
    if ($hasBack) {
        echo '<p class="tp-help">' . esc_html(isset($card['pieces']['presale'])
            ? __('{back} is replaced by the day it comes out: the day after the last one, even if you change the dates.', 'tempora-sole')
            : __('{back} is replaced by the day you are back: the day after the last one, even if you change the dates.', 'tempora-sole')) . '</p>';
    }
    echo '</div>';

    if ($hasText) {
        echo '<div><p class="tp-label">' . esc_html__('How it will look', 'tempora-sole') . '</p><div class="tp-preview" aria-hidden="true"></div><div class="tw-style">';
        echo '<div class="tp-field"><label for="' . esc_attr($id('url')) . '">' . esc_html__('Link, if you want one', 'tempora-sole') . '</label><input type="text" id="' . esc_attr($id('url')) . '" name="' . esc_attr($name('[url]')) . '" placeholder="/sale/" value="' . esc_attr((string) ($in['url'] ?? '')) . '" /></div>';
        echo '<div class="tp-field"><label for="' . esc_attr($id('color')) . '">' . esc_html__('Color', 'tempora-sole') . '</label><input type="color" id="' . esc_attr($id('color')) . '" name="' . esc_attr($name('[color]')) . '" value="' . esc_attr((string) ($in['color'] ?? $card['color'])) . '" /></div></div></div>';
    }
    echo '</div></fieldset>';
}

add_action('admin_post_tempora_wizard', static function (): void {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('You are not allowed to do this.', 'tempora-sole'));
    }
    check_admin_referer('tempora_wizard', 'tempora_nonce');
    tempora_require_whole_form();

    $post = static fn (string $key): string => is_string($_POST[$key] ?? null) ? sanitize_text_field(wp_unslash($_POST[$key])) : '';
    $country = isset(tempora_countries()[$post('pais')]) ? $post('pais') : '';
    $hemisphere = $post('hemisferio') === 'south' ? 'south' : 'north';
    [$faith, $region] = tempora_wizard_faith(sanitize_key($post('fe')), sanitize_key($post('rito')));
    $settings = tempora_get_settings();
    $agenda = Agenda::plain($settings);
    $used = Templates::used($agenda);
    $now = new \DateTimeImmutable('now', new \DateTimeZone(tempora_resolve_timezone($settings)));
    // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each field is cleaned below.
    $raw = is_array($_POST['tw'] ?? null) ? wp_unslash($_POST['tw']) : [];

    $input = [];
    $errors = [];
    $rows = [];
    $campaigns = [];
    $enable = [];
    foreach (tempora_templates($country, $hemisphere, $now, tempora_has_shop(), $faith, $region) as $id => $template) {
        if (!is_array($raw[$id] ?? null) || empty($raw[$id]['pick']) || (empty($template['repeat']) && in_array($id, $used, true))) {
            continue;
        }
        $url = tempora_clean_url($raw[$id]['url'] ?? null);
        $input[$id] = ['url' => $url] + map_deep($raw[$id], static fn (mixed $v): string => is_string($v) ? sanitize_text_field($v) : '');
        $input[$id]['p'] = is_array($input[$id]['p'] ?? null) ? $input[$id]['p'] : [];

        $on = $post('encender') !== '0';
        // Varias cosas de una plantilla forman una campaña: sus textos se rellenan al enseñarlos.
        $together = empty($template['loose']) && count(array_filter($input[$id]['p'], static fn (mixed $p): bool => is_array($p) && !empty($p['on']))) > 1;
        $live = $together ? [Templates::BACK, Templates::CODE, Templates::AMOUNT, Templates::FIRST, Templates::LEFT] : [Templates::BACK];
        $new = Templates::rows($id, $template, $input[$id], $on, tempora_day(...), $live, tempora_amount_text(...));
        if ($together && count($new) > 1) {
            [$campaign, $new] = Templates::campaign($template['name'], $new, $on);
            $campaigns[] = $campaign;
            if (tempora_token_errors($new) !== []) {
                $errors[$id] = ['agenda_tokens'];
            }
        }
        // Sin otro enlace, el aviso lleva a la página que se abre o al producto, si es uno solo.
        $page = max([0, ...array_column($new, 'page')]);
        $chosen = array_filter(array_map(absint(...), (array) ($input[$id]['products'] ?? [])));
        $target = $page > 0 ? $page : (count($chosen) === 1 ? reset($chosen) : 0);
        $link = $target > 0 ? wp_make_link_relative((string) get_permalink($target)) : '';
        foreach ($new as $row) {
            if ($row['url'] === '' && in_array($row['what'], \Tempora\Site\ActionConsumer::CONTENT, true)) {
                $row['url'] = $link;
            }
            $row['text'] = wp_html_excerpt($row['text'], 200);
            $row['detail'] = wp_html_excerpt($row['detail'], 400);
            $row['tag'] = wp_html_excerpt($row['tag'], 20);
            $errors[$id] = array_values(array_unique([...($errors[$id] ?? []), ...tempora_row_errors($row)]));
            $rows[] = $row;
        }
        if ($new !== []) {
            array_push($enable, ...$template['packs']);
        }
    }
    $errors = array_filter($errors);

    if ($errors !== [] || $rows === []) {
        if ($errors !== []) {
            set_transient('tempora_wizard_' . get_current_user_id(), compact('input', 'errors'), 5 * MINUTE_IN_SECONDS);
        }
        wp_safe_redirect(tempora_wizard_url(['tipo' => sanitize_key($post('tipo')), 'pais' => $country, 'hemisferio' => $hemisphere, 'fe' => $faith, 'rito' => $region]));
        exit;
    }

    $settings['country'] = $country;
    $settings['hemisphere'] = $hemisphere;
    if ($faith !== '') {
        $settings['faith'] = $faith;
    }
    if ($faith === 'catholic') {
        $settings['liturgy'] = $region;
    } elseif ($region !== '') {
        $settings['eastern'] = $region;
    }
    $settings['packs'] = array_values(array_unique([...(is_array($settings['packs'] ?? null) ? $settings['packs'] : []), ...$enable]));
    $settings['agenda'] = [...$agenda, ...$rows];
    $settings['campaigns'] = [...array_values(Agenda::campaigns($settings)), ...$campaigns];
    update_option('tempora_settings', $settings);
    tempora_purge_page_cache();

    wp_safe_redirect(admin_url('admin.php?page=tempora&added=' . count($rows)));
    exit;
});
