<?php

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

require_once __DIR__ . '/wizard.php';
require_once __DIR__ . '/coming.php';

add_action('admin_menu', static function (): void {
    add_menu_page('Tempora', 'Tempora', 'manage_options', 'tempora', 'tempora_render_admin_page', 'dashicons-clock', 58);
    add_submenu_page('tempora', 'Tempora', __('Schedule', 'tempora-sole'), 'manage_options', 'tempora', 'tempora_render_admin_page');
    add_submenu_page('tempora', __('Tempora assistant', 'tempora-sole'), __('Assistant', 'tempora-sole'), 'manage_options', 'tempora-assistant', 'tempora_render_wizard');
});

add_action('admin_enqueue_scripts', static function (string $hook): void {
    $wizard = str_ends_with($hook, '_page_tempora-assistant');
    if ($hook !== 'toplevel_page_tempora' && !$wizard) {
        return;
    }
    tempora_picker_assets();
    wp_enqueue_style('tempora-front', tempora_asset('front.css'), [], TEMPORA_VERSION);
    wp_enqueue_style('tempora-admin', tempora_asset('admin.css'), ['tempora-front'], TEMPORA_VERSION);
    wp_enqueue_script('tempora-effects', tempora_asset('effects.js'), [], TEMPORA_VERSION, true);
    if (!$wizard) {
        wp_enqueue_script('tempora-hours', tempora_asset('hours.js'), [], TEMPORA_VERSION, true);
        wp_enqueue_script('tempora-admin', tempora_asset('admin.js'), ['tempora-effects'], TEMPORA_VERSION, true);
        wp_add_inline_script('tempora-admin', 'window.TemporaAdmin=' . wp_json_encode(['units' => [__('days', 'tempora-sole'), __('hours', 'tempora-sole'), __('min', 'tempora-sole'), __('sec', 'tempora-sole')]]) . ';', 'before');

        return;
    }
    wp_enqueue_script('tempora-wizard', tempora_asset('wizard.js'), ['tempora-effects'], TEMPORA_VERSION, true);
    wp_add_inline_script('tempora-wizard', 'window.TemporaWizard=' . wp_json_encode([
        'none' => __('Choose at least one', 'tempora-sole'),
        'one' => __('1 chosen', 'tempora-sole'),
        /* translators: %d: number of templates */
        'many' => __('%d chosen', 'tempora-sole'),
        'order' => __('The “to” date is earlier than the “from” date.', 'tempora-sole'),
        'yearly' => __('every year', 'tempora-sole'),
        'more' => __('See more', 'tempora-sole'),
        'empty' => __('You have not left anything ticked. Go back and tick something.', 'tempora-sole'),
        /* translators: %s: calendar names */
        'packs' => __('These calendars will be ticked, because they provide the dates: %s.', 'tempora-sole'),
        'units' => [__('days', 'tempora-sole'), __('hours', 'tempora-sole'), __('min', 'tempora-sole'), __('sec', 'tempora-sole')],
        'percent' => tempora_percent('%s'),
    ]) . ';', 'before');
});

if (tempora_has_pages()) {
    add_filter('plugin_action_links_' . plugin_basename(TEMPORA_PLUGIN_FILE), static fn (mixed $links): array => ['settings' => '<a href="' . esc_url(admin_url('admin.php?page=tempora#settings')) . '">' . esc_html__('Settings', 'tempora-sole') . '</a>'] + (array) $links);
}

/** Aviso anual: los calendarios cambian cada año y llegan con las versiones nuevas. */
add_action('admin_notices', static function (): void {
    $screen = get_current_screen();
    if ($screen === null || !in_array($screen->id, ['dashboard', 'plugins', 'toplevel_page_tempora'], true) || !current_user_can('manage_options')) {
        return;
    }

    $settings = tempora_get_settings();
    $now = new \DateTimeImmutable('now', wp_timezone());
    $month = (int) $now->format('n');
    $packs = is_array($settings['packs'] ?? null) ? array_map('strval', $settings['packs']) : [];
    if (($month > 1 && $month < 10) || ($packs === [] && ($settings['agenda'] ?? []) === [])) {
        return;
    }

    $year = \Tempora\CalendarReview::targetYear($now);
    if ((int) get_option('tempora_reviewed_year', 0) >= $year) {
        return;
    }

    $pending = \Tempora\CalendarReview::fromFile(TEMPORA_ROOT . '/data/calendar-review.json')->pending($packs, $year);
    /* translators: %d: year */
    $title = sprintf(__('%d calendars', 'tempora-sole'), $year);
    $text = $pending !== []
        /* translators: %d: year */
        ? sprintf(__('This version of Tempora does not include reviewed dates for %d. Update the plugin to get them, then go over your schedule.', 'tempora-sole'), $year)
        /* translators: %d: year */
        : sprintf(__('Tempora now includes reviewed dates for %d. Go over your schedule: anything that does not repeat every year has to be set again.', 'tempora-sole'), $year);

    echo '<div class="notice notice-' . ($pending !== [] ? 'warning' : 'info') . '"><p><strong>' . esc_html($title) . '</strong><br />' . esc_html($text) . '</p>';
    echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" style="margin:0 0 12px">';
    wp_nonce_field('tempora_reviewed');
    echo '<input type="hidden" name="action" value="tempora_reviewed" />';
    if ($screen->id !== 'toplevel_page_tempora') {
        echo '<a class="button button-primary" href="' . esc_url(admin_url('admin.php?page=tempora')) . '">' . esc_html__('Go over the schedule', 'tempora-sole') . '</a> ';
    }
    echo '<button class="button">' . esc_html__('I have already done it', 'tempora-sole') . '</button></form></div>';
});

add_action('admin_post_tempora_reviewed', static function (): void {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('You are not allowed to do this.', 'tempora-sole'));
    }
    check_admin_referer('tempora_reviewed');
    update_option('tempora_reviewed_year', \Tempora\CalendarReview::targetYear(new \DateTimeImmutable('now', wp_timezone())), false);
    wp_safe_redirect(wp_get_referer() ?: admin_url('admin.php?page=tempora'));
    exit;
});

/** @return array<string, string> */
function tempora_content_names(): array
{
    return [
        'banner' => __('Notice', 'tempora-sole'),
        'countdown' => __('Countdown', 'tempora-sole'),
        'popup' => __('Pop-up', 'tempora-sole'),
    ];
}

/** @return array<string, string> */
function tempora_commerce_names(): array
{
    return [
        'discount' => __('Discount', 'tempora-sole'),
        'coupon' => __('Coupon', 'tempora-sole'),
        'label' => __('Badge', 'tempora-sole'),
        'presale' => __('Pre-order', 'tempora-sole'),
    ];
}

/** @return array<string, string> */
function tempora_page_names(): array
{
    return ['page' => __('Page with dates', 'tempora-sole')];
}

/**
 * Páginas que se pueden abrir y cerrar, con las de ahora aunque ya no estén.
 *
 * @return array<int, string>
 */
function tempora_page_options(int $current = 0): array
{
    static $pages = null;
    if ($pages === null) {
        $pages = [];
        $fixed = tempora_fixed_pages();
        foreach (get_pages(['post_status' => ['publish', 'draft', 'pending', 'future', 'private'], 'sort_column' => 'post_title']) ?: [] as $page) {
            if (!in_array($page->ID, $fixed, true)) {
                $title = $page->post_title !== '' ? $page->post_title : '#' . $page->ID;
                /* translators: %s: page title */
                $pages[$page->ID] = $page->post_status === 'publish' ? $title : sprintf(__('%s (not published)', 'tempora-sole'), $title);
            }
        }
    }

    return $pages + ($current > 0 ? [$current => '#' . $current] : []);
}

/** Cómo se llama una línea en la agenda. */
function tempora_row_title(array $row): string
{
    $amount = tempora_amount_text($row) . ($row['unit'] === 'fixed' ? rtrim(' ' . tempora_currency()) : '');

    return match (true) {
        $row['what'] === 'presale' => __('Pre-order, paid in full', 'tempora-sole'),
        /* translators: %s: discount, such as «20 %» */
        $row['what'] === 'discount' && $row['launch'] => sprintf(__('Launch price: %s less', 'tempora-sole'), $amount),
        /* translators: %s: discount, such as «20 %» */
        $row['what'] === 'discount' => sprintf(__('Discount of %s', 'tempora-sole'), $amount),
        /* translators: 1: coupon code, 2: discount */
        $row['what'] === 'coupon' => sprintf(__('Coupon %1$s: %2$s', 'tempora-sole'), $row['code'], $amount),
        /* translators: %s: label text */
        $row['what'] === 'label' => sprintf(__('Badge: %s', 'tempora-sole'), $row['tag']),
        /* translators: %s: page title */
        $row['what'] === 'page' => sprintf(__('Page: %s', 'tempora-sole'), $row['page'] > 0 ? (get_the_title($row['page']) ?: '#' . $row['page']) : '—'),
        \Tempora\Site\Agenda::isEffect($row) || $row['text'] === '' => (tempora_content_names() + tempora_effect_names())[$row['what']],
        default => $row['text'],
    };
}

/**
 * Errores de una línea, también los que solo puede ver WordPress.
 *
 * @return list<string>
 */
function tempora_row_errors(array $row): array
{
    $errors = \Tempora\Site\Agenda::errors($row);
    // Un cupón guardado en WooCommerce con el mismo código quedaría tapado.
    if ($row['what'] === 'coupon' && $row['code'] !== '' && tempora_has_shop() && wc_get_coupon_id_by_code($row['code']) > 0) {
        $errors[] = 'agenda_code_used';
    }
    if ($row['what'] === 'page' && $row['page'] > 0) {
        if (get_post_type($row['page']) !== 'page') {
            $errors[] = 'agenda_page';
        } elseif (in_array($row['page'], tempora_fixed_pages(), true)) {
            $errors[] = 'agenda_page_fixed';
        } elseif ($row['out'] === 'url' && $row['goto'] !== '' && url_to_postid($row['goto']) === $row['page']) {
            $errors[] = 'agenda_goto_same';
        }
    }

    return $errors;
}

/** @return array<string, string> */
function tempora_effect_names(): array
{
    return [
        'snow' => __('Snow', 'tempora-sole'),
        'lights' => __('Lights', 'tempora-sole'),
        'fireworks' => __('Fireworks', 'tempora-sole'),
        'confetti' => __('Confetti', 'tempora-sole'),
        'hearts' => __('Hearts', 'tempora-sole'),
        'petals' => __('Petals', 'tempora-sole'),
        'leaves' => __('Leaves', 'tempora-sole'),
        'rain' => __('Rain', 'tempora-sole'),
        'lanterns' => __('Lanterns', 'tempora-sole'),
        'lensflare' => __('Sun glow', 'tempora-sole'),
    ];
}

/** @return array<string, string> */
function tempora_class_names(): array
{
    return [
        'commercial' => __('Retail', 'tempora-sole'),
        'season' => __('Seasons', 'tempora-sole'),
        'civic' => __('Public holidays by country', 'tempora-sole'),
        'regional' => __('Festivals and traditions', 'tempora-sole'),
        'religious' => __('Religions', 'tempora-sole'),
        'culture' => __('Cultures', 'tempora-sole'),
        'people' => __('Indigenous peoples', 'tempora-sole'),
    ];
}

