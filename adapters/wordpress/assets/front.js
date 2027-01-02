/* Tempora en la web. Las fechas las calcula el núcleo; aquí solo se respetan, por si la página viene de una caché. */
(function (w, d) {
    'use strict';

    var data = w.TemporaData || { effects: [], text: {} };
    var calm = w.matchMedia && w.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var gone = {};

    function seen(id, set) {
        // «Ver en la web»: se puede repetir cuantas veces se quiera.
        if (data.preview) { return !!gone[id]; }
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

    /* «Solo para quien lee en…»: los idiomas del navegador de esta visita. No se guarda ni se envía. */
    var nav = w.navigator || {};
    var tongues = (nav.languages && nav.languages.length ? [].slice.call(nav.languages) : [nav.language || '']).map(function (l) { return String(l).toLowerCase(); });
    function speaks(langs) {
        var list = typeof langs === 'string' ? langs.split(' ') : (langs || []);
        if (data.preview || !list.length || !list[0]) { return true; }
        return list.some(function (code) {
            var names = code === 'no' ? ['no', 'nb', 'nn'] : [code];
            return tongues.some(function (t) { return names.some(function (c) { return t === c || t.indexOf(c + '-') === 0; }); });
        });
    }
    notices = notices.filter(function (n) { return speaks(n.dataset.langs); });
    popups = popups.filter(function (p) { return speaks(p.dataset.langs); });
    data.effects = (data.effects || []).filter(function (e) { return speaks(e.langs); });

    notices.slice().reverse().forEach(function (n) {
        // Temas sin wp_body_open: se imprime al final y se sube al principio.
        if (n.classList.contains('is-bar') && n.parentNode.dataset.late) { d.body.insertBefore(n, d.body.firstChild); }
        n.querySelector('.tempora-close').addEventListener('click', function () { dismiss(n.dataset.id); update(); });
    });
    popups.forEach(function (p) {
        function close() { if (p.open) { p.close(); } }
        p.querySelector('.tempora-close').addEventListener('click', close);
        p.addEventListener('click', function (e) { if (e.target === p) { close(); } });
        p.addEventListener('close', function () { dismiss(p.dataset.id); update(); });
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

    /* Los dibujos de los efectos: se piden una vez, con la página ya cargada y el navegador libre. */
    var asked = false, broken = !data.draw;
    function fetchEffects() {
        if (asked || broken) { return; }
        asked = true;
        function ask() {
            var s = d.createElement('script');
            s.src = data.draw;
            s.onload = function () { broken = !w.TemporaEffects; update(); };
            s.onerror = function () { broken = true; update(); };
            d.body.appendChild(s);
        }
        function idle() { if (w.requestIdleCallback) { w.requestIdleCallback(ask, { timeout: 2000 }); } else { setTimeout(ask, 200); } }
        if (d.readyState === 'complete') { idle(); } else { w.addEventListener('load', idle); }
    }

    /* Campañas: cada cosa espera a que acabe la anterior. Solo hacen esperar el efecto breve y la ventana. */
    var playing = {}, unknown = false, steps = [];
    function all(n, sel) { return [].slice.call(n.querySelectorAll(sel)); }
    /* 'yes' si el texto está completo, 'wait' si falta el número de compras, 'no' si no quedan o no se sabe. */
    function known(n) {
        var need = all(n, '[data-tempora-n]');
        if (need.some(function (s) { return s.dataset.out; })) { return 'no'; }
        return need.every(function (s) { return s.textContent; }) ? 'yes' : unknown ? 'no' : 'wait';
    }
    data.effects.forEach(function (e) {
        if (e.camp && e.mode === 'micro') {
            steps.push({ camp: e.camp, step: e.step, done: function () { return calm || broken || !inside(e.start, e.end) || (seen('m-' + e.id) && !playing[e.id]); } });
        }
    });
    popups.forEach(function (p) {
        if (p.dataset.camp) {
            steps.push({ camp: p.dataset.camp, step: +p.dataset.step, done: function () { return !p.open && (!p.showModal || !inside(p.dataset.start, p.dataset.end) || seen(p.dataset.id) || known(p) === 'no'); } });
        }
    });
    function turn(camp, step) {
        return !camp || steps.every(function (s) { return s.camp !== camp || s.step >= +step || s.done(); });
    }

    var running = {}, paused = seen('pausa'), button = null;

    function effects() {
        if (calm || broken) { return; }
        var lasting = 0, ready = !!w.TemporaEffects, taken = {};
        data.effects.forEach(function (e) {
            var on = inside(e.start, e.end) && turn(e.camp, e.step);
            // Dos fuegos artificiales a la vez son uno repetido: se queda el primero mientras dure.
            var key = e.mode + ':' + e.type;
            if (on && taken[key] && taken[key] !== e.id) { on = false; } else if (on) { taken[key] = e.id; }
            if (e.mode === 'micro') {
                if (on && !seen('m-' + e.id)) {
                    if (!ready) { fetchEffects(); return; }
                    dismiss('m-' + e.id);
                    var once = w.TemporaEffects.stage(e.type);
                    if (once) { playing[e.id] = true; setTimeout(function () { once.end(); delete playing[e.id]; update(); }, e.duration); }
                }
                return;
            }
            if (on && !running[e.id] && !paused && !ready) { fetchEffects(); }
            if (on && !running[e.id] && !paused && ready) { running[e.id] = w.TemporaEffects.stage(e.type); }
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
    /* Los textos van también en la página (#tempora-text) para que los traduzcan los traductores de webs,
       que no tocan los datos de los scripts. Si falta o llega roto, se usan los de TemporaData. */
    function word(k) {
        var el = d.querySelector('#tempora-text [data-k="' + k + '"]'), t = el ? el.textContent.trim() : '';
        if (!t || (k === 'many' && t.indexOf('%d') < 0)) { return data.text[k]; }
        return t;
    }
    function label() { button.textContent = paused ? word('resume') : word('pause'); }

    /* Cabeceras fijas (Divi, el menú de Moodle y otras): mientras la barra se ve, bajan lo que ocupa para no taparla. */
    var bars = notices.filter(function (n) { return n.classList.contains('is-bar'); }), heads = [];
    if (bars.length) { heads = all(d, '#top-header, #main-header, body header, .navbar.fixed-top').filter(function (h) { return !h.closest('.tempora-notice, .tempora-popup'); }); }
    function clear() {
        if (!heads.length) { return; }
        var end = 0, top = null, moved = [];
        bars.forEach(function (n) { if (!n.hidden) { end = Math.max(end, n.getBoundingClientRect().bottom); } });
        heads.map(function (h) {
            var place = w.getComputedStyle(h).position, box = h.getBoundingClientRect(), by = h.temporaBy || 0;
            return { el: h, free: place === 'fixed' || place === 'absolute', top: box.top - by, bottom: box.bottom - by, wide: box.width > w.innerWidth * 0.6 };
        }).sort(function (a, b) { return a.top - b.top; }).forEach(function (h) {
            // Una dentro de otra ya baja con ella. Si hay dos seguidas, bajan las dos.
            if (!h.free || !h.wide || h.top >= end || moved.some(function (m) { return m.contains(h.el); })) { return; }
            if (top === null) { top = h.top; }
            end = Math.max(end, h.bottom + 1);
            moved.push(h.el);
        });
        end = 0;
        bars.forEach(function (n) { if (!n.hidden) { end = Math.max(end, n.getBoundingClientRect().bottom); } });
        heads.forEach(function (h) {
            var by = moved.indexOf(h) < 0 ? 0 : Math.max(0, Math.round(end - top));
            if (by === (h.temporaBy || 0)) { return; }
            h.temporaBy = by;
            if (by) { h.style.setProperty('margin-top', by + 'px', 'important'); } else { h.style.removeProperty('margin-top'); }
        });
    }
    if (heads.length) {
        w.addEventListener('scroll', clear, { passive: true });
        w.addEventListener('resize', clear);
        w.addEventListener('load', clear);
    }

    /* Barras fijas abajo (los menús de móvil y otras): el botón de parar, las tarjetas y el horario suben para no taparlas.
       La misma pieza está en hours.js; la que carga primero se queda. */
    var liftSoon = w.TemporaLift || (w.TemporaLift = (function () {
        var lifted = '', busy = false, mine = '.tempora-pause, .tempora-notice, .tempora-popup, .tempora-hours, .tempora-effect, .tempora-aside-box, .tempora-hush';
        function lift() {
            busy = false;
            if (!d.elementsFromPoint || !d.body) { return; }
            var h = w.innerHeight, most = 0;
            [8, w.innerWidth / 2, w.innerWidth - 8].forEach(function (x) {
                d.elementsFromPoint(x, h - 3).forEach(function (el) {
                    if (el.closest(mine)) { return; }
                    for (var n = el; n && n !== d.body && n !== d.documentElement; n = n.parentElement) {
                        var pos = w.getComputedStyle(n).position;
                        if (pos === 'fixed' || pos === 'sticky') {
                            var r = n.getBoundingClientRect();
                            if (r.width > w.innerWidth * 0.5 && r.top > h * 0.5 && r.bottom >= h - 4) { most = Math.max(most, h - r.top); }
                            return;
                        }
                    }
                });
            });
            var v = Math.round(most) + 'px';
            if (v !== lifted) { lifted = v; d.documentElement.style.setProperty('--tempora-lift', v); }
        }
        function soon() { if (!busy) { busy = true; (w.requestAnimationFrame || setTimeout)(lift); } }
        w.addEventListener('resize', soon);
        w.addEventListener('scroll', soon, { passive: true });
        w.addEventListener('load', soon);
        setInterval(soon, 1500);
        soon();
        return soon;
    })());

    /* «Un aviso cada vez»: de los que tocan, sale el de más prioridad; si empatan, uno distinto en cada visita.
       El elegido no cambia en esta página; si se cierra, el siguiente sale en la próxima. */
    var rank = { high: 0, normal: 1, low: 2 }, chosen = null, spin = 0;
    if (data.one) {
        try { spin = +sessionStorage.getItem('tempora-turno') || 0; if (!spin) { spin = 1 + Math.floor(Math.random() * 997); sessionStorage.setItem('tempora-turno', String(spin)); } } catch (e) { spin = 1 + Math.floor(Math.random() * 997); }
    }
    function mix(id) { var h = spin; for (var i = 0; i < id.length; i++) { h = (h * 31 + id.charCodeAt(i)) % 1000003; } return h; }
    function pick(list) {
        if (chosen && (chosen.open || list.indexOf(chosen) >= 0)) { return chosen; }
        list.sort(function (a, b) {
            return (rank[a.dataset.prio] === undefined ? 1 : rank[a.dataset.prio]) - (rank[b.dataset.prio] === undefined ? 1 : rank[b.dataset.prio]) || mix(a.dataset.id) - mix(b.dataset.id);
        });
        return list[0] || null;
    }
    var closedThisVisit = false;

    function update() {
        var ready = [];
        notices.forEach(function (n) {
            var on = !seen(n.dataset.id) && inside(n.dataset.start, n.dataset.end) && known(n) === 'yes' && turn(n.dataset.camp, n.dataset.step);
            n.temporaOn = on;
            if (on) { ready.push(n); }
        });
        popups.forEach(function (p) {
            var on = inside(p.dataset.start, p.dataset.end) && known(p) === 'yes';
            p.temporaOn = on;
            if (p.open || (on && turn(p.dataset.camp, p.dataset.step) && !seen(p.dataset.id) && p.showModal)) { ready.push(p); }
        });
        if (data.one) {
            // Cerrado el elegido, no sale otro en esta página.
            if (chosen && seen(chosen.dataset.id)) { closedThisVisit = true; }
            chosen = closedThisVisit ? chosen : pick(ready);
        }
        notices.forEach(function (n) {
            n.hidden = !n.temporaOn || (data.one && n !== chosen) || (data.one && closedThisVisit);
            if (!n.hidden) { count(n); grapes(n); }
        });
        popups.forEach(function (p) {
            var may = !data.one || (p === chosen && !closedThisVisit);
            if (may && p.temporaOn && !p.open && turn(p.dataset.camp, p.dataset.step) && !seen(p.dataset.id) && p.showModal && !d.querySelector('dialog[open]')) { p.showModal(); }
            if (!p.temporaOn && p.open) { p.close(); }
        });
        clear();
        effects();
        liftSoon();
    }

    /* El guiño: tres toques seguidos en una cuenta atrás. Sale una vez por visita y se descarga en ese momento. */
    var eggs = null;
    function withEgg(go) {
        if (w.TemporaEgg) { go(); return; }
        if (eggs) { eggs.push(go); return; }
        eggs = [go];
        var s = d.createElement('script');
        s.src = data.egg.src;
        s.onload = function () { eggs.forEach(function (f) { f(); }); };
        d.body.appendChild(s);
    }
    /* Las doce uvas: en España, una por segundo al acabar el año. Solo si una cuenta atrás termina entonces. */
    function grapes(n) {
        if (!data.egg || !n.querySelector('.tempora-count')) { return; }
        var end = +n.dataset.end + 1, at = new Date(end * 1000), left = Math.floor(end - now());
        // De medianoche en medianoche, sea cual sea la zona de la web.
        if (left > 40 || at.getUTCMinutes() % 15 || Math.abs(at - Date.UTC(new Date(at.getTime() + 432e5).getUTCFullYear(), 0, 1)) > 504e5) { return; }
        withEgg(function () { w.TemporaEgg.grapes(end, data.egg.year, calm); });
    }

    if (data.egg) {
        var taps = 0, tapped = 0;
        d.addEventListener('click', function (e) {
            var box = e.target.closest && e.target.closest('.tempora-count');
            if (!box) { return; }
            taps = e.timeStamp - tapped < 700 ? taps + 1 : 1; tapped = e.timeStamp;
            if (taps < 3 || seen('guino')) { return; }
            taps = 0;
            if (!data.preview) { dismiss('guino'); }
            w.getSelection().removeAllRanges();
            var hour = new Date().getHours(), say = hour > 18 && hour < 21 ? data.egg.say.concat(data.egg.dusk, data.egg.dusk) : data.egg.say;
            withEgg(function () { w.TemporaEgg(say, calm); });
            if (calm) { return; }
            // Las cifras se vuelven locas menos de medio segundo.
            var n = 0, mad = setInterval(function () {
                all(box, 'b').forEach(function (b, i) { b.textContent = [1985, 14, 88, 92, 2077, 19, 42, '07', 1492, 21, 12, 59][(n * 5 + i) % 12]; });
                if (++n > 4) { clearInterval(mad); update(); }
            }, 90);
        });
    }

    /* Compras que quedan: se pregunta siempre, porque la página puede venir de una caché. */
    var left = all(d, '[data-tempora-left]'), numbers = all(d, '[data-tempora-n]');
    if ((left.length || numbers.length) && w.fetch) {
        w.fetch(data.left, { cache: 'no-store' }).then(function (r) { return r.json(); }).then(function (counts) {
            left.forEach(function (n) {
                var many = counts[n.dataset.temporaLeft];
                if (many === 0 || many === undefined) { n.parentNode.hidden = true; return; }
                n.textContent = many === 1 ? word('one') : word('many').replace('%d', many);
            });
            numbers.forEach(function (n) {
                var many = counts[n.dataset.temporaN];
                if (many) { n.textContent = many; } else { n.dataset.out = '1'; }
            });
            update();
        }).catch(function () {
            // La ficha sigue diciendo la verdad sin el número; un cartel que lo necesita no sale.
            unknown = true; update();
        });
    } else { unknown = true; }

    update();
    setInterval(update, 1000);
})(window, document);
