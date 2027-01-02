<?php

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

function tempora_is_excluded_request(): bool
{
    if (is_admin()) {
        return true;
    }

    $pagenow = $GLOBALS['pagenow'] ?? '';
    if (in_array($pagenow, ['wp-login.php', 'wp-signup.php', 'wp-activate.php'], true)) {
        return true;
    }

    if (function_exists('wp_doing_ajax') && wp_doing_ajax()) {
        return true;
    }
    if (function_exists('wp_doing_cron') && wp_doing_cron()) {
        return true;
    }
    if (defined('REST_REQUEST') && REST_REQUEST) {
        return true;
    }

    if (function_exists('is_cart') && is_cart()) {
        return true;
    }
    if (function_exists('is_checkout') && is_checkout()) {
        return true;
    }
    if (function_exists('is_account_page') && is_account_page()) {
        return true;
    }

    return false;
}

/** Margen para páginas guardadas por una caché: lo que empieza antes de esto ya va preparado en la página. */
const TEMPORA_AHEAD_SECONDS = 2 * DAY_IN_SECONDS;

/**
 * El núcleo decide y emite; WordPress solo escucha el Action Bus.
 *
 * @return array{content:list<array>,effects:list<array>}
 */
function tempora_today(): array
{
    static $today = null;
    if ($today !== null) {
        return $today;
    }

    $today = ['content' => [], 'effects' => []];
    if (tempora_is_excluded_request()) {
        return $today;
    }

    try {
        $settings = tempora_get_settings();
        $timezone = tempora_resolve_timezone($settings);
        $now = new \DateTimeImmutable('now', new \DateTimeZone($timezone));
        if (tempora_preview() !== '') {
            return $today = tempora_preview_items($settings, tempora_preview(), $now);
        }
        $bus = new \Tempora\Actions\ActionBus();
        $bus->subscribe($consumer = new \Tempora\Site\ActionConsumer());
        $windows = tempora_runtime()->run($settings, $timezone, $now, $bus, TEMPORA_AHEAD_SECONDS);

        $rows = [];
        $agenda = \Tempora\Site\Agenda::rows($settings);
        $soldout = tempora_soldout_campaigns($agenda);
        foreach ($agenda as $step => $row) {
            $rows[\Tempora\Site\Agenda::eventId($row)] = $row + ['step' => $step];
        }

        $found = ['content' => [], 'effects' => []];
        foreach ($consumer->messages('content') as $message) {
            // Sin texto en la agenda no hay nada que enseñar.
            if (isset($rows[$message->eventId]) && !in_array($rows[$message->eventId]['camp'], $soldout, true)) {
                $window = $windows[$message->eventId];
                $found['content'][] = $rows[$message->eventId] + [
                    'start' => $window->start->getTimestamp(),
                    'end' => $window->end->getTimestamp(),
                    'active' => $window->contains($now),
                    'tokens' => tempora_tokens($rows[$message->eventId], $agenda, $window->end),
                ];
            }
        }
        foreach ($consumer->messages('effect') as $message) {
            if (in_array($rows[$message->eventId]['camp'] ?? '', $soldout, true)) {
                continue;
            }
            $window = $windows[$message->eventId];
            $found['effects'][] = [
                'id' => $message->eventId,
                'type' => substr($message->action, strlen('effect.')),
                'mode' => $message->mode,
                'duration' => $message->durationMs,
                'start' => $window->start->getTimestamp(),
                'end' => $window->end->getTimestamp(),
                'camp' => $rows[$message->eventId]['camp'] ?? '',
                'step' => $rows[$message->eventId]['step'] ?? 0,
                'langs' => $rows[$message->eventId]['langs'] ?? [],
            ];
        }
        $today = $found;
    } catch (\Throwable) {
        // Un adorno nunca tumba la web.
    }

    return $today;
}

/**
 * Una campaña tal como se verá, fuera de su fecha y aunque esté apagada. Los precios no cambian.
 *
 * @return array{content:list<array>,effects:list<array>}
 */