/**
 * Nombre de un día de calendario y el calendario que lo trae, aunque no esté marcado: «Navidad», «Cristianismo».
 *
 * @return array{0:string,1:string}
 */
function tempora_event_home(string $eventId): array
{
    static $map = null;
    if ($map === null) {
        $map = [];
        $packs = tempora_packs();
        foreach ($packs->available() as $pack) {
            $info = $packs->describe($pack, get_locale());
            foreach ($info['events'] as $id => $name) {
                $map[(string) $id] ??= [$name, $info['title']];
            }
        }
    }

    return $map[$eventId] ?? [$eventId, ''];
}

function tempora_date(\DateTimeImmutable $date, string $format = 'full'): string
{
    return (string) wp_date(tempora_format($format), $date->getTimestamp(), $date->getTimezone());
}

/**
 * Estado de una línea de la agenda.
 *
 * @return array{state:string,label:string,dates:string}
 */
function tempora_agenda_status(array $row, ?\Tempora\Rules\Rule $rule, ?\Tempora\Resolver\Occurrence $next, \DateTimeImmutable $now): array
{
    $dates = '';
    if ($next !== null) {
        $from = tempora_date($next->start);
        $to = tempora_date($next->end);
        $dates = $from === $to ? $from : $from . ' – ' . $to;
    } elseif ($row['when'] === '' && $row['from'] !== '' && $row['to'] !== '') {
        $from = tempora_date(new \DateTimeImmutable($row['from'], $now->getTimezone()));
        $to = tempora_date(new \DateTimeImmutable($row['to'], $now->getTimezone()));
        $dates = $from === $to ? $from : $from . ' – ' . $to;
    }

    $page = \Tempora\Site\Agenda::isPage($row) ? (get_post_status($row['page']) ?: 'gone') : '';

    return match (true) {
        !$row['on'] && $page === 'publish' => ['state' => 'off', 'label' => __('Off: always visible', 'tempora-sole'), 'dates' => $dates],
        !$row['on'] => ['state' => 'off', 'label' => __('Off', 'tempora-sole'), 'dates' => $dates],
        \Tempora\Site\Agenda::unfinished($row) => ['state' => 'error', 'label' => __('Write its text', 'tempora-sole'), 'dates' => $dates],
        \Tempora\Site\Agenda::isCommerce($row) && !in_array($row['what'], tempora_commerce_kinds(), true) => ['state' => 'error', 'label' => __('Needs WooCommerce', 'tempora-sole'), 'dates' => $dates],
        in_array($page, ['gone', 'trash'], true) => ['state' => 'error', 'label' => __('The page no longer exists', 'tempora-sole'), 'dates' => $dates],
        $rule === null => ['state' => 'error', 'label' => __('Its calendar is missing', 'tempora-sole'), 'dates' => tempora_event_home($row['when'])[1] !== ''
            /* translators: %s: calendar name, such as “Christianity” */
            ? sprintf(__('Tick “%s” in the Calendars tab', 'tempora-sole'), tempora_event_home($row['when'])[1])
            : __('Tick it in the Calendars tab', 'tempora-sole')],
        $next === null => ['state' => 'done', 'label' => __('Finished', 'tempora-sole'), 'dates' => $dates],
        !in_array($page, ['', 'publish'], true) => ['state' => 'error', 'label' => __('The page is not published yet', 'tempora-sole'), 'dates' => $dates],
        $next->contains($now) => ['state' => 'live', 'label' => __('Active now', 'tempora-sole'), 'dates' => $dates],
        default => ['state' => 'next', 'label' => __('Scheduled', 'tempora-sole'), 'dates' => $dates],
    };
}

/** Entre dos fechas o un día del calendario. Con $margins, también cuántos días antes y después. */
function tempora_render_dates(string $name, string $id, array $row, array $events, bool $margins): void
{
    $input = static function (string $key, string $text, string $type, string $extra = '') use ($name, $id, $row): void {
        echo '<div class="tp-field tp-field-' . esc_attr($key) . '"><label for="' . esc_attr($id . '-' . $key) . '">' . esc_html($text) . '</label><input id="' . esc_attr($id . '-' . $key) . '" type="' . esc_attr($type) . '" name="' . esc_attr($name . '[' . $key . ']') . '" value="' . esc_attr((string) $row[$key]) . '" ' . $extra . ' /></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $extra is written by us a few lines below.
    };

    echo '<div class="tp-grid"><div class="tp-field tp-field-when"><label for="' . esc_attr($id . '-when') . '">' . esc_html__('Dates', 'tempora-sole') . '</label>';
    echo '<select id="' . esc_attr($id . '-when') . '" name="' . esc_attr($name . '[when]') . '"><option value="">' . esc_html__('Between two dates I choose', 'tempora-sole') . '</option>';
    $known = $row['when'] === '';
    foreach ($events as $group => $list) {
        echo '<optgroup label="' . esc_attr($group) . '">';
        foreach ($list as $eventId => $text) {
            $known = $known || $row['when'] === (string) $eventId;
            echo '<option value="' . esc_attr((string) $eventId) . '"' . selected($row['when'], (string) $eventId, false) . '>' . esc_html($text) . '</option>';
        }
        echo '</optgroup>';
    }
    if (!$known) {
        echo '<option value="' . esc_attr($row['when']) . '" selected>' . esc_html(tempora_event_home($row['when'])[0]) . '</option>';
    }
    echo '</select>';
    if ($events === []) {
        echo '<p class="tp-help">' . esc_html__('Tick a calendar in its tab and save: its days, such as Christmas or Black Friday, will appear here.', 'tempora-sole') . '</p>';
    }
    echo '</div>';
    $input('from', __('From', 'tempora-sole'), 'date');
    $input('to', __('To, inclusive', 'tempora-sole'), 'date');
    echo '<div class="tp-field tp-field-yearly"><label class="tp-check"><input type="checkbox" name="' . esc_attr($name . '[yearly]') . '" value="1"' . checked($row['yearly'], true, false) . ' /> ' . esc_html__('Repeat every year', 'tempora-sole') . '</label></div>';
    if ($margins) {
        $input('before', __('Start days before', 'tempora-sole'), 'number', 'min="0" max="90"');
        $input('after', __('Continue days after', 'tempora-sole'), 'number', 'min="0" max="90"');
        $input('shift', __('Move it: days before (−) or after', 'tempora-sole'), 'number', 'min="-90" max="90"');
    }
    echo '</div>';
}

/**
 * Formulario de una línea.
 *
 * @param list<string> $errors
 * @param array<string, array<string, string>> $events calendario => [event_id => nombre]
 * @param array<string, array<string, mixed>> $campaigns
 */
