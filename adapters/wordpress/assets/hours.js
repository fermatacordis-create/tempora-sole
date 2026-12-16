/* Tempora: abierto o cerrado, según la hora de ahora. Los ratos en que se abre vienen calculados del servidor. */
(function (d) {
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
})(document);
