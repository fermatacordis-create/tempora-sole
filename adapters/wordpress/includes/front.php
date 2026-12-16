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
 * El núcleo decide y emite; aviso y nieve solo escuchan el Action Bus.
 *
 * @return array{banners:list<array>,snow:list<array{int,int}>}
 */
function tempora_today(): array
{
    static $today = null;
    if ($today !== null) {
        return $today;
    }

    $today = ['banners' => [], 'snow' => []];
    if (tempora_is_excluded_request()) {
        return $today;
    }

    try {
        $settings = tempora_get_settings();
        $timezone = tempora_resolve_timezone($settings);
        $now = new \DateTimeImmutable('now', new \DateTimeZone($timezone));
        $banner = new \Tempora\Adapters\WordPress\BannerConsumer();
        $snow = new \Tempora\Adapters\WordPress\SnowConsumer();
        $bus = new \Tempora\Actions\ActionBus();
        $bus->subscribe($banner);
        $bus->subscribe($snow);

        $windows = (new \Tempora\Adapters\WordPress\SiteRuntime(tempora_packs()))->run($settings, $timezone, $now, $bus, TEMPORA_AHEAD_SECONDS);
        $window = static fn (string $id): array => [$windows[$id]->start->getTimestamp(), $windows[$id]->end->getTimestamp()];

        foreach (\Tempora\Adapters\WordPress\Agenda::rows($settings) as $row) {
            $id = \Tempora\Adapters\WordPress\Agenda::eventId($row);
            if (in_array($id, $banner->eventIds(), true)) {
                $today['banners'][] = $row + ['window' => $window($id), 'active' => $windows[$id]->contains($now)];
            }
        }
        $today['snow'] = array_map($window, $snow->eventIds());
    } catch (\Throwable) {
        // Un adorno nunca tumba la web.
        $today = ['banners' => [], 'snow' => []];
    }

    return $today;
}

/** Negro o blanco, lo que mejor se lea sobre el color elegido (contraste WCAG). */
function tempora_text_color(string $background): string
{
    $luminance = 0.0;
    foreach ([1 => 0.2126, 3 => 0.7152, 5 => 0.0722] as $at => $weight) {
        $c = hexdec(substr($background, $at, 2)) / 255;
        $luminance += $weight * ($c <= 0.04045 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4);
    }

    return $luminance > 0.179 ? '#000000' : '#ffffff';
}

function tempora_print_banners(): void
{
    static $printed = false;
    $banners = tempora_today()['banners'];
    if ($printed || $banners === []) {
        return;
    }
    $printed = true;

    echo '<style>.tempora-banner{display:flex;gap:12px;align-items:center;justify-content:center;padding:10px 16px;font-size:16px;line-height:1.4;text-align:center}.tempora-banner[hidden]{display:none}.tempora-banner p{margin:0}.tempora-banner a{color:inherit;text-decoration:underline;font-weight:600}.tempora-banner button{background:none;border:0;color:inherit;font-size:22px;line-height:1;min-width:32px;min-height:32px;padding:0;cursor:pointer}</style>';

    foreach ($banners as $b) {
        printf(
            '<div class="tempora-banner" role="region" aria-label="%s" data-id="%s" data-start="%d" data-end="%d" style="background:%s;color:%s"%s><p>%s',
            esc_attr__('Aviso', 'tempora'),
            // Si cambian el texto o las fechas, es otro aviso: vuelve a salir a quien lo cerró.
            esc_attr(substr(md5((string) wp_json_encode([$b['id'], $b['text'], $b['window']])), 0, 12)),
            $b['window'][0],
            $b['window'][1],
            esc_attr($b['color']),
            esc_attr(tempora_text_color($b['color'])),
            $b['active'] ? '' : ' hidden',
            esc_html($b['text'])
        );
        if ($b['url'] !== '') {
            echo ' <a href="' . esc_url($b['url']) . '">' . esc_html($b['link'] !== '' ? $b['link'] : __('Ver más', 'tempora')) . '</a>';
        }
        echo '</p><button type="button" aria-label="' . esc_attr__('Cerrar aviso', 'tempora') . '">&times;</button></div>';
    }
    ?>
    <script>
    (function () {
        // Las fechas las pone el núcleo; aquí solo se respetan, por si la página viene de una caché.
        var banners = [].slice.call(document.querySelectorAll('.tempora-banner'));
        function closed(id, set) {
            try {
                if (set) { sessionStorage.setItem('tempora-' + id, '1'); }
                return sessionStorage.getItem('tempora-' + id) === '1';
            } catch (e) { return false; }
        }
        function update() {
            var now = Date.now() / 1000;
            banners.forEach(function (b) {
                b.hidden = b.temporaClosed || closed(b.dataset.id) || now < +b.dataset.start || now >= +b.dataset.end + 1;
            });
        }
        banners.slice().reverse().forEach(function (b) {
            // Temas sin wp_body_open: se imprime al final y se sube al principio.
            if (<?php echo doing_action('wp_footer') ? 'true' : 'false'; ?>) {
                document.body.insertBefore(b, document.body.firstChild);
            }
            b.querySelector('button').addEventListener('click', function () {
                b.temporaClosed = true;
                closed(b.dataset.id, true);
                update();
            });
        });
        update();
        setInterval(update, 30000);
    })();
    </script>
    <?php
}
add_action('wp_body_open', 'tempora_print_banners', 5);
add_action('wp_footer', 'tempora_print_banners', 5);

add_action('wp_footer', static function (): void {
    $windows = tempora_today()['snow'];
    if ($windows === []) {
        return;
    }
    ?>
    <script>
    (function () {
        if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            return;
        }

        var windows = <?php echo wp_json_encode($windows); ?>;
        function snowing() {
            var now = Date.now() / 1000;
            return windows.some(function (w) { return now >= w[0] && now < w[1] + 1; });
        }

        // Página guardada antes de tiempo: espera a que llegue la hora.
        if (!snowing()) {
            var wait = setInterval(function () {
                if (snowing()) { clearInterval(wait); start(); }
            }, 30000);
            return;
        }
        start();

        function start() {
        var canvas = document.createElement('canvas');
        canvas.id = 'tempora-snow';
        canvas.setAttribute('aria-hidden', 'true');
        canvas.style.cssText = 'position:fixed;inset:0;width:100%;height:100%;pointer-events:none;z-index:9999';
        document.body.appendChild(canvas);

        var ctx = canvas.getContext('2d');
        var flakes = [];

        function resize() {
            canvas.width = window.innerWidth;
            canvas.height = window.innerHeight;
        }

        window.addEventListener('resize', resize);
        resize();

        for (var i = 0; i < 120; i++) {
            flakes.push({
                x: Math.random() * canvas.width,
                y: Math.random() * canvas.height,
                r: Math.random() * 2 + 1,
                s: Math.random() * 1 + 0.5
            });
        }

        function frame() {
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            ctx.fillStyle = 'rgba(255,255,255,0.9)';

            for (var i = 0; i < flakes.length; i++) {
                var f = flakes[i];
                ctx.beginPath();
                ctx.arc(f.x, f.y, f.r, 0, Math.PI * 2);
                ctx.fill();
                f.y += f.s;
                if (f.y > canvas.height) {
                    f.y = -f.r;
                    f.x = Math.random() * canvas.width;
                }
            }

            if (snowing()) {
                requestAnimationFrame(frame);
            } else {
                window.removeEventListener('resize', resize);
                canvas.remove();
            }
        }

        frame();
        }
    })();
    </script>
    <?php
}, 99);