function tempora_render_fields(int $i, array $row, array $errors, array $events, bool $new, array $campaigns = []): void
{
    $name = static fn (string $key): string => esc_attr('tempora_agenda[' . $i . '][' . $key . ']');
    $id = static fn (string $key): string => esc_attr('tp-' . $i . '-' . $key);
    $label = static function (string $key, string $text) use ($id): void {
        echo '<label for="' . esc_attr($id($key)) . '">' . esc_html($text) . '</label>';
    };
    $input = static function (string $key, string $text, string $type, string $extra = '') use ($name, $id, $row, $label): void {
        echo '<div class="tp-field tp-field-' . esc_attr($key) . '">';
        $label($key, $text);
        echo '<input id="' . esc_attr($id($key)) . '" type="' . esc_attr($type) . '" name="' . esc_attr($name($key)) . '" value="' . esc_attr((string) $row[$key]) . '" ' . $extra . ' /></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $extra is written by us a few lines below.
    };
    // Al añadir a una campaña no hay nada elegido: si no se toca, no se añade nada.
    $choose = $new && $row['camp'] !== '';
    $radio = static function (string $key, string $value, string $html, string $class) use ($name, $row, $choose): void {
        $on = $key === 'own' ? $row['own'] === ($value === '1') : $row[$key] === $value;
        echo '<label class="' . esc_attr($class) . '"><input type="radio" name="' . esc_attr($name($key)) . '" value="' . esc_attr($value) . '"' . checked($on && !($choose && $key === 'what'), true, false) . ' />' . $html . '</label>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $html arrives already escaped.
    };
    $check = static function (string $key, string $text, bool $on) use ($name): void {
        echo '<label class="tp-check"><input type="checkbox" name="' . esc_attr($name($key)) . '" value="1"' . checked($on, true, false) . ' /> ' . esc_html($text) . '</label>';
    };

    echo '<input type="hidden" name="' . esc_attr($name('id')) . '" value="' . esc_attr($row['id']) . '" /><input type="hidden" name="' . esc_attr($name('tpl')) . '" value="' . esc_attr($row['tpl']) . '" />';
    foreach ($errors as $code) {
        echo '<p class="tp-error">' . esc_html(tempora_error_text(['code' => $code, 'item' => ''])) . '</p>';
    }

    echo '<fieldset><legend>' . esc_html__('What happens', 'tempora-sole') . '</legend><div class="tp-tiles">';
    foreach (tempora_content_names() as $value => $text) {
        $radio('what', $value, '<span class="tp-mock tp-mock-' . esc_attr($value) . '" aria-hidden="true"><i></i></span><span>' . esc_html($text) . '</span>', 'tp-tile');
    }
    foreach (tempora_effect_names() as $value => $text) {
        $radio('what', $value, '<canvas data-effect="' . esc_attr($value) . '" aria-hidden="true"></canvas><span>' . esc_html($text) . '</span>', 'tp-tile tp-tile-effect');
    }
    // Una línea ya creada no se convierte en descuento por un clic: los precios solo se ofrecen al añadir.
    $commerce = \Tempora\Site\Agenda::isCommerce($row) || ($new && tempora_has_shop());
    foreach ($commerce ? array_intersect_key(tempora_commerce_names(), array_flip([...tempora_commerce_kinds(), $row['what']])) : [] as $value => $text) {
        $radio('what', $value, '<span class="tp-mock tp-mock-' . esc_attr($value) . '" aria-hidden="true"><i></i></span><span>' . esc_html($text) . '</span>', 'tp-tile tp-tile-commerce');
    }
    // Igual con las páginas: convertir un aviso en página la escondería sin querer.
    $page = \Tempora\Site\Agenda::isPage($row) || ($new && tempora_has_pages());
    foreach ($page ? tempora_page_names() : [] as $value => $text) {
        $radio('what', $value, '<span class="tp-mock tp-mock-' . esc_attr($value) . '" aria-hidden="true"><i></i></span><span>' . esc_html($text) . '</span>', 'tp-tile tp-tile-page');
    }
    echo '</div></fieldset>';

    echo '<fieldset><legend>' . esc_html__('When', 'tempora-sole') . '</legend>';
    if ($row['camp'] !== '') {
        echo '<div class="tp-choice tp-own">';
        $radio('own', '', '<span>' . esc_html__('The dates of the campaign', 'tempora-sole') . '</span>', 'tp-pill');
        $radio('own', '1', '<span>' . esc_html__('Other dates', 'tempora-sole') . '</span>', 'tp-pill');
        echo '</div>';
    }
    tempora_render_dates('tempora_agenda[' . $i . ']', 'tp-' . $i, $row, $events, true);
    echo '<input type="hidden" name="' . esc_attr($name('shut')) . '" value="0" /><div class="tp-for-content tp-gap">';
    $check('shut', __('I am closed on those days (for the Opening hours tab)', 'tempora-sole'), $row['shut']);
    echo '</div></fieldset>';

    echo '<fieldset class="tp-for-content"><legend>' . esc_html__('What it says', 'tempora-sole') . '</legend><div class="tp-grid">';
    $input('text', __('Text', 'tempora-sole'), 'text', 'maxlength="200" placeholder="' . esc_attr__('Autumn sale: up to 30% off', 'tempora-sole') . '"');
    $input('detail', __('Explanation', 'tempora-sole'), 'text', 'maxlength="400"');
    $input('url', __('Link, if you want one', 'tempora-sole'), 'text', 'placeholder="/sale/"');
    $input('link', __('Button text', 'tempora-sole'), 'text', 'maxlength="40" placeholder="' . esc_attr__('See more', 'tempora-sole') . '"');
    $input('color', __('Color', 'tempora-sole'), 'color');
    echo '<div class="tp-field tp-field-look"><span class="tp-label">' . esc_html__('Where it appears', 'tempora-sole') . '</span><div class="tp-choice">';
    $radio('look', 'bar', '<span>' . esc_html__('Bar at the top', 'tempora-sole') . '</span>', 'tp-pill');
    $radio('look', 'card', '<span>' . esc_html__('Card in the corner', 'tempora-sole') . '</span>', 'tp-pill');
    echo '</div></div></div><p class="tp-label">' . esc_html__('How it will look', 'tempora-sole') . '</p><div class="tp-preview" aria-hidden="true"></div></fieldset>';

    echo '<fieldset class="tp-for-shown"><legend>' . esc_html__('Who sees it', 'tempora-sole') . '</legend><details class="tp-langs"' . ($row['langs'] !== [] ? ' open' : '') . '><summary>'
        . esc_html__('Only visitors whose browser is in these languages', 'tempora-sole') . '</summary><div class="tp-choice tp-lang-list">';
    foreach (\Tempora\Site\Agenda::LANGUAGES as $code => $native) {
        echo '<label class="tp-pill"><input type="checkbox" name="' . esc_attr($name('langs')) . '[]" value="' . esc_attr($code) . '"' . checked(in_array($code, $row['langs'], true), true, false) . ' /><span lang="' . esc_attr($code) . '">' . esc_html($native) . '</span></label>';
    }
    echo '</div><p class="tp-help">' . esc_html__('If you tick none, everyone sees it. Each visitor\'s browser decides, using the languages chosen in it: Tempora does not look up where the visitor is and keeps nothing.', 'tempora-sole') . '</p></details>';
    echo '<div class="tp-field tp-field-prio tp-gap"><label for="' . esc_attr($id('prio')) . '">' . esc_html__('If it coincides with other notices', 'tempora-sole') . '</label><select id="' . esc_attr($id('prio')) . '" name="' . esc_attr($name('prio')) . '">';
    foreach (['high' => __('Show it first', 'tempora-sole'), 'normal' => __('Normal', 'tempora-sole'), 'low' => __('Show it last', 'tempora-sole')] as $value => $text) {
        echo '<option value="' . esc_attr($value) . '"' . selected($row['prio'], $value, false) . '>' . esc_html($text) . '</option>';
    }
    echo '</select><p class="tp-help">' . esc_html__('It only matters when “One notice at a time” is on, in Settings. If two have the same priority, they take turns from one visit to the next.', 'tempora-sole') . '</p></div></fieldset>';

    if ($commerce) {
        echo '<fieldset class="tp-for-money"><legend>' . esc_html__('How much is taken off', 'tempora-sole') . '</legend><div class="tp-grid">';
        echo '<div class="tp-only-coupon">';
        $input('code', __('Code', 'tempora-sole'), 'text', 'maxlength="30" placeholder="GRACIAS10" autocomplete="off"');
        echo '</div>';
        $counts = tempora_counts_purchases();
        $input('amount', __('Discount', 'tempora-sole') . (tempora_commerce_kinds() === ['discount'] ? ' (%)' : ''), 'text', 'inputmode="decimal" maxlength="9" placeholder="10"');
        echo '<div class="tp-field tp-only-coupon"><span class="tp-label">' . esc_html__('In', 'tempora-sole') . '</span><div class="tp-choice">';
        $radio('unit', 'percent', '<span>%</span>', 'tp-pill');
        $radio('unit', 'fixed', '<span>' . esc_html(tempora_currency() ?: '€') . '</span>', 'tp-pill');
        echo '</div></div><div class="tp-only-coupon">';
        $input('min', __('Minimum spend, if you want one', 'tempora-sole'), 'text', 'inputmode="decimal" maxlength="9"');
        echo '</div>';
        foreach ($counts ? tempora_limit_names() : [] as $key => $text) {
            $input($key, $text, 'number', 'min="1" max="9999999" placeholder="' . esc_attr__('No limit', 'tempora-sole') . '"');
        }
        echo '</div>';
        if ($counts) {
            echo '<p class="tp-help">' . esc_html__('Each order counts as one purchase; if it is cancelled, its place is free again. Customers are recognized by their account or their email. If you repeat it every year, the count starts from zero.', 'tempora-sole') . '</p>';
            echo '<div class="tp-only-coupon tp-gap">';
            $check('nosale', __('Not valid for products already on sale', 'tempora-sole'), $row['nosale']);
            echo '</div><div class="tp-only-discount tp-gap">';
            $check('show', __('With a purchase limit, show on the product page how many are left', 'tempora-sole'), $row['show']);
            echo '</div><div class="tp-only-discount tp-gap">';
            $check('launch', __('It is a launch price: say what it will cost later, with nothing crossed out', 'tempora-sole'), $row['launch']);
            echo '</div>';
        }
        echo '<p class="tp-help tp-only-discount">' . esc_html__('The new price appears in the shop with the previous one crossed out. No product is changed: when it ends or sells out, everything goes back to its price. If a product is already on sale, the lowest price stays; they do not add up.', 'tempora-sole') . '</p>';
        echo '<p class="tp-help tp-only-discount">' . esc_html__('In the European Union, the crossed-out price must be the lowest of the previous 30 days. Check it if you have had another sale recently.', 'tempora-sole') . '</p></fieldset>';

        if ($counts) {
            echo '<fieldset class="tp-for-label"><legend>' . esc_html__('What the badge says', 'tempora-sole') . '</legend><div class="tp-grid">';
            $input('tag', __('Short text', 'tempora-sole'), 'text', 'maxlength="20" placeholder="' . esc_attr__('New', 'tempora-sole') . '"');
            $input('tagcolor', __('Color', 'tempora-sole'), 'color');
            echo '</div><p class="tp-help">' . esc_html__('It appears on the photo in the shop and next to the name on the product page.', 'tempora-sole') . '</p></fieldset>';

            echo '<fieldset class="tp-for-presale"><legend>' . esc_html__('How the pre-order works', 'tempora-sole') . '</legend><p class="tp-help">' . esc_html__('While the dates last, the button says “Pre-order” and the customer pays the full amount. The product comes out the day after the last one: customers see that day before paying, and it is written on their order.', 'tempora-sole') . '</p>';
            echo '<p class="tp-help">' . esc_html__('The product must be published, with its price and with stock. Downloads open on the release day, or earlier if you complete the order yourself. You deliver the orders: Tempora does not change them.', 'tempora-sole') . '</p>';
            echo '<p class="tp-help">' . esc_html__('At 8 am on the release day you get an email with what you have to deliver. Tempora can also write to the customers who pre-ordered: it is off until you switch it on.', 'tempora-sole') . ' <a href="' . esc_url(admin_url('admin.php?page=wc-settings&tab=email&section=tempora_release_customer')) . '">' . esc_html__('Emails for customers', 'tempora-sole') . '</a></p></fieldset>';
        }

        echo '<fieldset class="tp-for-commerce"><legend>' . esc_html__('On which products', 'tempora-sole') . '</legend><div class="tp-grid"><div class="tp-field tp-field-products">';
        $label('products', __('These products', 'tempora-sole'));
        tempora_product_picker('tempora_agenda[' . $i . '][products]', 'tp-' . $i . '-products', $row['products']);
        echo '</div>';
        echo '<div class="tp-field tp-field-cats">';
        $label('cats', __('And everything in these categories', 'tempora-sole'));
        echo '<select multiple size="4" id="' . esc_attr($id('cats')) . '" name="' . esc_attr($name('cats')) . '[]">';
        foreach (tempora_shop_categories() + array_combine($row['cats'], array_map(static fn (int $c): string => '#' . $c, $row['cats'])) as $term => $text) {
            echo '<option value="' . esc_attr((string) $term) . '"' . selected(in_array($term, $row['cats'], true), true, false) . '>' . esc_html($text) . '</option>';
        }
        echo '</select><p class="tp-help">' . esc_html__('Hold Ctrl or Cmd to pick several.', 'tempora-sole') . '</p></div></div><p class="tp-help tp-not-label">' . esc_html__('If you choose nothing, it applies to the whole shop.', 'tempora-sole') . '</p></fieldset>';
    }

    if ($page) {
        echo '<fieldset class="tp-for-page"><legend>' . esc_html__('Which page', 'tempora-sole') . '</legend><div class="tp-grid"><div class="tp-field tp-field-page">';
        $label('page', __('It opens and closes by itself on its dates', 'tempora-sole'));
        echo '<select id="' . esc_attr($id('page')) . '" name="' . esc_attr($name('page')) . '"><option value="">' . esc_html__('Choose a page', 'tempora-sole') . '</option>';
        foreach (tempora_page_options($row['page']) as $value => $text) {
            echo '<option value="' . esc_attr((string) $value) . '"' . selected($row['page'], $value, false) . '>' . esc_html($text) . '</option>';
        }
        echo '</select><p class="tp-help">' . esc_html__('Write it and publish it in WordPress like any other. Before and after its dates, only people who can edit it can see it.', 'tempora-sole') . ' <a href="' . esc_url($row['page'] > 0 ? (string) get_edit_post_link($row['page']) : admin_url('post-new.php?post_type=page')) . '">' . esc_html($row['page'] > 0 ? __('Edit the page', 'tempora-sole') : __('Create a page', 'tempora-sole')) . '</a></p></div></div><div class="tp-gap">';
        $check('home', __('Also use it as the home page on those days', 'tempora-sole'), $row['home']);
        echo '</div></fieldset><fieldset class="tp-for-page"><legend>' . esc_html__('If someone visits before or after', 'tempora-sole') . '</legend><div class="tp-choice">';
        $radio('out', 'message', '<span>' . esc_html__('Explain that it is not open', 'tempora-sole') . '</span>', 'tp-pill');
        $radio('out', 'url', '<span>' . esc_html__('Send them to another address', 'tempora-sole') . '</span>', 'tp-pill');
        echo '</div><div class="tp-grid tp-gap tp-only-message">';
        $input('soon', __('Before it opens', 'tempora-sole'), 'text', 'maxlength="200" placeholder="' . esc_attr__('Not open yet', 'tempora-sole') . '"');
        $input('ended', __('When it has ended', 'tempora-sole'), 'text', 'maxlength="200" placeholder="' . esc_attr__('This page has ended', 'tempora-sole') . '"');
        $input('outcolor', __('Background color', 'tempora-sole'), 'color');
        echo '</div><p class="tp-help tp-only-message">' . esc_html__('Before it opens, the opening day and a countdown are added automatically.', 'tempora-sole') . '</p><div class="tp-only-message">';
        $check('works', __('Show an “under construction” page until it opens, with a building site at work', 'tempora-sole'), $row['works']);
        if ($row['page'] > 0 && in_array($row['page'], tempora_closed_pages(), true)) {
            echo '<p><a href="' . esc_url(add_query_arg('tempora_closed', '1', (string) get_permalink($row['page']))) . '" target="_blank" rel="noopener">' . esc_html__('See what visitors see now', 'tempora-sole') . '</a></p>';
        }
        echo '</div><div class="tp-grid tp-gap tp-only-goto">';
        $input('goto', __('Address', 'tempora-sole'), 'text', 'placeholder="/sale/"');
        echo '</div></fieldset>';
    }

    echo '<fieldset class="tp-for-effect"><legend>' . esc_html__('How long it stays on screen', 'tempora-sole') . '</legend><div class="tp-choice">';
    $radio('mode', 'micro', '<span>' . esc_html__('A moment: 3 seconds, once per visit', 'tempora-sole') . '</span>', 'tp-pill');
    $radio('mode', 'persistent', '<span>' . esc_html__('All the time, with a button to stop it', 'tempora-sole') . '</span>', 'tp-pill');
    echo '</div></fieldset>';

    echo '<input type="hidden" name="' . esc_attr($name('was')) . '" value="' . esc_attr($row['camp']) . '" />';
    if ($new || $campaigns === []) {
        echo '<input type="hidden" name="' . esc_attr($name('camp')) . '" value="' . esc_attr($row['camp']) . '" />';
    } else {
        echo '<div class="tp-field tp-field-camp"><label for="' . esc_attr($id('camp')) . '">' . esc_html__('Campaign', 'tempora-sole') . '</label><select id="' . esc_attr($id('camp')) . '" name="' . esc_attr($name('camp')) . '"><option value="">' . esc_html__('None: it goes on its own', 'tempora-sole') . '</option>';
        foreach ($campaigns as $campaign) {
            echo '<option value="' . esc_attr($campaign['id']) . '"' . selected($row['camp'], $campaign['id'], false) . '>' . esc_html($campaign['name']) . '</option>';
        }
        echo '</select></div>';
    }
    echo '<div class="tp-foot">';
    $check('on', __('On', 'tempora-sole'), $row['on']);
    if (!$new) {
        $check('delete', __('Delete when saving', 'tempora-sole'), false);
    }
    echo '</div>';
}

