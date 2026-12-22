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
            t.classList.toggle('active', on); // TYPO3 repasa las pestañas ajenas y solo respeta la que lleva esto.
            d.getElementById(t.getAttribute('aria-controls')).hidden = !on;
        });
        // «Guardar» es de la agenda: en una pestaña con su propio formulario sobra.
        var panel = d.getElementById(tab.getAttribute('aria-controls'));
        all('.tp-save').forEach(function (s) { s.hidden = !panel.closest('form'); });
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

    /* El guiño, para verlo sin buscarlo */
    all('.tp-egg').forEach(function (b) {
        b.addEventListener('click', function () {
            var egg = JSON.parse(b.dataset.egg), go = function () { window.TemporaEgg(egg.say, calm); };
            if (window.TemporaEgg) { go(); return; }
            var s = d.createElement('script'); s.src = egg.src; s.onload = go; d.body.appendChild(s);
        });
    });

    /* Vista previa del aviso */
    var ink = window.TemporaEffects.ink;
    function node(tag, cls, text) { var n = d.createElement(tag); n.className = cls || ''; if (text) { n.textContent = text; } return n; }

    all('.tp-body').forEach(function (body) {
        var box = body.querySelector('.tp-preview');
        function val(key) {
            var f = all('[name$="[' + key + ']"]', body), r = f.filter(function (x) { return x.checked; })[0];
            return f[0].type === 'radio' ? (r ? r.value : '') : f[0].value;
        }
        var fill = JSON.parse(body.dataset.fill || '{}');
        function filled(key) { return Object.keys(fill).reduce(function (t, k) { return t.split(k).join(fill[k]); }, val(key)); }
        function show() {
            var what = val('what'), popup = what === 'popup', n = node('div', popup ? 'tempora-popup' : 'tempora-notice is-' + val('look'));
            n.style.setProperty('--tp-bg', val('color'));
            n.style.setProperty('--tp-ink', ink(val('color')));
            n.appendChild(node(popup ? 'h2' : 'p', '', filled('text') || body.querySelector('[name$="[text]"]').placeholder));
            if (popup && val('detail')) { n.appendChild(node('p', '', filled('detail'))); }
            if (what === 'countdown') {
                var count = node('div', 'tempora-count');
                ['12', '08', '45', '30'].map(function (v, i) { return [v, window.TemporaAdmin.units[i]]; }).forEach(function (u) {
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

    /* Horario */
    var copy = root.querySelector('[data-copy]'), more = root.querySelector('[data-more]');
    if (copy) {
        copy.hidden = more.hidden = false;
        copy.addEventListener('click', function () {
            var from = all('.tp-day[data-day="1"] input');
            [2, 3, 4, 5].forEach(function (day) { all('.tp-day[data-day="' + day + '"] input').forEach(function (x, i) { x.value = from[i].value; }); });
        });
        more.addEventListener('click', function () {
            var list = root.querySelector('[data-specials]'), rows = all('.tp-special', list), n = rows[rows.length - 1].cloneNode(true);
            all('input', n).forEach(function (x) { x.value = ''; x.name = x.name.replace(/\[special\]\[\d+\]/, '[special][' + rows.length + ']'); });
            list.appendChild(n);
            n.querySelector('input').focus();
        });
        var to = d.getElementById('tp-h-to'), hint = function () { to.placeholder = to.dataset[root.querySelector('[name="tempora_hours[via]"]:checked').value] || ''; };
        all('[name="tempora_hours[via]"]').forEach(function (x) { x.addEventListener('change', hint); });
        hint();
    }

    /* Campañas: el orden de la pantalla es el orden en que se guarda */
    all('.tp-pieces').forEach(function (list) {
        function ends() {
            [].forEach.call(list.children, function (li, i) {
                li.querySelector('.tp-move').hidden = list.children.length < 2;
                li.querySelector('[data-move="-1"]').disabled = i === 0;
                li.querySelector('[data-move="1"]').disabled = i === list.children.length - 1;
            });
        }
        list.addEventListener('click', function (e) {
            var button = e.target.closest('[data-move]');
            if (!button) { return; }
            var li = button.closest('li'), up = button.dataset.move === '-1', other = up ? li.previousElementSibling : li.nextElementSibling;
            if (!other) { return; }
            list.insertBefore(up ? li : other, up ? other : li);
            ends();
            (button.disabled ? li.querySelector('[data-move]:not(:disabled)') : button).focus();
        });
        ends();
    });
    /* La campaña que se estaba editando sigue abierta al guardar */
    all('.tp-campaign').forEach(function (x) {
        var key = 'tempora-c-' + x.dataset.camp;
        try { if (sessionStorage.getItem(key)) { x.open = true; } } catch (e) { /* sin almacenamiento */ }
        x.addEventListener('toggle', function () {
            try { if (x.open) { sessionStorage.setItem(key, '1'); } else { sessionStorage.removeItem(key); } } catch (e) { /* sin almacenamiento */ }
        });
    });

    all('a[data-tab]').forEach(function (a) {
        a.addEventListener('click', function (e) {
            var tab = d.getElementById('tp-tab-' + a.dataset.tab);
            if (tab) { e.preventDefault(); open(tab, true); tab.scrollIntoView({ block: 'nearest' }); }
        });
    });

    var last = null;
    var asked = /^#[a-z]+$/.test(location.hash) ? d.getElementById('tp-tab-' + location.hash.slice(1)) : null;
    try { last = asked || d.getElementById(sessionStorage.getItem('tempora-tab')); } catch (e) { /* sin almacenamiento */ }
    var wrong = root.querySelector('.tp-error');
    open(wrong ? d.getElementById(wrong.closest('.tp-panel').getAttribute('aria-labelledby')) : !last || /[?&]added=/.test(location.search) ? tabs[0] : last);
})(document);
