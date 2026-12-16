<?php

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

add_action('admin_menu', static function (): void {
    add_menu_page(
        'Tempora',
        'Tempora',
        'manage_options',
        'tempora',
        'tempora_render_admin_page',
        'dashicons-clock',
        58
    );
});

/** País informado o, si falta, el del idioma del sitio. Solo sugiere: no marca casillas. */
function tempora_suggested_pack(array $settings): string
{
    $country = (string) ($settings['country'] ?? '');
    if ($country === '') {
        $country = substr(get_locale(), 3, 2);
    }

    return ['ES' => 'civic-es', 'MX' => 'civic-mx'][$country] ?? '';
}

/** @param array{code:string,item:string} $error */
function tempora_error_text(array $error): string
{
    return match ($error['code']) {
        'timezone_invalid' => __('La zona horaria no existe. Ejemplo: Europe/Madrid. No se ha cambiado.', 'tempora'),
        'json_invalid' => __('El texto no es JSON válido: revisa comas, comillas y llaves. No se ha guardado.', 'tempora'),
        /* translators: %s: event name */
        'event_invalid' => sprintf(__('El evento «%s» no tiene una fecha posible. No se han guardado los eventos propios.', 'tempora'), $error['item']),
        /* translators: %s: link position */
        'binding_invalid' => sprintf(__('El enlace «%s» está incompleto: necesita event_id, action, mode y duration_ms. No se han guardado los enlaces.', 'tempora'), $error['item']),
        'agenda_dates' => __('Pon una fecha «desde» y otra «hasta», o elige una fecha del calendario.', 'tempora'),
        'agenda_order' => __('La fecha «hasta» es anterior a «desde».', 'tempora'),
        'agenda_long' => __('No puede durar un año o más.', 'tempora'),
        'agenda_text' => __('Escribe el texto del aviso.', 'tempora'),
        'agenda_url' => __('El enlace debe empezar por https:// o por /.', 'tempora'),
        default => __('Hay un dato que no se ha podido guardar.', 'tempora'),
    };
}

/** Estado de una línea de la agenda, en una frase. */
function tempora_agenda_status(
    array $row,
    \Tempora\Adapters\WordPress\SiteRuntime $runtime,
    array $registry,
    string $timezone,
    \DateTimeImmutable $now
): string {
    if (!$row['on']) {
        return __('Apagado.', 'tempora');
    }

    $rule = \Tempora\Adapters\WordPress\Agenda::rule($row, $registry);
    if ($rule === null) {
        return __('No hará nada: marca abajo el paquete que tiene esa fecha.', 'tempora');
    }

    $next = $runtime->next($rule, $timezone, $now);
    if ($next === null) {
        return __('Ya ha terminado.', 'tempora');
    }

    $date = static fn (\DateTimeImmutable $d): string => (string) wp_date((string) get_option('date_format'), $d->getTimestamp(), new \DateTimeZone($timezone));

    if (!$next->contains($now) && $date($next->start) === $date($next->end)) {
        /* translators: %s: date */
        return sprintf(__('Programado: el %s.', 'tempora'), $date($next->start));
    }

    return $next->contains($now)
        /* translators: %s: end date */
        ? sprintf(__('Activo ahora, hasta el %s incluido.', 'tempora'), $date($next->end))
        /* translators: 1: start date, 2: end date */
        : sprintf(__('Programado: del %1$s al %2$s.', 'tempora'), $date($next->start), $date($next->end));
}

/**
 * @param list<array<string, mixed>> $rows
 * @param array<int, list<string>> $errors por posición
 * @param array<string, string> $events event_id => nombre
 */