/** Calendario del que sale un día: su paquete y su clase (religioso, cultural…). @return array{0:string,1:string} */
function tempora_event_pack(string $eventId): array
{
    static $map = null;
    if ($map === null) {
        $map = [];
        $packs = tempora_packs();
        foreach ($packs->available() as $pack) {
            $info = $packs->describe($pack, get_locale());
            foreach (array_keys($info['events']) as $id) {
                $map[(string) $id] ??= [$pack, (string) $info['class']];
            }
        }
    }

    return $map[$eventId] ?? ['', ''];
}

/**
 * Avisos que salen a la vez en los próximos doce meses. Solo lo que el visitante ve: carteles y efectos.
 *
 * @param list<array<string, mixed>> $items
 */
function tempora_render_overlaps(array $items, bool $one): void
{
    $list = [];
    $titles = [];
    foreach ($items as $item) {
        $row = $item['row'];
        $shown = in_array($row['what'], \Tempora\Site\ActionConsumer::CONTENT, true);
        if (!$row['on'] || $item['spans'] === [] || in_array($item['status']['state'], ['done', 'error', 'off'], true) || (!$shown && !\Tempora\Site\Agenda::isEffect($row))) {
            continue;
        }
        [$pack, $class] = $row['when'] === '' ? ['', ''] : tempora_event_pack($row['when']);
        $list[] = [
            'id' => $row['id'], 'title' => $item['title'], 'kind' => $shown ? 'show' : 'effect:' . $row['what'], 'pack' => $pack, 'class' => $class,
            'spans' => array_map(static fn ($span): array => [$span->start->getTimestamp(), $span->end->getTimestamp()], $item['spans']),
        ];
        $titles[$row['id']] = [$item['title'] !== '' ? $item['title'] : $item['kind'], $row['when'] === '' ? '' : tempora_event_home($row['when'])[1]];
    }
    $found = \Tempora\Site\Overlaps::find($list);
    if ($found === []) {
        return;
    }
    echo '<div class="notice notice-warning inline tp-overlaps"><p><strong>' . esc_html__('Notices that coincide', 'tempora-sole') . '</strong></p><ul>';
    foreach (array_slice($found, 0, 8) as $pair) {
        $from = tempora_day((new \DateTimeImmutable('@' . $pair['start']))->setTimezone(wp_timezone()));
        $to = tempora_day((new \DateTimeImmutable('@' . $pair['end']))->setTimezone(wp_timezone()));
        /* translators: 1: first notice, 2: second notice, 3: dates */
        $text = sprintf(__('“%1$s” and “%2$s” appear at the same time: %3$s.', 'tempora-sole'), $titles[$pair['a']][0], $titles[$pair['b']][0], $from === $to ? $from : $from . ' – ' . $to);
        if ($pair['same']) {
            $text .= ' ' . __('They look like the same notice: visitors would see it twice. Switch one of them off.', 'tempora-sole');
        } elseif ($pair['traditions']) {
            /* translators: 1 and 2: calendar names, such as “Christianity” and “Islam” */
            $text .= ' ' . sprintf(__('They come from different calendars (%1$s and %2$s): decide which one goes first with their priority, or let them take turns.', 'tempora-sole'), $titles[$pair['a']][1], $titles[$pair['b']][1]);
        }
        echo '<li>' . esc_html($text) . '</li>';
    }
    echo '</ul>';
    if (count($found) > 8) {
        /* translators: %d: number of other coincidences */
        echo '<p>' . esc_html(sprintf(_n('And %d more.', 'And %d more.', count($found) - 8, 'tempora-sole'), count($found) - 8)) . '</p>';
    }
    if (!$one) {
        echo '<p>' . esc_html__('To show only one at a time, switch on “One notice at a time” in Settings.', 'tempora-sole') . '</p>';
    }
    echo '</div>';
}

/** Una línea de la agenda, plegada. */
function tempora_render_item(int $i, array $item, array $agendaErrors, array $events, array $campaigns): void
{
    $bad = isset($agendaErrors[$i]);
    $thumb = \Tempora\Site\Agenda::isEffect($item['row'])
        ? '<canvas class="tp-thumb" data-effect="' . esc_attr($item['row']['what']) . '" aria-hidden="true"></canvas>'
        : '<span class="tp-thumb tp-mock tp-mock-' . esc_attr($item['row']['what']) . '" style="--c:' . esc_attr($item['color']) . '" aria-hidden="true"><i></i></span>';
    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $thumb is built and escaped just above.
    echo '<details class="tp-item"' . ($bad ? ' open' : '') . '><summary>' . $thumb . '<span class="tp-name"><strong>' . esc_html($item['title']) . '</strong><small>'
        . esc_html(implode(' · ', array_unique(array_filter([$item['kind'] === $item['title'] ? '' : $item['kind'], $item['when'], $item['status']['dates'], $item['uses']])))) . '</small></span><span class="tp-state is-' . esc_attr($bad ? 'error' : $item['status']['state']) . '">'
        . esc_html($bad ? __('Needs fixing', 'tempora-sole') : $item['status']['label']) . '</span></summary><div class="tp-body" data-fill="' . esc_attr((string) wp_json_encode((object) \Tempora\Site\Templates::both(array_diff_key($item['tokens'], ['left_id' => ''])))) . '">';
    tempora_render_fields($i, $item['row'], $agendaErrors[$i] ?? [], $events, false, $campaigns);
    echo '</div></details>';
}

/** Nombre, fechas y encendido de una campaña. */
function tempora_render_campaign_fields(array $campaign, array $errors, array $events, bool $new): void
{
    $name = 'tempora_campaigns[' . $campaign['id'] . ']';
    $id = 'tc-' . $campaign['id'];
    echo '<input type="hidden" name="' . esc_attr($name . '[id]') . '" value="' . esc_attr($campaign['id']) . '" />';
    foreach ($errors as $code) {
        echo '<p class="tp-error">' . esc_html(tempora_error_text(['code' => $code, 'item' => ''])) . '</p>';
    }
    echo '<div class="tp-field tp-field-name"><label for="' . esc_attr($id . '-name') . '">' . esc_html__('Name, only for you', 'tempora-sole') . '</label><input type="text" maxlength="60" id="' . esc_attr($id . '-name') . '" name="' . esc_attr($name . '[name]') . '" value="' . esc_attr($campaign['name']) . '" placeholder="' . esc_attr__('Spring launch', 'tempora-sole') . '" /></div>';
    tempora_render_dates($name, $id, $campaign, $events, false);
    echo '<div class="tp-foot"><label class="tp-check"><input type="checkbox" name="' . esc_attr($name . '[on]') . '" value="1"' . checked($campaign['on'], true, false) . ' /> ' . esc_html__('Campaign on', 'tempora-sole') . '</label>';
    if (!$new) {
        echo '<label class="tp-check"><input type="checkbox" name="' . esc_attr($name . '[delete]') . '" value="1" /> ' . esc_html__('Delete the campaign and everything in it', 'tempora-sole') . '</label>';
    } else {
        echo '<p class="tp-help">' . esc_html__('Save it, and you will be able to add things to it.', 'tempora-sole') . '</p>';
    }
    echo '</div>';
}

