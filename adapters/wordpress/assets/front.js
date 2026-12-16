/* Tempora en la web. Las fechas las calcula el núcleo; aquí solo se respetan, por si la página viene de una caché. */
(function (w, d) {
    'use strict';

    var data = w.TemporaData || { effects: [], text: {} };
    var calm = w.matchMedia && w.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var gone = {};

    function seen(id, set) {
        try {
            if (set) { sessionStorage.setItem('tempora-' + id, '1'); }
            return gone[id] || sessionStorage.getItem('tempora-' + id) === '1';
        } catch (e) { return !!gone[id]; }
    }
    function dismiss(id) { gone[id] = true; seen(id, true); }
    function now() { return Date.now() / 1000; }
    function inside(start, end) { var t = now(); return t >= +start && t < +end + 1; }

    var notices = [].slice.call(d.querySelectorAll('.tempora-notice'));
    var popups = [].slice.call(d.querySelectorAll('.tempora-popup'));

    notices.slice().reverse().forEach(function (n) {
        // Temas sin wp_body_open: se imprime al final y se sube al principio.
        if (n.classList.contains('is-bar') && n.parentNode.dataset.late) { d.body.insertBefore(n, d.body.firstChild); }
        n.querySelector('.tempora-close').addEventListener('click', function () { dismiss(n.dataset.id); update(); });
    });
    popups.forEach(function (p) {
        function close() { if (p.open) { p.close(); } }
        p.querySelector('.tempora-close').addEventListener('click', close);
        p.addEventListener('click', function (e) { if (e.target === p) { close(); } });
        p.addEventListener('close', function () { dismiss(p.dataset.id); });
    });

    function count(n) {
        var box = n.querySelector('.tempora-count');
        if (!box) { return; }
        var left = Math.max(0, Math.floor(+n.dataset.end + 1 - now()));
        [Math.floor(left / 86400), Math.floor(left / 3600) % 24, Math.floor(left / 60) % 60, left % 60].forEach(function (v, i) {
            var b = box.children[i].firstElementChild, t = i ? ('0' + v).slice(-2) : String(v);
            if (b.textContent !== t) { b.textContent = t; }
        });
    }

    var running = {}, paused = seen('pausa'), button = null;

    function effects() {
        if (calm || !w.TemporaEffects) { return; }
        var lasting = 0;
        data.effects.forEach(function (e) {
            var on = inside(e.start, e.end);
            if (e.mode === 'micro') {
                if (on && !seen('m-' + e.id)) {
                    dismiss('m-' + e.id);
                    var once = w.TemporaEffects.stage(e.type);
                    if (once) { setTimeout(once.end, e.duration); }
                }
                return;
            }
            if (on && !running[e.id] && !paused) { running[e.id] = w.TemporaEffects.stage(e.type); }
            if (!on && running[e.id]) { running[e.id].end(); delete running[e.id]; }
            if (on) { lasting++; }
        });
        if (lasting && !button) {
            button = d.createElement('button');
            button.type = 'button';
            button.className = 'tempora-pause';
            button.addEventListener('click', function () {
                paused = !paused;
                try { if (paused) { sessionStorage.setItem('tempora-pausa', '1'); } else { sessionStorage.removeItem('tempora-pausa'); } } catch (e) { /* sin almacenamiento */ }
                Object.keys(running).forEach(function (id) { if (paused) { running[id].end(); delete running[id]; } });
                label(); effects();
            });
            d.body.appendChild(button);
            label();
        }
        if (button) { button.hidden = !lasting; }
    }
    function label() { button.textContent = paused ? data.text.resume : data.text.pause; }

    function update() {
        notices.forEach(function (n) {
            n.hidden = seen(n.dataset.id) || !inside(n.dataset.start, n.dataset.end);
            if (!n.hidden) { count(n); }
        });
        popups.forEach(function (p) {
            var on = inside(p.dataset.start, p.dataset.end);
            if (on && !p.open && !seen(p.dataset.id) && p.showModal && !d.querySelector('dialog[open]')) { p.showModal(); }
            if (!on && p.open) { p.close(); }
        });
        effects();
    }

    /* Compras que quedan: se pregunta siempre, porque la página puede venir de una caché. */
    var left = [].slice.call(d.querySelectorAll('[data-tempora-left]'));
    if (left.length && w.fetch) {
        w.fetch(data.left, { cache: 'no-store' }).then(function (r) { return r.json(); }).then(function (all) {
            left.forEach(function (n) {
                var many = all[n.dataset.temporaLeft];
                if (many === 0 || many === undefined) { n.parentNode.hidden = true; return; }
                n.textContent = many === 1 ? data.text.one : data.text.many.replace('%d', many);
            });
        }).catch(function () { /* sin el número, el resto de la frase sigue siendo verdad */ });
    }

    update();
    setInterval(update, 1000);
})(window, document);