function tempora_render_agenda(array $rows, array $errors, array $events, callable $status): void
{
    echo '<h2>' . esc_html__('Agenda', 'tempora') . '</h2>';
    echo '<p>' . esc_html__('Qué pasa en la web y en qué fechas. Para añadir otro, rellena el último recuadro y guarda.', 'tempora') . '</p>';

    // Solo se enseñan los campos que hacen falta.
    echo '<style>.tempora-row:has(select[name$="[what]"] option[value="snow"]:checked) .tempora-text,.tempora-row:has(select[name$="[when]"] option:not([value=""]):checked) .tempora-dates{display:none}</style>';

    $new = count($rows);
    $rows[] = \Tempora\Adapters\WordPress\Agenda::normalize(['on' => '1']);

    foreach ($rows as $i => $row) {
        $name = static fn (string $key): string => esc_attr('tempora_agenda[' . $i . '][' . $key . ']');
        $input = static function (string $key, string $label, string $type, string $extra = '') use ($name, $row): void {
            echo '<label style="display:inline-block;margin:0 16px 8px 0">' . esc_html($label) . '<br />';
            echo '<input type="' . esc_attr($type) . '" name="' . $name($key) . '" value="' . esc_attr((string) $row[$key]) . '" ' . $extra . ' /></label>';
        };
        $check = static function (string $key, string $label, bool $on) use ($name): void {
            echo '<label style="margin-right:16px"><input type="checkbox" name="' . $name($key) . '" value="1"' . checked($on, true, false) . ' /> ' . esc_html($label) . '</label>';
        };

        $legend = $i === $new ? __('Añadir', 'tempora') : ($row['what'] === 'snow' ? __('Nieve', 'tempora') : $row['text']);
        echo '<fieldset class="tempora-row" style="max-width:800px;background:#fff;border:1px solid #c3c4c7;padding:12px 16px;margin:0 0 16px">';
        echo '<legend style="font-weight:600;padding:0 4px">' . esc_html($legend !== '' ? $legend : __('Aviso', 'tempora')) . '</legend>';
        echo '<input type="hidden" name="' . $name('id') . '" value="' . esc_attr($row['id']) . '" />';

        foreach ($errors[$i] ?? [] as $code) {
            echo '<p style="color:#b32d2e"><strong>' . esc_html(tempora_error_text(['code' => $code, 'item' => ''])) . '</strong></p>';
        }
        if ($i !== $new && !isset($errors[$i])) {
            echo '<p><em>' . esc_html($status($row)) . '</em></p>';
        }

        echo '<label style="display:inline-block;margin:0 16px 8px 0">' . esc_html__('Qué pasa', 'tempora') . '<br /><select name="' . $name('what') . '">';
        foreach (['banner' => __('Mostrar un aviso', 'tempora'), 'snow' => __('Que nieve', 'tempora')] as $value => $text) {
            echo '<option value="' . esc_attr($value) . '"' . selected($row['what'], $value, false) . '>' . esc_html($text) . '</option>';
        }
        echo '</select></label>';

        echo '<label style="display:inline-block;margin:0 16px 8px 0">' . esc_html__('Cuándo', 'tempora') . '<br /><select name="' . $name('when') . '">';
        $options = ['' => __('Entre las dos fechas que pongo aquí', 'tempora')] + $events;
        if (!isset($options[$row['when']])) {
            $options[$row['when']] = $row['when'];
        }
        foreach ($options as $value => $text) {
            echo '<option value="' . esc_attr((string) $value) . '"' . selected($row['when'], (string) $value, false) . '>' . esc_html($text) . '</option>';
        }
        echo '</select></label>';

        echo '<div class="tempora-dates">';
        $input('from', __('Desde', 'tempora'), 'date');
        $input('to', __('Hasta (incluido)', 'tempora'), 'date');
        $check('yearly', __('Repetir cada año', 'tempora'), $row['yearly']);
        echo '</div><div class="tempora-text">';
        $input('text', __('Texto del aviso', 'tempora'), 'text', 'class="large-text" style="width:min(700px,80vw)" maxlength="200"');
        echo '<br />';
        $input('url', __('Enlace (opcional)', 'tempora'), 'text', 'class="regular-text" placeholder="/rebajas/"');
        $input('link', __('Texto del enlace', 'tempora'), 'text', 'maxlength="40" placeholder="' . esc_attr__('Ver más', 'tempora') . '"');
        $input('color', __('Color de fondo', 'tempora'), 'color');
        echo '</div>';
        $check('on', __('Encendido', 'tempora'), $row['on']);
        if ($i !== $new) {
            $check('delete', __('Borrar al guardar', 'tempora'), false);
        }
        echo '</fieldset>';
    }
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
    $runtime = new \Tempora\Adapters\WordPress\SiteRuntime($packs);
    $registry = $runtime->registry($settings);
    $timezone = tempora_resolve_timezone($settings);
    $now = new \DateTimeImmutable('now', new \DateTimeZone($timezone));
    $titles = [];
    foreach ($enabled as $pack) {
        $titles += $packs->eventTitles((string) $pack, $hemisphere);
    }

    // Lo rechazado se vuelve a enseñar para corregirlo, no se pierde.
    $draftKey = 'tempora_draft_' . get_current_user_id();
    $draft = get_transient($draftKey);
    $draft = is_array($draft) ? $draft : [];
    delete_transient($draftKey);
    $field = static fn (string $key): string => (string) ($draft['values'][$key] ?? $settings[$key] ?? '');

    echo '<div class="wrap">';
    echo '<h1>Tempora</h1>';
    echo '<p>' . esc_html__('Cuando el tiempo activa la experiencia.', 'tempora') . '</p>';

    foreach ($draft['errors'] ?? [] as $error) {
        echo '<div class="notice notice-error"><p>' . esc_html(tempora_error_text($error)) . '</p></div>';
    }
    $agendaErrors = $draft['agenda_errors'] ?? [];
    if ($agendaErrors !== []) {
        echo '<div class="notice notice-error"><p>' . esc_html__('La agenda no se ha guardado: corrige lo marcado en rojo.', 'tempora') . '</p></div>';
    }
    if (isset($_GET['saved']) && $draft === []) {
        echo '<div class="notice notice-success"><p>' . esc_html__('Guardado.', 'tempora') . '</p></div>';
    }
    $unknown = \Tempora\Adapters\WordPress\SettingsValidator::unknownEvents(
        (string) ($settings['bindings_json'] ?? ''),
        array_map('strval', array_keys($registry))
    );
    foreach ($unknown as $eventId) {
        /* translators: %s: event name */
        $text = sprintf(__('El enlace con «%s» no hará nada: ese evento no existe o su paquete no está marcado.', 'tempora'), $eventId);
        echo '<div class="notice notice-warning"><p>' . esc_html($text) . '</p></div>';
    }

    echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
    wp_nonce_field('tempora_save_settings', 'tempora_nonce');
    echo '<input type="hidden" name="action" value="tempora_save_settings" />';

    tempora_render_agenda(
        \Tempora\Adapters\WordPress\Agenda::rows(isset($draft['agenda']) ? $draft : $settings),
        $agendaErrors,
        $titles + array_combine(array_keys($registry), array_map('strval', array_keys($registry))),
        static function (array $row) use ($runtime, $registry, $timezone, $now): string {
            return tempora_agenda_status($row, $runtime, $registry, $timezone, $now);
        }
    );

    echo '<h2>' . esc_html__('Sitio', 'tempora') . '</h2>';
    echo '<p><label>' . esc_html__('Zona horaria', 'tempora') . ' ';
    echo '<input type="text" name="tempora_timezone" value="' . esc_attr($field('timezone')) . '" placeholder="' . esc_attr(wp_timezone_string()) . '" /></label> ';
    echo esc_html__('Vacía: la de WordPress.', 'tempora') . '</p>';

    $selects = [
        'hemisphere' => [__('Hemisferio', 'tempora'), $hemisphere, ['' => __('Sin definir', 'tempora'), 'north' => __('Norte', 'tempora'), 'south' => __('Sur', 'tempora')]],
        'country' => [__('País', 'tempora'), $country, ['' => __('Sin definir', 'tempora'), 'ES' => __('España', 'tempora'), 'MX' => __('México', 'tempora')]],
    ];
    foreach ($selects as $name => [$label, $current, $options]) {
        echo '<p><label>' . esc_html($label) . ' <select name="tempora_' . esc_attr($name) . '">';
        foreach ($options as $value => $text) {
            echo '<option value="' . esc_attr($value) . '"' . selected($current, $value, false) . '>' . esc_html($text) . '</option>';
        }
        echo '</select></label></p>';
    }

    echo '<h2>' . esc_html__('Paquetes', 'tempora') . '</h2>';
    $suggested = tempora_suggested_pack($settings);
    foreach ($packs->available() as $pack) {
        $checked = in_array($pack, $enabled, true);
        echo '<p><label><input type="checkbox" name="tempora_packs[]" value="' . esc_attr($pack) . '"' . checked($checked, true, false) . ' /> ';
        echo esc_html($packs->title($pack, get_locale())) . '</label>';
        if ($pack === $suggested && !$checked) {
            echo ' <em>' . esc_html__('Sugerido para tu país o idioma.', 'tempora') . '</em>';
        }
        echo '</p>';
    }

    if ($registry !== []) {
        echo '<h2>' . esc_html__('Eventos disponibles', 'tempora') . '</h2>';
        echo '<table class="widefat striped" style="max-width:800px"><thead><tr>';
        foreach ([__('Evento', 'tempora'), __('Próxima fecha', 'tempora'), __('event_id para el enlace', 'tempora')] as $head) {
            echo '<th scope="col">' . esc_html($head) . '</th>';
        }
        echo '</tr></thead><tbody>';
        foreach ($registry as $eventId => $rule) {
            $next = $runtime->next($rule, $timezone, $now);
            $date = $next === null ? '—' : wp_date((string) get_option('date_format'), $next->start->getTimestamp(), new \DateTimeZone($timezone));
            echo '<tr><td>' . esc_html($titles[$eventId] ?? $eventId) . '</td><td>' . esc_html((string) $date) . '</td><td><code>' . esc_html((string) $eventId) . '</code></td></tr>';
        }
        echo '</tbody></table>';
    }

    $advanced = $unknown !== [] || isset($draft['values']['events_json']) || isset($draft['values']['bindings_json']);
    echo '<details' . ($advanced ? ' open' : '') . '><summary>' . esc_html__('Avanzado: eventos y enlaces en JSON', 'tempora') . '</summary>';
    echo '<h2><label for="tempora_events">' . esc_html__('Eventos propios', 'tempora') . '</label></h2>';
    echo '<p><textarea id="tempora_events" name="tempora_events" rows="4" cols="80">' . esc_textarea($field('events_json')) . '</textarea></p>';
    echo '<p>' . esc_html__('En JSON. Ejemplo:', 'tempora') . ' <code>{"aniversario": {"type": "fixed", "month": 6, "day": 24}}</code></p>';

    echo '<h2><label for="tempora_bindings">' . esc_html__('Enlaces evento -> acción', 'tempora') . '</label></h2>';
    echo '<p><textarea id="tempora_bindings" name="tempora_bindings" rows="4" cols="80">' . esc_textarea($field('bindings_json')) . '</textarea></p>';
    echo '<p>' . esc_html__('Sin enlaces no ocurre nada. Ejemplo:', 'tempora') . ' <code>[{"event_id": "aniversario", "action": "effect.snow", "mode": "persistent", "duration_ms": 0}]</code></p>';

    echo '</details>';

    submit_button(__('Guardar', 'tempora'));
    echo '</form></div>';
}