function tempora_render_campaign(array $entry, array $agendaErrors, array $errors, array $events, array $campaigns, int $next): void
{
    $campaign = $entry['campaign'];
    $bad = $errors !== [] || array_intersect_key($agendaErrors, $entry['items']) !== [];
    /* translators: %d: number of things in the campaign */
    $many = sprintf(_n('%d item', '%d items', count($entry['items']), 'tempora-sole'), count($entry['items']));
    echo '<details class="tp-item tp-campaign" data-camp="' . esc_attr($campaign['id']) . '"' . ($bad ? ' open' : '') . '><summary><span class="tp-thumb tp-stack" aria-hidden="true"><i></i><i></i><i></i></span><span class="tp-name"><strong>' . esc_html($campaign['name']) . '</strong><small>'
        . esc_html(implode(' · ', array_filter([__('Campaign', 'tempora-sole'), $entry['status']['dates'], $many]))) . '</small></span><span class="tp-state is-' . esc_attr($bad ? 'error' : $entry['status']['state']) . '">' . esc_html($bad ? __('Needs fixing', 'tempora-sole') : $entry['status']['label']) . '</span></summary><div class="tp-camp-body">';
    tempora_render_campaign_fields($campaign, $errors, $events, false);

    echo '<div class="tp-order"><h3>' . esc_html__('What happens, in this order', 'tempora-sole') . '</h3>';
    if ($entry['items'] !== []) {
        echo '<a class="button" target="_blank" href="' . esc_url(add_query_arg('tempora_preview', $campaign['id'], home_url('/'))) . '">' . esc_html__('View on the site', 'tempora-sole') . '</a>';
    }
    echo '</div><p class="tp-help">' . esc_html__('Whatever comes after a short effect waits for it to finish, and whatever comes after a pop-up waits for it to be closed. Discounts, coupons, badges and pages apply from the start. “View on the site” shows what you last saved, only to you, even outside its dates.', 'tempora-sole') . '</p>';
    echo '<ol class="tp-pieces">';
    foreach ($entry['items'] as $i => $item) {
        echo '<li>';
        tempora_render_item($i, $item, $agendaErrors, $events, $campaigns);
        echo '<span class="tp-move" hidden><button type="button" data-move="-1" aria-label="' . esc_attr(sprintf(/* translators: %s: item */ __('Move up: %s', 'tempora-sole'), $item['title'])) . '">↑</button><button type="button" data-move="1" aria-label="' . esc_attr(sprintf(/* translators: %s: item */ __('Move down: %s', 'tempora-sole'), $item['title'])) . '">↓</button></span></li>';
    }
    echo '</ol><details class="tp-item tp-new"><summary><span class="tp-plus" aria-hidden="true">+</span><span class="tp-name"><strong>' . esc_html__('Add to this campaign', 'tempora-sole') . '</strong></span></summary><div class="tp-body">';
    tempora_render_fields($next, \Tempora\Site\Agenda::normalize(['on' => '1', 'mode' => 'micro', 'nosale' => '1', 'camp' => $campaign['id'], 'when' => $campaign['when']]), [], $events, true);
    echo '</div></details><p class="tp-help">' . esc_html__('In the texts you can write {discount}, {code}, {orders} (how many the offer is for) and {left}: they are replaced by those of this campaign. {back} is the day after the last one. If the offer sells out, its notices stop appearing.', 'tempora-sole') . '</p></div></details>';
}