function tempora_preview_items(array $settings, string $campaign, \DateTimeImmutable $now): array
{
    tempora_do_not_cache();
    $found = ['content' => [], 'effects' => []];
    $agenda = \Tempora\Site\Agenda::plain($settings);
    $runtime = tempora_runtime();
    $registry = $runtime->registry($settings);
    foreach ($agenda as $step => $row) {
        if ($row['camp'] !== $campaign || !$row['on']) {
            continue;
        }
        $rule = \Tempora\Site\Agenda::rule($row, $registry);
        $next = $rule === null ? null : $runtime->next($rule, $now->getTimezone()->getName(), $now);
        $window = ['start' => $now->getTimestamp() - 60, 'end' => $next === null ? $now->getTimestamp() + 3 * DAY_IN_SECONDS : $next->end->getTimestamp()];
        $message = \Tempora\Site\Agenda::message($row);
        if (str_starts_with($message->action, 'content.')) {
            $found['content'][] = $row + $window + ['active' => true, 'step' => $step, 'tokens' => tempora_tokens($row, $agenda, $next?->end)];
        } elseif (str_starts_with($message->action, 'effect.')) {
            $found['effects'][] = ['id' => $message->eventId, 'type' => $row['what'], 'mode' => $message->mode, 'duration' => $message->durationMs, 'camp' => $campaign, 'step' => $step] + $window;
        }
    }

    return $found;
}

/** Hoja de estilos de la web. Es pequeña: con «path», WordPress la escribe en la página y no hay que esperar otra descarga. */
function tempora_front_style(string $handle = 'tempora'): void
{
    wp_enqueue_style($handle, tempora_asset('front.css'), [], TEMPORA_VERSION);
    wp_style_add_data($handle, 'path', TEMPORA_ROOT . '/adapters/wordpress/assets/front.css');
}

add_action('wp_enqueue_scripts', static function (): void {
    $today = tempora_today();
    $marks = tempora_has_shop() && !tempora_is_excluded_request() && tempora_marks_products();
    if ($today['content'] === [] && $today['effects'] === [] && !$marks) {
        return;
    }

    tempora_front_style();
    wp_enqueue_script('tempora', tempora_asset('front.js'), [], TEMPORA_VERSION, ['in_footer' => true, 'strategy' => 'defer']);
    add_action('wp_footer', static function (): void { tempora_front_words(); }, 5);
    wp_add_inline_script('tempora', 'window.TemporaData=' . wp_json_encode([
        'effects' => $today['effects'],
        // Los dibujos se piden cuando la página ya ha terminado de cargar, y solo si toca alguno.
        'draw' => $today['effects'] === [] ? '' : add_query_arg('ver', TEMPORA_VERSION, tempora_asset('effects.js')),
        'text' => ['pause' => __('Stop the animation', 'tempora-sole'), 'resume' => __('Resume the animation', 'tempora-sole'),
            /* translators: %d: number of purchases left */
            'one' => __('1 left.', 'tempora-sole'), 'many' => __('%d left.', 'tempora-sole')],
        'left' => rest_url('tempora/v1/left'),
        'egg' => empty(tempora_get_settings()['egg']) || !in_array('countdown', array_column($today['content'], 'what'), true) ? null : tempora_egg(),
        'preview' => tempora_preview() !== '',
        // Si coinciden varios avisos, uno cada vez.
        'one' => !empty(tempora_get_settings()['one']),
    ]) . ';', 'before');
});

/**
 * The button and stock texts, also as hidden page text. Translation plugins translate the text
 * of the page but not the data inside scripts, so front.js reads these first.
 */
function tempora_front_words(): void
{
    $words = ['pause' => __('Stop the animation', 'tempora-sole'), 'resume' => __('Resume the animation', 'tempora-sole'),
        /* translators: %d: number of purchases left */
        'one' => __('1 left.', 'tempora-sole'), 'many' => __('%d left.', 'tempora-sole')];
    echo '<div id="tempora-text" hidden>';
    foreach ($words as $key => $text) {
        echo '<span data-k="' . esc_attr($key) . '">' . esc_html($text) . '</span>';
    }
    echo "</div>\n";
}