/** Al guardar, las cachés de página conocidas se vacían. Cada llamada es inocua si el plugin no está. */
function tempora_purge_page_cache(): void
{
    do_action('litespeed_purge_all');
    foreach (['rocket_clean_domain', 'w3tc_flush_all', 'wp_cache_clear_cache', 'sg_cachepress_purge_cache'] as $purge) {
        if (function_exists($purge)) {
            $purge();
        }
    }

    // Para cualquier otra caché.
    do_action('tempora_settings_saved');
}

add_action('admin_post_tempora_save_settings', static function (): void {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Sin permiso.', 'tempora'));
    }

    check_admin_referer('tempora_save_settings', 'tempora_nonce');

    $post = static fn (string $key): string => is_string($_POST[$key] ?? null)
        ? sanitize_textarea_field(wp_unslash($_POST[$key]))
        : '';

    $settings = tempora_get_settings();
    $settings['hemisphere'] = in_array($post('tempora_hemisphere'), ['north', 'south'], true) ? $post('tempora_hemisphere') : '';
    $settings['country'] = in_array($post('tempora_country'), ['ES', 'MX'], true) ? $post('tempora_country') : '';
    $settings['packs'] = array_values(array_intersect(
        tempora_packs()->available(),
        array_filter((array) wp_unslash($_POST['tempora_packs'] ?? []), 'is_string')
    ));

    $timezone = trim($post('tempora_timezone'));
    $timezoneOk = $timezone === '' || tempora_valid_timezone($timezone);
    $checks = [
        'timezone' => [$timezone, $timezoneOk ? [] : [['code' => 'timezone_invalid', 'item' => '']]],
        'events_json' => [$post('tempora_events'), \Tempora\Adapters\WordPress\SettingsValidator::events($post('tempora_events'))],
        'bindings_json' => [$post('tempora_bindings'), \Tempora\Adapters\WordPress\SettingsValidator::bindings($post('tempora_bindings'))],
    ];

    $rows = [];
    $rowErrors = [];
    foreach ((array) wp_unslash($_POST['tempora_agenda'] ?? []) as $raw) {
        if (!is_array($raw) || !empty($raw['delete'])) {
            continue;
        }
        $row = \Tempora\Adapters\WordPress\Agenda::normalize(array_map(
            static fn (mixed $v): string => is_string($v) ? sanitize_text_field($v) : '',
            $raw
        ));
        // sanitize_text_field borraría los «%20» de una dirección.
        $row['url'] = is_string($raw['url'] ?? null) ? trim(wp_strip_all_tags($raw['url'])) : '';
        if (\Tempora\Adapters\WordPress\Agenda::isBlank($row)) {
            continue;
        }
        $row['text'] = wp_html_excerpt($row['text'], 200);
        $row['link'] = wp_html_excerpt($row['link'], 40);
        $errors = \Tempora\Adapters\WordPress\Agenda::errors($row);
        if ($errors !== []) {
            $rowErrors[count($rows)] = $errors;
        }
        $rows[] = $row;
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

    if ($rowErrors === []) {
        $settings['agenda'] = $rows;
    } else {
        $draft['agenda'] = $rows;
        $draft['agenda_errors'] = $rowErrors;
    }

    update_option('tempora_settings', $settings);
    tempora_purge_page_cache();
    if ($draft['errors'] !== [] || $rowErrors !== []) {
        set_transient('tempora_draft_' . get_current_user_id(), $draft, 5 * MINUTE_IN_SECONDS);
    }

    wp_safe_redirect(admin_url('admin.php?page=tempora&saved=1'));
    exit;
});