function tempora_render_admin_page(): void
{
    if (!current_user_can('manage_options')) {
        return;
    }

    $settings = tempora_get_settings();
    $hemisphere = (string) ($settings['hemisphere'] ?? '');
    $country = (string) ($settings['country'] ?? '');
    $enabled = is_array($settings['packs'] ?? null) ? $settings['packs'] : [];
    $packs = tempora_packs();
    $runtime = tempora_runtime();
    $registry = $runtime->registry($settings);
    $timezone = tempora_resolve_timezone($settings);
    $now = new \DateTimeImmutable('now', new \DateTimeZone($timezone));

    $catalogue = [];
    $events = [];
    $names = [];
    foreach ($packs->available() as $pack) {
        $info = $packs->describe($pack, get_locale(), $hemisphere);
        $catalogue[$info['class']][] = $info;
        if (in_array($pack, $enabled, true)) {
            $events[$info['title']] = $info['events'];
            $names += $info['events'];
        }
    }
    $own = array_diff_key($registry, $names);
    if ($own !== []) {
        $events[__('Custom events', 'tempora-sole')] = array_combine(array_keys($own), array_map('strval', array_keys($own)));
        $names += $events[__('Custom events', 'tempora-sole')];
    }

    // Lo rechazado se vuelve a enseñar para corregirlo, no se pierde.
    $draftKey = 'tempora_draft_' . get_current_user_id();
    $draft = get_transient($draftKey);
    $draft = is_array($draft) ? $draft : [];
    delete_transient($draftKey);
    $field = static fn (string $key): string => (string) ($draft['values'][$key] ?? $settings[$key] ?? '');
    $agendaErrors = $draft['agenda_errors'] ?? [];

    // Doce meses desde el primero de este.
    $from = $now->modify('first day of this month')->setTime(0, 0);
    $to = $from->modify('+12 months');
    $length = $to->getTimestamp() - $from->getTimestamp();
    $place = static fn (int $at): float => round(max(0, min(100, ($at - $from->getTimestamp()) / $length * 100)), 2);

    $items = [];
    $live = 0;
    $titles = tempora_content_names() + tempora_effect_names() + tempora_commerce_names() + tempora_page_names();
    $source = isset($draft['agenda']) ? $draft : $settings;
    $campaigns = \Tempora\Site\Agenda::campaigns($source);
    $plain = \Tempora\Site\Agenda::plain($source);
    $effective = \Tempora\Site\Agenda::rows($source);
    $soldout = tempora_soldout_campaigns($effective);
    foreach ($effective as $i => $row) {
        $rule = \Tempora\Site\Agenda::rule($row, $registry);
        $next = $rule === null ? null : $runtime->next($rule, $timezone, $now);
        $status = tempora_agenda_status($row, $rule, $next, $now);
        $uses = '';
        if (in_array($row['what'], ['coupon', 'discount'], true) && tempora_counts_purchases()) {
            $used = tempora_uses(\Tempora\Site\Agenda::useKey($row, $next?->start));
            $uses = $row['max'] === ''
                /* translators: %d: number of uses */
                ? sprintf(_n('%d purchase', '%d purchases', $used, 'tempora-sole'), $used)
                /* translators: 1: number of uses, 2: limit */
                : sprintf(__('%1$d of %2$d purchases', 'tempora-sole'), $used, (int) $row['max']);
            if ($status['state'] === 'live' && $row['max'] !== '' && $used >= (int) $row['max']) {
                $status = ['state' => 'done', 'label' => __('Sold out', 'tempora-sole')] + $status;
            }
        } elseif ($row['what'] === 'presale' && tempora_counts_purchases()) {
            $reserved = tempora_reserved(\Tempora\Site\Agenda::useKey($row, $next?->start));
            $uses = implode(' · ', array_filter([
                /* translators: %s: release date */
                $next === null ? '' : sprintf(__('Available on %s', 'tempora-sole'), tempora_day($next->end->modify('+1 day'))),
                /* translators: %d: number of units */
                sprintf(_n('%d unit reserved', '%d units reserved', $reserved, 'tempora-sole'), $reserved),
            ]));
        }
        $effect = \Tempora\Site\Agenda::isEffect($row);
        // Los carteles de una oferta agotada ya no salen.
        if ($status['state'] === 'live' && in_array($row['camp'], $soldout, true) && ($effect || in_array($row['what'], \Tempora\Site\ActionConsumer::CONTENT, true))) {
            $status = ['state' => 'done', 'label' => __('Sold out', 'tempora-sole')] + $status;
        }
        $live += $status['state'] === 'live' ? 1 : 0;
        $items[] = [
            'row' => $plain[$i], 'status' => $status, 'tokens' => tempora_tokens($row, $effective, $next?->end), 'kind' => $titles[$row['what']],
            'title' => tempora_fill(tempora_row_title($row), tempora_tokens($row, $effective, $next?->end)), 'uses' => $uses,
            'when' => $row['when'] === '' ? '' : ($names[$row['when']] ?? tempora_event_home($row['when'])[0]),
            'color' => match (true) {
                $effect => '#f2a541',
                \Tempora\Site\Agenda::isCommerce($row) => '#2f9e69',
                \Tempora\Site\Agenda::isPage($row) => '#4a86e8',
                default => $row['color'],
            },
            'spans' => $rule === null || !$row['on'] ? [] : $runtime->between($rule, $timezone, $from, $to),
            'order' => [(int) array_search($status['state'], ['error', 'live', 'next', 'off', 'done'], true), $next === null ? 0 : $next->start->getTimestamp()],
        ];
    }
    // Cada campaña es una sola cosa, con sus líneas dentro y en su orden.
    $entries = [];
    $campErrors = $draft['camp_errors'] ?? [];
    foreach ($items as $i => $item) {
        if (!isset($campaigns[$item['row']['camp']])) {
            $entries[] = ['items' => [$i => $item]] + $item;
        }
    }
    foreach ($campaigns as $campaign) {
        // El código, de la campaña y no de la clave: PHP vuelve número una clave que es todo cifras, y sus líneas no salían.
        $id = $campaign['id'];
        $inside = array_filter($items, static fn (array $item): bool => $item['row']['camp'] === $id);
        $base = \Tempora\Site\Agenda::normalize($campaign + ['text' => $campaign['name']]);
        $rule = \Tempora\Site\Agenda::rule($base, $registry);
        $status = tempora_agenda_status($base, $rule, $rule === null ? null : $runtime->next($rule, $timezone, $now), $now);
        $orders = array_column($inside, 'order');
        sort($orders);
        if ($campaign['on']) {
            $first = array_values(array_filter($inside, static fn (array $item): bool => $item['order'] === ($orders[0] ?? null)))[0] ?? null;
            $status = ($first === null ? ['state' => 'error', 'label' => __('There is nothing in it', 'tempora-sole')] : ['state' => $first['status']['state'], 'label' => $first['status']['label']]) + $status;
        }
        $spans = array_merge(...array_column($inside, 'spans'));
        usort($spans, static fn ($a, $b): int => $a->start <=> $b->start);
        $merged = [];
        foreach ($spans as $span) {
            $last = end($merged);
            if ($last !== false && $span->start->getTimestamp() <= $last->end->getTimestamp() + 1) {
                $merged[key($merged)] = new \Tempora\Resolver\Occurrence($last->start, max($last->end, $span->end), $last->timezone, $last->source);
            } else {
                $merged[] = $span;
            }
        }
        $entries[] = ['campaign' => $campaign, 'items' => $inside, 'title' => $campaign['name'], 'status' => $status, 'spans' => $merged, 'color' => '#e86a92', 'order' => isset($campErrors[$id]) ? [0, 0] : ($orders[0] ?? [0, 0])];
    }
    // Primero lo que pide atención y lo activo; después, por fecha.
    usort($entries, static fn (array $a, array $b): int => $a['order'] <=> $b['order']);

    echo '<div class="wrap tp">';
    echo '<h1 class="screen-reader-text">Tempora</h1><hr class="wp-header-end" />';
    if ($agendaErrors !== [] || $campErrors !== []) {
        echo '<div class="notice notice-error"><p>' . esc_html__('The schedule has not been saved: fix what is marked in red.', 'tempora-sole') . '</p></div>';
    }
    if (isset($draft['hours'])) {
        echo '<div class="notice notice-error"><p>' . esc_html__('The opening hours have not been saved: fix what is marked in red in their tab.', 'tempora-sole') . '</p></div>';
    }
    foreach ($draft['errors'] ?? [] as $error) {
        echo '<div class="notice notice-error"><p>' . esc_html(tempora_error_text($error)) . '</p></div>';
    }
    // phpcs:disable WordPress.Security.NonceVerification.Recommended -- They only choose which message is shown.
    if (isset($_GET['saved']) && $draft === []) {
        echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('Saved.', 'tempora-sole') . '</p></div>';
    }
    if (isset($_GET['added'])) {
        $added = max(1, (int) $_GET['added']);
        /* translators: %d: number of agenda items */
        echo '<div class="notice notice-success is-dismissible"><p>' . esc_html(sprintf(_n('%d item added to your schedule.', '%d items added to your schedule.', $added, 'tempora-sole'), $added)) . '</p></div>';
    }
    $freedKey = 'tempora_freed_' . get_current_user_id();
    foreach ((array) (get_transient($freedKey) ?: []) as $freed) {
        /* translators: %s: page title */
        echo '<div class="notice notice-warning"><p>' . esc_html(sprintf(__('“%s” no longer depends on Tempora: everyone can see it now. If you do not want that, switch it to draft.', 'tempora-sole'), get_the_title((int) $freed))) . ' <a href="' . esc_url((string) get_edit_post_link((int) $freed)) . '">' . esc_html__('Edit the page', 'tempora-sole') . '</a></p></div>';
    }
    delete_transient($freedKey);
    if (isset($_GET['cut'])) {
        echo '<div class="notice notice-error"><p>' . esc_html__('Nothing has been saved: your server does not accept such a large form. Ask your host to raise “max_input_vars”, or delete from the schedule what has already ended.', 'tempora-sole') . '</p></div>';
    }
    // phpcs:enable
    $unknown = \Tempora\Site\SettingsValidator::unknownEvents((string) ($settings['bindings_json'] ?? ''), array_map('strval', array_keys($registry)));
    foreach ($unknown as $eventId) {
        /* translators: %s: event name */
        echo '<div class="notice notice-warning"><p>' . esc_html(sprintf(__('The link with “%s” will do nothing: that event does not exist or its calendar is not ticked.', 'tempora-sole'), $eventId)) . '</p></div>';
    }

    // La web en obras tiene su pestaña; mientras esté cerrada, se avisa aquí arriba.
    $works = tempora_has_pages() ? tempora_site() : null;
    if ($works !== null && $works['on']) {
        echo '<p class="tp-site-alert"><strong>' . esc_html($works['scope'] === 'all' ? __('Your site is under construction', 'tempora-sole') : __('Some of your pages are under construction', 'tempora-sole')) . '</strong> '
            . esc_html__('Visitors cannot see it.', 'tempora-sole') . ' <a href="#works" data-tab="works">' . esc_html__('Open it or change it', 'tempora-sole') . '</a></p>';
    }

    // Cabecera: el año a la vista.
    echo '<header class="tp-year"><div class="tp-year-head"><p class="tp-brand"><img class="tp-logo" src="' . esc_url(tempora_asset('logo.png')) . '" alt="" width="56" height="56" />Tempora SOLΞ</p><p class="tp-today">' . esc_html(tempora_date($now, 'today')) . '<br /><strong>'
        /* translators: %d: number of active items */
        . esc_html($live === 0 ? __('Nothing is active today', 'tempora-sole') : sprintf(_n('%d thing active now', '%d things active now', $live, 'tempora-sole'), $live)) . '</strong></p></div>';
    echo '<div class="tp-strip"><div class="tp-months" aria-hidden="true">';
    for ($m = $from; $m < $to; $m = $m->modify('+1 month')) {
        echo '<span style="width:' . esc_attr((string) round((int) $m->format('t') * 86400 / $length * 100, 2)) . '%">' . esc_html(tempora_date($m, $m->format('n') === '1' ? 'M Y' : 'M')) . '</span>';
    }
    echo '</div><div class="tp-lanes">';
    $empty = true;
    foreach ($entries as $item) {
        if ($item['spans'] === []) {
            continue;
        }
        $empty = false;
        echo '<div class="tp-lane">';
        foreach ($item['spans'] as $span) {
            $left = $place($span->start->getTimestamp());
            $width = max(0.6, $place($span->end->getTimestamp()) - $left);
            $dates = tempora_date($span->start, 'short') . ' – ' . tempora_date($span->end, 'short');
            echo '<span class="tp-bar' . ($left + $width > 70 ? ' is-right' : '') . '" style="left:' . esc_attr((string) $left) . '%;width:' . esc_attr((string) $width) . '%;--c:' . esc_attr($item['color']) . '" title="' . esc_attr($item['title'] . ', ' . $dates) . '"><em>' . esc_html($item['title']) . '</em></span>';
        }
        echo '</div>';
    }
    if ($empty) {
        echo '<p class="tp-empty">' . esc_html__('Your year will appear here. Add something to the schedule and you will see it on its date.', 'tempora-sole') . '</p>';
    }
    echo '<div class="tp-days">';
    foreach ($registry as $eventId => $rule) {
        foreach ($runtime->between($rule, $timezone, $from, $to) as $span) {
            $label = ($names[$eventId] ?? (string) $eventId) . ', ' . tempora_date($span->start, 'short');
            echo '<i style="left:' . esc_attr((string) $place($span->start->getTimestamp())) . '%" title="' . esc_attr($label) . '"></i>';
        }
    }
    echo '</div><span class="tp-now" style="left:' . esc_attr((string) $place($now->getTimestamp())) . '%"></span></div></div></header>';

    echo '<nav class="tp-tabs" role="tablist" aria-label="Tempora">';
    $tabs = ['agenda' => __('Schedule', 'tempora-sole'), 'hours' => __('Opening hours', 'tempora-sole'), 'calendars' => __('Calendars', 'tempora-sole')]
        + ($works !== null ? ['works' => __('Under construction', 'tempora-sole')] : [])
        + ['settings' => __('Settings', 'tempora-sole')];
    foreach ($tabs as $tab => $text) {
        echo '<button type="button" role="tab" id="tp-tab-' . esc_attr($tab) . '" aria-controls="tp-' . esc_attr($tab) . '" aria-selected="false">' . esc_html($text);
        if ($tab === 'calendars' && $enabled !== []) {
            echo ' <span class="tp-badge">' . count($enabled) . '</span>';
        }
        if ($tab === 'works' && $works['on']) {
            echo ' <span class="tp-badge is-on">' . esc_html__('closed', 'tempora-sole') . '</span>';
        }
        echo '</button>';
    }
    echo '</nav>';

    echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
    wp_nonce_field('tempora_save_settings', 'tempora_nonce');
    echo '<input type="hidden" name="action" value="tempora_save_settings" />';

    // Agenda.
    echo '<section class="tp-panel" id="tp-agenda" role="tabpanel" aria-labelledby="tp-tab-agenda">';
    tempora_render_overlaps($items, !empty($settings['one']));
    $coming = tempora_coming($settings, $now);
    if ($coming !== []) {
        echo '<div class="tp-coming"><p class="tp-label">' . esc_html__('What is coming', 'tempora-sole') . '</p>';
        tempora_render_coming($coming, true);
        echo '</div>';
    }
    echo '<div class="tp-start"><p><strong>' . esc_html($items === [] ? __('Start with the assistant', 'tempora-sole') : __('Add dates with the assistant', 'tempora-sole')) . '</strong>' . esc_html__('Templates ready for Christmas, Black Friday, changes of season, vacations and more.', 'tempora-sole') . '</p><a href="' . esc_url(tempora_wizard_url()) . '">' . esc_html__('Open the assistant', 'tempora-sole') . '</a></div>';
    foreach ($entries as $entry) {
        if (isset($entry['campaign'])) {
            tempora_render_campaign($entry, $agendaErrors, $campErrors[$entry['campaign']['id']] ?? [], $events, $campaigns, count($items) + 1 + (int) array_search($entry['campaign']['id'], array_column($campaigns, 'id'), true));
            continue;
        }
        tempora_render_item((int) array_key_first($entry['items']), $entry, $agendaErrors, $events, $campaigns);
    }
    echo '<details class="tp-item tp-new"><summary><span class="tp-plus" aria-hidden="true">+</span><span class="tp-name"><strong>' . esc_html__('Add to the schedule', 'tempora-sole') . '</strong><small>' . esc_html(tempora_has_shop() ? (tempora_counts_purchases() ? __('A notice, a countdown, a pop-up, an effect, a page, a discount, a coupon, a badge or a pre-order', 'tempora-sole') : __('A notice, a countdown, a pop-up, an effect or a discount', 'tempora-sole')) : (tempora_has_pages() ? __('A notice, a countdown, a pop-up, an effect or a page', 'tempora-sole') : __('A notice, a countdown, a pop-up or an effect', 'tempora-sole'))) . '</small></span></summary><div class="tp-body">';
    tempora_render_fields(count($items), \Tempora\Site\Agenda::normalize(['on' => '1', 'mode' => 'micro', 'nosale' => '1']), [], $events, true);
    echo '</div></details>';
    $blank = \Tempora\Site\Agenda::campaign(['on' => '1']);
    echo '<details class="tp-item tp-new tp-campaign" data-camp="' . esc_attr($blank['id']) . '"><summary><span class="tp-plus" aria-hidden="true">+</span><span class="tp-name"><strong>' . esc_html__('New campaign', 'tempora-sole') . '</strong><small>' . esc_html__('Several things with the same dates that appear in order: confetti, then the pop-up, then a bar', 'tempora-sole') . '</small></span></summary><div class="tp-camp-body">';
    tempora_render_campaign_fields($blank, [], $events, true);
    echo '</div></details></section>';

    // Horario.
    echo '<section class="tp-panel" id="tp-hours" role="tabpanel" aria-labelledby="tp-tab-hours">';
    tempora_render_hours_tab($draft['hours'] ?? tempora_hours($settings), $draft['hours_errors'] ?? [], $settings, isset($draft['hours']));
    echo '</section>';

    // Calendarios.
    echo '<section class="tp-panel" id="tp-calendars" role="tabpanel" aria-labelledby="tp-tab-calendars"><p class="tp-lead">' . esc_html__('Tick the ones that represent your audience. None is switched on by itself, and ticking one puts nothing on the site: it only lets you pick its days in the schedule.', 'tempora-sole') . '</p>';
    $suggested = tempora_suggested_pack($settings);
    foreach (tempora_class_names() as $class => $className) {
        if (!isset($catalogue[$class])) {
            continue;
        }
        echo '<h2>' . esc_html($className) . '</h2><div class="tp-cards">';
        foreach ($catalogue[$class] as $info) {
            $on = in_array($info['id'], $enabled, true);
            $dates = [];
            foreach ($packs->load($info['id']) as $eventId => $rule) {
                $next = $runtime->next($rule, $timezone, $now);
                if ($next !== null) {
                    $dates[] = [$next->start->getTimestamp(), $info['events'][$eventId], $next];
                }
            }
            sort($dates);
            echo '<div class="tp-card"><label class="tp-card-head"><input type="checkbox" name="tempora_packs[]" value="' . esc_attr($info['id']) . '"' . checked($on, true, false) . ' /><span><strong>' . esc_html($info['title']) . '</strong>';
            if ($info['id'] === $suggested && !$on) {
                echo '<em>' . esc_html__('Suggested for your country or language', 'tempora-sole') . '</em>';
            }
            if ($dates !== []) {
                [, $text, $first] = $dates[0];
                echo '<small>' . esc_html($first->contains($now)
                    /* translators: 1: event name, 2: end date */
                    ? sprintf(__('Now: %1$s, until %2$s', 'tempora-sole'), $text, tempora_date($first->end, 'short'))
                    /* translators: 1: event name, 2: date */
                    : sprintf(__('Next: %1$s, %2$s', 'tempora-sole'), $text, tempora_date($first->start, 'short'))) . '</small>';
            }
            /* translators: %d: number of dates */
            echo '</span></label><details><summary>' . esc_html(sprintf(_n('See %d date', 'See %d dates', count($dates), 'tempora-sole'), count($dates))) . '</summary><ul>';
            foreach ($dates as [, $text, $o]) {
                $a = tempora_date($o->start);
                $b = tempora_date($o->end);
                echo '<li><span>' . esc_html($text) . '</span><span>' . esc_html($a === $b ? $a : tempora_date($o->start, 'short') . ' – ' . $b) . '</span></li>';
            }
            echo '</ul>' . ($info['note'] !== '' ? '<p class="tp-help">' . esc_html($info['note']) . '</p>' : '') . '</details></div>';
        }
        echo '</div>';
    }
    echo '</section>';

    // Ajustes.
    echo '<section class="tp-panel" id="tp-settings" role="tabpanel" aria-labelledby="tp-tab-settings"><div class="tp-box"><div class="tp-grid">';
    echo '<div class="tp-field"><label for="tempora_timezone">' . esc_html__('Time zone', 'tempora-sole') . '</label><input type="text" id="tempora_timezone" name="tempora_timezone" list="tp-zones" value="' . esc_attr($field('timezone')) . '" placeholder="' . esc_attr(wp_timezone_string()) . '" /><datalist id="tp-zones">';
    foreach (\DateTimeZone::listIdentifiers() as $zone) {
        echo '<option value="' . esc_attr($zone) . '"></option>';
    }
    echo '</datalist><p class="tp-help">' . esc_html__('If empty, the one of your site is used.', 'tempora-sole') . '</p></div>';
    $selects = [
        'hemisphere' => [__('Hemisphere', 'tempora-sole'), $hemisphere, ['' => __('Not set', 'tempora-sole'), 'north' => __('Northern', 'tempora-sole'), 'south' => __('Southern', 'tempora-sole')], __('It names the seasons.', 'tempora-sole')],
        'country' => [__('Country', 'tempora-sole'), $country, ['' => __('Not set', 'tempora-sole')] + tempora_countries(), __('Only used to suggest a calendar.', 'tempora-sole')],
        'liturgy' => [__('Catholic calendar', 'tempora-sole'), (string) ($settings['liturgy'] ?? 'general'), tempora_liturgy_regions(), __('The liturgical calendars follow it: the saints and feasts of your country and diocese.', 'tempora-sole')],
    ];
    foreach ($selects as $key => [$text, $current, $options, $help]) {
        echo '<div class="tp-field"><label for="tempora_' . esc_attr($key) . '">' . esc_html($text) . '</label><select id="tempora_' . esc_attr($key) . '" name="tempora_' . esc_attr($key) . '">';
        foreach ($options as $value => $option) {
            echo '<option value="' . esc_attr($value) . '"' . selected($current, $value, false) . '>' . esc_html($option) . '</option>';
        }
        echo '</select><p class="tp-help">' . esc_html($help) . '</p></div>';
    }
    echo '</div></div>';

    echo '<div class="tp-box"><label class="tp-check"><input type="checkbox" name="tempora_egg" value="1"' . checked(!empty($settings['egg']), true, false) . ' /> ' . esc_html__('Hide a little surprise in the countdowns', 'tempora-sole') . '</label><p class="tp-help">' . esc_html__('Whoever clicks a countdown three times in a row gets a visit from another time. It lasts a few seconds, appears once per visit and changes nothing. And if a countdown ends with the year, its last twelve seconds bring the twelve grapes.', 'tempora-sole') . '</p><p><button type="button" class="button tp-egg" data-egg="' . esc_attr((string) wp_json_encode(tempora_egg())) . '">' . esc_html__('See it now', 'tempora-sole') . '</button></p></div>';

    echo '<div class="tp-box"><label class="tp-check"><input type="checkbox" name="tempora_one" value="1"' . checked(!empty($settings['one']), true, false) . ' /> ' . esc_html__('One notice at a time', 'tempora-sole') . '</label><p class="tp-help">' . esc_html__('When several notices fall on the same days, the site shows only one: the one with the highest priority, and if they are equal, one each visit. When it is closed, the next one appears on the following page. Two identical effects at the same time, such as two fireworks, always play only once.', 'tempora-sole') . '</p></div>';

    echo '<div class="tp-box"><label class="tp-check"><input type="checkbox" name="tempora_voice" value="1"' . checked(!empty($settings['voice']), true, false) . ' /> ' . esc_html__('Let the site make remarks', 'tempora-sole') . '</label><p class="tp-help">' . esc_html__('After 20 seconds, the site says one short sentence with a bit of irony about itself, depending on the time of day: it never gets a day off. Whoever stays gets another after 5 minutes, 45 minutes and two hours. Each one once per visit, never in the cart or at checkout, and none after sending a form or adding to the cart. Every remark has a “Do not disturb” button.', 'tempora-sole') . '</p>';
    echo '<div class="tp-field"><label for="tempora_words">' . esc_html__('With whose words', 'tempora-sole') . '</label><select id="tempora_words" name="tempora_words">';
    foreach (tempora_voices() as $value => $label) {
        echo '<option value="' . esc_attr($value) . '"' . selected(tempora_voice(), $value, false) . '>' . esc_html($label) . '</option>';
    }
    echo '</select><p class="tp-help">' . esc_html__('With the saints and Doctors of the Church, the remarks are true quotations with their author (Saint Augustine, Saint Teresa of Avila, Saint Francis of Assisi…), and the first one says what the Church celebrates that day, following the Catholic calendar. The “page not found” also uses them, if you leave its own sentence empty.', 'tempora-sole') . '</p></div></div>';
    if (tempora_counts_purchases()) {
        echo '<div class="tp-box"><label class="tp-check"><input type="checkbox" name="tempora_patience" value="1"' . checked(!empty($settings['patience']), true, false) . ' /> ' . esc_html__('A touch of humour on product pages', 'tempora-sole') . '</label><p class="tp-help">' . esc_html__('Whoever has been looking at a price for a while gets a short remark: at 45 seconds, at 5 minutes and at 45 minutes, each once per visit. It says how many are left only if your shop already shows it. After an order, a thank-you.', 'tempora-sole') . '</p></div>';
    }

    if (tempora_has_pages()) {
        tempora_lost_box();
    }

    echo '<div class="tp-box"><label class="tp-check"><input type="checkbox" name="tempora_wipe" value="1"' . checked(!empty($settings['wipe']), true, false) . ' /> ' . esc_html__('Delete everything from Tempora when the plugin is deleted', 'tempora-sole') . '</label><p class="tp-help">' . esc_html__('If it is not ticked, your schedule is kept in case you come back. Past orders are never touched.', 'tempora-sole') . '</p></div>';

    $advanced = $unknown !== [] || isset($draft['values']['events_json']) || isset($draft['values']['bindings_json']);
    echo '<details class="tp-box tp-advanced"' . ($advanced ? ' open' : '') . '><summary>' . esc_html__('For developers: events and links in JSON', 'tempora-sole') . '</summary>';
    echo '<div class="tp-field"><label for="tempora_events">' . esc_html__('Custom events', 'tempora-sole') . '</label><textarea id="tempora_events" name="tempora_events" rows="4">' . esc_textarea($field('events_json')) . '</textarea><p class="tp-help"><code>{"anniversary": {"type": "fixed", "month": 6, "day": 24}}</code></p></div>';
    echo '<div class="tp-field"><label for="tempora_bindings">' . esc_html__('Links event -> action', 'tempora-sole') . '</label><textarea id="tempora_bindings" name="tempora_bindings" rows="4">' . esc_textarea($field('bindings_json')) . '</textarea><p class="tp-help"><code>[{"event_id": "anniversary", "action": "effect.snow", "mode": "persistent", "duration_ms": 0}]</code></p></div>';
    if ($names !== []) {
        echo '<p class="tp-label">event_id</p><p class="tp-ids">';
        foreach ($names as $eventId => $text) {
            echo '<code title="' . esc_attr($text) . '">' . esc_html((string) $eventId) . '</code> ';
        }
        echo '</p>';
    }
    echo '</details></section>';

    echo '<div class="tp-save"><button class="button button-primary button-hero">' . esc_html__('Save', 'tempora-sole') . '</button></div><input type="hidden" name="tempora_end" value="1" /></form>';
    // Fuera del formulario de la agenda: tiene el suyo y no guarda nada más.
    if ($works !== null) {
        echo '<section class="tp-panel" id="tp-works" role="tabpanel" aria-labelledby="tp-tab-works"><p class="tp-lead">' . esc_html__('A page that says you are working on the site, for the whole site or only some pages. You and whoever writes on the site keep seeing everything.', 'tempora-sole') . '</p>';
        tempora_site_box();
        echo '</section>';
    }
    tempora_render_foot();
    echo '</div>';
}

