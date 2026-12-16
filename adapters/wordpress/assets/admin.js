/* Tempora, pantalla del administrador. Sin este archivo todo sigue funcionando, sin pestañas ni vista previa. */
(function (d) {
    'use strict';

    var root = d.querySelector('.tp');
    if (!root) { return; }
    var all = function (sel, from) { return [].slice.call((from || root).querySelectorAll(sel)); };
    var calm = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    /* Pestañas */
    var tabs = all('.tp-tabs button');
    function open(tab, focus) {
        tabs.forEach(function (t) {
            var on = t === tab;
            t.setAttribute('aria-selected', on ? 'true' : 'false');
            t.tabIndex = on ? 0 : -1;
            d.getElementById(t.getAttribute('aria-controls')).hidden = !on;
        });
        if (focus) { tab.focus(); }
        try { sessionStorage.setItem('tempora-tab', tab.id); } catch (e) { /* sin almacenamiento */ }
        draw();
    }
    tabs.forEach(function (t, i) {
        t.addEventListener('click', function () { open(t); });
        t.addEventListener('keydown', function (e) {
            var step = { ArrowRight: 1, ArrowLeft: -1 }[e.key];
            if (step) { e.preventDefault(); open(tabs[(i + step + tabs.length) % tabs.length], true); }
        });
    });

    /* Miniaturas: quietas, y se mueven al pasar por encima */
    function draw() {
        all('canvas[data-effect]').forEach(function (c) {
            if (c.dataset.ready || !c.clientWidth) { return; }
            c.dataset.ready = '1';
            var m = window.TemporaEffects.mount(c, c.dataset.effect, { scale: 0.5 });
            m.still();
            if (calm) { return; }
            var box = c.closest('.tp-tile, summary');
            box.addEventListener('mouseenter', m.start);
            box.addEventListener('mouseleave', m.stop);
        });
    }
    all('details').forEach(function (x) { x.addEventListener('toggle', draw); });

    /* Al elegir un efecto, se prueba en esta pantalla */
    var playing = null;
    all('.tp-tile-effect input').forEach(function (input) {
        input.addEventListener('change', function () {
            if (calm) { return; }
            if (playing) { playing.end(); }
            var now = playing = window.TemporaEffects.stage(input.value);
            setTimeout(function () { if (playing === now) { now.end(); playing = null; } }, 3000);
        });
    });

    /* Vista previa del aviso */
    function ink(hex) {
        var l = [1, 3, 5].reduce(function (sum, at, i) {
            var c = parseInt(hex.substr(at, 2), 16) / 255;
            return sum + [0.2126, 0.7152, 0.0722][i] * (c <= 0.04045 ? c / 12.92 : Math.pow((c + 0.055) / 1.055, 2.4));
        }, 0);
        return l > 0.179 ? '#000000' : '#ffffff';
    }
    function node(tag, cls, text) { var n = d.createElement(tag); n.className = cls || ''; if (text) { n.textContent = text; } return n; }

    all('.tp-body').forEach(function (body) {
        var box = body.querySelector('.tp-preview');
        function val(key) {
            var f = all('[name$="[' + key + ']"]', body), r = f.filter(function (x) { return x.checked; })[0];
            return f[0].type === 'radio' ? (r ? r.value : '') : f[0].value;
        }
        function show() {
            var what = val('what'), popup = what === 'popup', n = node('div', popup ? 'tempora-popup' : 'tempora-notice is-' + val('look'));
            n.style.setProperty('--tp-bg', val('color'));
            n.style.setProperty('--tp-ink', ink(val('color')));
            n.appendChild(node(popup ? 'h2' : 'p', '', val('text') || body.querySelector('[name$="[text]"]').placeholder));
            if (popup && val('detail')) { n.appendChild(node('p', '', val('detail'))); }
            if (what === 'countdown') {
                var count = node('div', 'tempora-count');
                [['12', 'días'], ['08', 'horas'], ['45', 'min'], ['30', 'seg']].forEach(function (u) {
                    var s = node('span'); s.appendChild(node('b', '', u[0])); s.appendChild(d.createTextNode(u[1])); count.appendChild(s);
                });
                n.appendChild(count);
            }
            if (val('url')) { n.appendChild(node('span', 'tempora-go', val('link') || body.querySelector('[name$="[link]"]').placeholder)); }
            n.appendChild(node('span', 'tempora-close', '×'));
            box.replaceChildren(n);
        }
        body.addEventListener('input', show);
        show();
    });

    var last = null;
    try { last = d.getElementById(sessionStorage.getItem('tempora-tab')); } catch (e) { /* sin almacenamiento */ }
    open(root.querySelector('.tp-error') || !last ? tabs[0] : last);
})(document);
