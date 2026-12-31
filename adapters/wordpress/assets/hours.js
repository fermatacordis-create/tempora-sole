/* Tempora: abierto o cerrado, según la hora de ahora. Los ratos en que se abre vienen calculados del servidor. */
(function (w, d) {
    'use strict';

    function tick(box) {
        var data = box.data, t = data.text, now = Date.now() / 1000, day = -1, open = null, next = null;
        data.days.forEach(function (at, i) { if (at <= now) { day = i; } });
        data.opens.forEach(function (o) {
            if (now >= o[0] && now < o[1]) { open = o; }
            if (!next && o[0] > now) { next = o; }
        });
        // Página guardada hace demasiado tiempo: no se afirma nada.
        if (day < 0 || day === data.days.length - 1 || (!open && !next && data.opens.length)) { return; }

        var text = t.closed;
        if (open) {
            text = open[1] - now < 86400 ? t.until.replace('%s', open[3]) : t.open;
        } else if (next) {
            var far = next[4] - day, name = data.names[(data.first - 1 + next[4]) % 7];
            text = t.next.replace('%1$s', far === 0 ? t.today : far === 1 ? t.tomorrow : t.on.replace('%s', far < 7 ? name : next[5])).replace('%2$s', next[2]);
        }
        if (box.now.textContent !== text) { box.now.textContent = text; }
        box.el.classList.toggle('is-open', !!open);
        box.el.classList.toggle('is-closed', !open);
        if (box.note) { box.note.hidden = !!open; }

        var weekday = (data.first - 1 + day) % 7 + 1;
        box.rows.forEach(function (row) {
            var on = +row.dataset.day === weekday, cell = row.lastElementChild;
            row.usual = row.usual || cell.textContent;
            row.classList.toggle('is-today', on);
            if (on) { row.setAttribute('aria-current', 'date'); } else { row.removeAttribute('aria-current'); }
            cell.textContent = on && data.other[day] ? data.other[day] : row.usual;
        });
        var left = box.changes.filter(function (li) { li.hidden = now >= +li.dataset.until; return !li.hidden; });
        if (box.changes.length) { box.changes[0].closest('.tempora-changes').hidden = !left.length; }
    }

    var boxes = [].map.call(d.querySelectorAll('.tempora-hours[data-hours]'), function (el) {
        return {
            el: el, data: JSON.parse(el.dataset.hours), now: el.querySelector('[data-now]'), note: el.querySelector('.tempora-note'),
            rows: [].slice.call(el.querySelectorAll('[data-day]')), changes: [].slice.call(el.querySelectorAll('[data-until]'))
        };
    });
    function all() { boxes.forEach(tick); }
    all();
    setInterval(all, 15000);
    d.addEventListener('visibilitychange', function () { if (!d.hidden) { all(); } });

    boxes.forEach(function (box) {
        if (box.el.tagName !== 'DETAILS') { return; }
        d.addEventListener('click', function (e) { if (box.el.open && !box.el.contains(e.target)) { box.el.open = false; } });
        box.el.addEventListener('keydown', function (e) { if (e.key === 'Escape' && box.el.open) { box.el.open = false; box.el.firstElementChild.focus(); } });
    });

    if (d.querySelector('.tempora-hours.is-float')) {
        /* Barras fijas abajo (los menús de móvil y otras): el horario flotante sube para no taparlas.
           La misma pieza está en front.js; la que carga primero se queda. */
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
    }
})(window, document);