/** @return array<string, string> */
function tempora_limit_names(): array
{
    return ['max' => __('Purchase limit', 'tempora-sole'), 'each' => __('Limit per customer', 'tempora-sole')];
}

/** Firma del plugin, al pie de sus pantallas. En la web del cliente no sale. */
function tempora_render_foot(): void
{
    echo '<p class="tp-sign">Tempora <span aria-hidden="true">SOLΞ</span><span class="screen-reader-text">SOLE</span> ' . esc_html(TEMPORA_VERSION) . ' · Made in Menorca. · <a href="https://www.gnu.org/licenses/gpl-2.0.html" target="_blank" rel="noopener">' . esc_html__('Open source (GPL)', 'tempora-sole') . '</a></p>';
}

/** País informado o, si falta, el del idioma del sitio. Solo sugiere: no marca casillas. */
function tempora_suggested_pack(array $settings): string
{
    $country = (string) ($settings['country'] ?? '');
    if ($country === '') {
        $country = substr(get_locale(), 3, 2);
    }

    return ['ES' => 'civic-es', 'MX' => 'civic-mx', 'FR' => 'civic-fr', 'DE' => 'civic-de', 'US' => 'civic-us', 'CN' => 'civic-cn', 'JP' => 'civic-jp'][$country] ?? '';
}