/* La web comenta algo. Solo dice lo que sabe: la hora, el día, cuánto rato lleva abierta y que ella no libra nunca. */
add_action('wp_enqueue_scripts', static function (): void {
    if (empty(tempora_get_settings()['voice']) || tempora_is_excluded_request()) {
        return;
    }
    // Con la voz de los santos: citas con su autor, y lo que celebra hoy la Iglesia en lugar del primer comentario.
    $voice = tempora_voice();
    if ($voice !== '') {
        $say = static fn (string $when): array => array_map(tempora_quote(...), tempora_voice_quotes($voice, $when));
        tempora_say('mood', [
            'night' => $say('night'),
            'weekend' => $say('weekend'),
            'any' => $say('any'),
            'stay' => [$say('stay1'), $say('stay2'), $say('stay3')],
            'day' => tempora_voice_days(new \DateTimeImmutable('now', new \DateTimeZone(tempora_resolve_timezone(tempora_get_settings())))),
        ]);

        return;
    }
    tempora_say('mood', [
        'night' => [
            /* translators: %s: time of day, such as 3:15 */
            __('It is %s and here we are, the two of us.', 'tempora-sole'),
            __('Night shift. You cannot sleep, I never do. We make a good pair.', 'tempora-sole'),
        ],
        'weekend' => [
            __('I do not get weekends off either. Glad you came.', 'tempora-sole'),
        ],
        'any' => [
            __('I cannot tell whether you are a bot with good taste or a human with common sense. Either way, welcome.', 'tempora-sole'),
            __('Of all the sites you could have opened, you opened this one. Thank you, I suppose.', 'tempora-sole'),
            __('Open 24 hours a day, 7 days a week. I never get a day off.', 'tempora-sole'),
            __('I have no CAPTCHA. I have hope.', 'tempora-sole'),
        ],
        // A los 5 minutos, a los 45 y a las dos horas.
        'stay' => [
            [
                /* translators: %s: number of minutes, always 5 or more */
                __('You have been here for %s minutes. No, I do not understand it either. But thank you.', 'tempora-sole'),
                /* translators: %s: number of minutes, always 5 or more */
                __('%s minutes. I could not tell you what you are looking for. Nor could you, I fear.', 'tempora-sole'),
                /* translators: %s: number of minutes, always 5 or more */
                __('%s minutes and still here. It is loyalty, boredom or you have fallen asleep. My money is on the third.', 'tempora-sole'),
            ],
            [
                /* translators: %s: number of minutes, always 5 or more */
                __('%s minutes. I no longer ask. I am just grateful.', 'tempora-sole'),
                /* translators: %s: number of minutes, always 5 or more */
                __('%s minutes. I have had time to count my own pixels. There were many. You were still here.', 'tempora-sole'),
            ],
            [
                __('Two hours. This is no longer a visit, it is a tenancy.', 'tempora-sole'),
            ],
        ],
    ]);
});

/** El nombre con el que el navegador recuerda un aviso. Si cambian el texto o las fechas, es otro: vuelve a salir a quien lo cerró. */
function tempora_notice_id(array $item): string
{
    return substr(md5((string) wp_json_encode([$item['id'], $item['text'], $item['detail'], $item['start'], $item['end']])), 0, 12);
}

/**
 * Lo que tiene que acabar antes de que salga este aviso: los efectos breves y las ventanas anteriores de su campaña.
 *
 * @param array{content:list<array>,effects:list<array>} $today
 * @return list<array{0:string,1:int,2:int,3:string}> nombre que se recuerda, principio, fin e idiomas
 */
function tempora_waits(array $item, array $today): array
{
    $waits = [];
    if ($item['camp'] === '') {
        return $waits;
    }
    foreach ($today['effects'] as $effect) {
        if ($effect['camp'] === $item['camp'] && $effect['mode'] === 'micro' && $effect['step'] < $item['step']) {
            $waits[] = ['m-' . $effect['id'], $effect['start'], $effect['end'], implode(' ', $effect['langs'] ?? [])];
        }
    }
    foreach ($today['content'] as $other) {
        if ($other['camp'] === $item['camp'] && $other['what'] === 'popup' && $other['step'] < $item['step']) {
            $waits[] = [tempora_notice_id($other), $other['start'], $other['end'], implode(' ', $other['langs'] ?? [])];
        }
    }

    return $waits;
}