/** @param array{code:string,item:string} $error */
function tempora_error_text(array $error): string
{
    return match ($error['code']) {
        'timezone_invalid' => __('That time zone does not exist. Example: Europe/Madrid. It has not been changed.', 'tempora-sole'),
        'json_invalid' => __('The text is not valid JSON: check commas, quotes and braces. It has not been saved.', 'tempora-sole'),
        /* translators: %s: event name */
        'event_invalid' => sprintf(__('The event “%s” has no possible date. The custom events have not been saved.', 'tempora-sole'), $error['item']),
        /* translators: %s: link position */
        'binding_invalid' => sprintf(__('The link “%s” is incomplete: it needs event_id, action, mode and duration_ms. The links have not been saved.', 'tempora-sole'), $error['item']),
        'agenda_dates' => __('Set a “from” date and a “to” date, or choose a date from the calendar.', 'tempora-sole'),
        'agenda_order' => __('The “to” date is earlier than the “from” date.', 'tempora-sole'),
        'agenda_long' => __('It cannot last a year or more.', 'tempora-sole'),
        'agenda_text' => __('Write the text of the notice.', 'tempora-sole'),
        'agenda_amount' => __('Write how much is taken off: a number greater than 0 and, for percentages, up to 90.', 'tempora-sole'),
        'agenda_tag' => __('Write the text of the badge.', 'tempora-sole'),
        'agenda_products' => __('Choose the products or categories.', 'tempora-sole'),
        'agenda_code' => __('The coupon code must have 3 to 30 letters, numbers or hyphens, with no spaces.', 'tempora-sole'),
        'hours_empty' => __('Set the hours of at least one day before showing them on the site.', 'tempora-sole'),
        'hours_half' => __('A time is missing: set when you open and when you close.', 'tempora-sole'),
        'hours_overlap' => __('The second shift has to start after the first one has ended, and the first one cannot go past midnight.', 'tempora-sole'),
        'hours_date' => __('Set the day for those hours.', 'tempora-sole'),
        'hours_whatsapp' => __('Write the number with its country code. Example: +34 600 000 000.', 'tempora-sole'),
        'hours_mail' => __('That email address does not look right.', 'tempora-sole'),
        'hours_url' => __('The address must start with https:// or /.', 'tempora-sole'),
        'campaign_name' => __('Give the campaign a name.', 'tempora-sole'),
        'agenda_tokens' => __('The text uses something in braces that this campaign does not have. {discount} needs a discount or a coupon; {code}, a coupon; {orders} and {left}, one with a purchase limit.', 'tempora-sole'),
        'agenda_code_used' => __('You already have a WooCommerce coupon with that code. Use another one.', 'tempora-sole'),
        'agenda_page' => __('Choose the page that opens and closes.', 'tempora-sole'),
        'agenda_page_fixed' => __('That page cannot be closed: it is the home page, the blog page, the privacy page or a shop page. Choose another one.', 'tempora-sole'),
        'agenda_goto' => __('Write the address where people who visit before or after should go. It must start with https:// or /.', 'tempora-sole'),
        'agenda_goto_same' => __('You cannot send people to the same page that is closed. Use another address.', 'tempora-sole'),
        'agenda_url' => __('The link must start with https:// or /.', 'tempora-sole'),
        default => __('Something could not be saved.', 'tempora-sole'),
    };
}

/** PHP corta en silencio los formularios con demasiados campos: si falta el último, no se guarda nada. */
function tempora_require_whole_form(): void
{
    if (!isset($_POST['tempora_end'])) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Both callers check it right before.
        wp_safe_redirect(admin_url('admin.php?page=tempora&cut=1'));
        exit;
    }
}

add_action('admin_post_tempora_save_settings', static function (): void {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('You are not allowed to do this.', 'tempora-sole'));
    }

    check_admin_referer('tempora_save_settings', 'tempora_nonce');
    tempora_require_whole_form();

    $post = static fn (string $key): string => is_string($_POST[$key] ?? null)
        ? sanitize_textarea_field(wp_unslash($_POST[$key]))
        : '';

    $settings = tempora_get_settings();
    $settings['hemisphere'] = in_array($post('tempora_hemisphere'), ['north', 'south'], true) ? $post('tempora_hemisphere') : '';
    $settings['country'] = isset(tempora_countries()[$post('tempora_country')]) ? $post('tempora_country') : '';
    $settings['liturgy'] = isset(tempora_liturgy_regions()[$post('tempora_liturgy')]) ? $post('tempora_liturgy') : 'general';
    $settings['wipe'] = $post('tempora_wipe') === '1';
    $settings['egg'] = $post('tempora_egg') === '1';
    $settings['voice'] = $post('tempora_voice') === '1';
    $settings['words'] = isset(tempora_voices()[$post('tempora_words')]) ? $post('tempora_words') : '';
    $settings['one'] = $post('tempora_one') === '1';
    if (tempora_has_pages()) {
        $settings['lost'] = tempora_lost_from_post();
    }
    if (tempora_counts_purchases()) {
        $settings['patience'] = $post('tempora_patience') === '1';
    }
    $settings['packs'] = array_values(array_intersect(
        tempora_packs()->available(),
        array_map(sanitize_key(...), array_filter((array) wp_unslash($_POST['tempora_packs'] ?? []), 'is_string')) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Cleaned here, and compared with the list of calendars.
    ));

    $timezone = trim($post('tempora_timezone'));
    $timezoneOk = $timezone === '' || tempora_valid_timezone($timezone);
    $checks = [
        'timezone' => [$timezone, $timezoneOk ? [] : [['code' => 'timezone_invalid', 'item' => '']]],
        'events_json' => [$post('tempora_events'), \Tempora\Site\SettingsValidator::events($post('tempora_events'))],
        'bindings_json' => [$post('tempora_bindings'), \Tempora\Site\SettingsValidator::bindings($post('tempora_bindings'))],
    ];

    $campaigns = [];
    $campErrors = [];
    $gone = [];
    // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each field is cleaned below.
    foreach ((array) wp_unslash($_POST['tempora_campaigns'] ?? []) as $raw) {
        if (!is_array($raw)) {
            continue;
        }
        $campaign = \Tempora\Site\Agenda::campaign(array_map(static fn (mixed $v): string => is_string($v) ? sanitize_text_field($v) : '', $raw));
        if (!empty($raw['delete'])) {
            $gone[] = $campaign['id'];
        } elseif ($campaign['name'] . $campaign['when'] . $campaign['from'] . $campaign['to'] !== '') {
            $campaign['name'] = wp_html_excerpt($campaign['name'], 60);
            $campaigns[$campaign['id']] = $campaign;
            $errors = [...($campaign['name'] === '' ? ['campaign_name'] : []), ...\Tempora\Site\Agenda::dateErrors($campaign)];
            if ($errors !== []) {
                $campErrors[$campaign['id']] = $errors;
            }
        }
    }

    $rows = [];
    $rowErrors = [];
    // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each field is cleaned below.
    foreach ((array) wp_unslash($_POST['tempora_agenda'] ?? []) as $raw) {
        // Sin «what» es el hueco para añadir a una campaña, sin usar.
        if (!is_array($raw) || !empty($raw['delete']) || !isset($raw['what']) || in_array($raw['camp'] ?? '', $gone, true)) {
            continue;
        }
        $row = \Tempora\Site\Agenda::normalize(array_map(
            static fn (mixed $v): string|array => is_string($v) ? sanitize_text_field($v) : (is_array($v) ? array_map(absint(...), array_filter($v, 'is_scalar')) : ''),
            $raw
        ));
        $row['url'] = tempora_clean_url($raw['url'] ?? null);
        $row['goto'] = tempora_clean_url($raw['goto'] ?? null);
        $row['langs'] = \Tempora\Site\Agenda::langs(is_array($raw['langs'] ?? null) ? array_map(sanitize_key(...), array_filter($raw['langs'], 'is_string')) : []);
        if (!isset($campaigns[$row['camp']])) {
            $row['camp'] = '';
        } else {
            // Al entrar en una campaña toma sus fechas; si sale, se queda con ellas.
            $row['own'] = $row['own'] && $row['camp'] === ($raw['was'] ?? '');
            $row = \Tempora\Site\Agenda::follow($row, $campaigns[$row['camp']]);
        }
        if ($row['camp'] === '' && \Tempora\Site\Agenda::isBlank($row)) {
            continue;
        }
        $row['text'] = wp_html_excerpt($row['text'], 200);
        $row['link'] = wp_html_excerpt($row['link'], 40);
        $row['detail'] = wp_html_excerpt($row['detail'], 400);
        $row['tag'] = wp_html_excerpt($row['tag'], 20);
        $row['soon'] = wp_html_excerpt($row['soon'], 200);
        $row['ended'] = wp_html_excerpt($row['ended'], 200);
        // Si la campaña no tiene fechas, se dice una vez, en la campaña.
        $errors = array_values(array_diff(tempora_row_errors($row), $row['own'] ? [] : ($campErrors[$row['camp']] ?? [])));
        if ($errors !== []) {
            $rowErrors[count($rows)] = $errors;
        }
        $rows[] = $row;
    }

    foreach (tempora_token_errors($rows) as $i) {
        $rowErrors[$i][] = 'agenda_tokens';
    }

    // Lo que falla conserva el valor anterior; lo demás se guarda.
    $draft = ['errors' => [], 'values' => []];
    foreach ($checks as $key => [$value, $errors]) {
        if ($errors === []) {
            $settings[$key] = $value;
        } else {
            array_push($draft['errors'], ...$errors);
            $draft['values'][$key] = $value;
        }
    }

    $hours = tempora_hours_from_post();
    $hoursErrors = \Tempora\Site\Hours::errors($hours);
    if ($hoursErrors === []) {
        $settings['hours'] = $hours;
    } else {
        $draft['hours'] = $hours;
        $draft['hours_errors'] = $hoursErrors;
    }

    if ($rowErrors === [] && $campErrors === []) {
        $saved = ['agenda' => $rows, 'campaigns' => array_values($campaigns)];
        // Una página que deja de estar en la agenda vuelve a verse: se avisa.
        $pages = static fn (array $list): array => array_column(array_filter($list, static fn (array $row): bool => $row['on'] && \Tempora\Site\Agenda::isPage($row)), 'page');
        $freed = array_filter(
            array_unique(array_diff($pages(\Tempora\Site\Agenda::rows($settings)), $pages(\Tempora\Site\Agenda::rows($saved)))),
            static fn (int $page): bool => get_post_status($page) === 'publish'
        );
        if ($freed !== []) {
            set_transient('tempora_freed_' . get_current_user_id(), array_values($freed), 5 * MINUTE_IN_SECONDS);
        }
        $settings = $saved + $settings;
    } else {
        $draft['agenda'] = $rows;
        $draft['campaigns'] = array_values($campaigns);
        $draft['camp_errors'] = $campErrors;
        $draft['agenda_errors'] = $rowErrors;
    }

    update_option('tempora_settings', $settings);
    tempora_purge_page_cache();
    if ($draft['errors'] !== [] || $rowErrors !== [] || $campErrors !== [] || $hoursErrors !== []) {
        set_transient('tempora_draft_' . get_current_user_id(), $draft, 5 * MINUTE_IN_SECONDS);
    }

    wp_safe_redirect(admin_url('admin.php?page=tempora&saved=1'));
    exit;
});