function tempora_print_content(): void
{
    static $printed = false;
    $today = tempora_today();
    $items = $today['content'];
    if ($printed || $items === []) {
        return;
    }
    $printed = true;

    // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- $html, $attributes, $link, $close and $count are built and escaped in this function.
    echo '<div class="tempora-slot"' . (doing_action('wp_footer') ? ' data-late="1"' : '') . (empty(tempora_get_settings()['one']) ? '' : ' data-one="1"') . '>';
    foreach ($items as $item) {
        $waits = $item['what'] === 'popup' ? [] : tempora_waits($item, $today);
        $html = static fn (string $key): string => tempora_fill_html($item[$key], $item['tokens'], tempora_preview() !== '');
        $attributes = sprintf(
            ' data-id="%s" data-camp="%s" data-step="%d" data-start="%d" data-end="%d" data-prio="%s"%s style="--tp-bg:%s;--tp-ink:%s"',
            esc_attr(tempora_notice_id($item)),
            esc_attr($item['camp']),
            $item['step'],
            $item['start'],
            $item['end'],
            esc_attr($item['prio'] ?? 'normal'),
            ($item['langs'] ?? []) === [] ? '' : ' data-langs="' . esc_attr(implode(' ', $item['langs'])) . '"',
            esc_attr($item['color']),
            esc_attr(tempora_text_color($item['color']))
        );
        $link = $item['url'] === '' ? '' : '<a class="tempora-go" href="' . esc_url($item['url']) . '">' . esc_html($item['link'] !== '' ? $item['link'] : __('See more', 'tempora-sole')) . '</a>';
        $close = '<button type="button" class="tempora-close" aria-label="' . esc_attr__('Close', 'tempora-sole') . '">&times;</button>';

        if ($item['what'] === 'popup') {
            echo '<dialog class="tempora-popup" aria-labelledby="tempora-' . esc_attr($item['id']) . '"' . $attributes . '><h2 id="tempora-' . esc_attr($item['id']) . '">' . $html('text') . '</h2>'
                . ($item['detail'] !== '' ? '<p>' . $html('detail') . '</p>' : '') . $link . $close . '</dialog>';
            continue;
        }

        $count = '';
        if ($item['what'] === 'countdown') {
            $count = '<div class="tempora-count" role="timer">';
            foreach ([__('days', 'tempora-sole'), __('hours', 'tempora-sole'), __('min', 'tempora-sole'), __('sec', 'tempora-sole')] as $unit) {
                $count .= '<span><b>–</b>' . esc_html($unit) . '</span>';
            }
            $count .= '</div>';
        }
        echo '<div class="tempora-notice is-' . esc_attr($item['look']) . '" role="region" aria-label="' . esc_attr__('Notice', 'tempora-sole') . '"' . $attributes
            . ($waits === [] ? '' : ' data-waits="' . esc_attr((string) wp_json_encode($waits)) . '"')
            . ($item['active'] && ($item['langs'] ?? []) === [] && $waits === [] ? '' : ' hidden') . '><p>' . $html('text') . '</p>' . $count . $link . $close . '</div>';
    }
    echo '</div>';
    // phpcs:enable
    if (tempora_preview() === '') {
        // Qué barras tocan se decide antes de pintar, con las mismas reglas que front.js: así la página no da un salto.
        wp_print_inline_script_tag(<<<'JS'
(function(s){
var t=Date.now()/1000,tongues=(navigator.languages&&navigator.languages.length?[].slice.call(navigator.languages):[navigator.language||'']).map(function(l){return String(l).toLowerCase();});
function seen(k){try{return sessionStorage.getItem('tempora-'+k)==='1';}catch(e){return false;}}
function inside(a,b){return t>=+a&&t<+b+1;}
function speaks(l){return !l||l.split(' ').some(function(c){return (c==='no'?['no','nb','nn']:[c]).some(function(x){return tongues.some(function(g){return g===x||g.indexOf(x+'-')===0;});});});}
[].forEach.call(s.querySelectorAll('.is-bar'),function(n){var x=n.dataset;
n.hidden=seen(x.id)||!inside(x.start,x.end)||!speaks(x.langs)||!!n.querySelector('[data-tempora-n]:empty')||JSON.parse(x.waits||'[]').some(function(w){return !seen(w[0])&&inside(w[1],w[2])&&speaks(w[3]);});
var b=n.querySelectorAll('.tempora-count b'),r=Math.max(0,Math.floor(+x.end+1-t));
if(b.length===4){[Math.floor(r/86400),Math.floor(r/3600)%24,Math.floor(r/60)%60,r%60].forEach(function(v,i){b[i].textContent=i?('0'+v).slice(-2):String(v);});}
});
if(s.dataset.one){var spin=1,k={high:0,normal:1,low:2};try{spin=+sessionStorage.getItem('tempora-turno')||0;if(!spin){spin=1+Math.floor(Math.random()*997);sessionStorage.setItem('tempora-turno',String(spin));}}catch(e){spin=1;}
function mix(id){var h=spin;for(var i=0;i<id.length;i++){h=(h*31+id.charCodeAt(i))%1000003;}return h;}
function r(n){var v=k[n.dataset.prio];return v===undefined?1:v;}
[].filter.call(s.querySelectorAll('.is-bar'),function(n){return !n.hidden;}).sort(function(a,b){return r(a)-r(b)||mix(a.dataset.id)-mix(b.dataset.id);}).slice(1).forEach(function(n){n.hidden=true;});}
})(document.currentScript.previousElementSibling);
JS);
    }
}
add_action('wp_body_open', tempora_print_content(...), 5);
add_action('wp_footer', tempora_print_content(...), 5);
