/* Tempora, asistente. Sin este archivo el formulario se ve entero y funciona igual. */
(function (d) {
    'use strict';

    var root = d.querySelector('.tw');
    if (!root) { return; }
    var all = function (sel, from) { return [].slice.call((from || root).querySelectorAll(sel)); };
    var calm = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var L = window.TemporaWizard;

    /* Paso 1: los países de la lista están todos en el hemisferio norte. */
    var country = d.getElementById('tw-country');
    if (country) {
        country.addEventListener('change', function () { if (country.value) { d.getElementById('tw-hemisphere').value = 'north'; } });
        // El calendario solo ofrece los de la religión elegida; sin religión, no hace falta.
        var faith = d.getElementById('tw-faith'), cal = d.getElementById('tw-region');
        if (faith && cal) {
            var fit = function () {
                var groups = all('optgroup', cal), mine = groups.filter(function (g) { return g.dataset.faith.split(' ').indexOf(faith.value) >= 0; });
                groups.forEach(function (g) { g.hidden = g.disabled = mine.indexOf(g) < 0; });
                cal.closest('.tp-field').hidden = !mine.length;
                if (mine.length && cal.selectedOptions[0] && cal.selectedOptions[0].parentNode !== mine[0]) { cal.value = mine[0].querySelector('option').value; }
            };
            faith.addEventListener('change', fit);
            fit();
        }
        return;
    }

    var form = root.querySelector('.tw-form'), next = root.querySelector('.tw-next'), send = root.querySelector('.tw-send');
    var back = root.querySelector('.tw-back'), count = root.querySelector('.tw-count'), step = 2;
    function node(tag, cls, text) { var n = d.createElement(tag); if (cls) { n.className = cls; } if (text) { n.textContent = text; } return n; }
    function picked() { return all('[data-pick]:checked').map(function (x) { return x.dataset.pick; }); }
    function edit(id) { return root.querySelector('[data-edit="' + id + '"]'); }
    function field(box, key) { return box.querySelector('[name$="][' + key + ']"]'); }
    function day(value, plus, opts) {
        var t = Date.parse(value + 'T00:00:00Z');
        return isNaN(t) ? '…' : new Date(t + (plus || 0) * 864e5).toLocaleDateString(d.documentElement.lang || 'en', Object.assign({ timeZone: 'UTC', day: 'numeric', month: 'long' }, opts));
    }

    function draw() {
        all('canvas[data-effect]').forEach(function (c) {
            if (c.dataset.ready || !c.clientWidth) { return; }
            c.dataset.ready = '1';
            var m = window.TemporaEffects.mount(c, c.dataset.effect, { scale: 0.7 });
            m.still();
            if (calm) { return; }
            c.closest('label').addEventListener('mouseenter', m.start);
            c.closest('label').addEventListener('mouseleave', m.stop);
        });
    }

    function sync() {
        var ids = picked();
        // Lo no elegido no se envía ni se valida.
        all('[data-edit]').forEach(function (box) { var on = ids.indexOf(box.dataset.edit) >= 0; box.hidden = !on; box.disabled = !on; });
        count.textContent = ids.length === 0 ? L.none : ids.length === 1 ? L.one : L.many.replace('%d', ids.length);
        next.disabled = ids.length === 0;
    }

    function pieces(box) {
        return all('.tw-pieces li', box).filter(function (li) { return li.querySelector('[type=checkbox]').checked; });
    }

    function fill(box, text) {
        var to = field(box, 'to'), code = box.querySelector('[data-k=code]'), amount = box.querySelector('[data-k=amount]'), max = box.querySelector('[data-k=max]');
        var many = max ? max.value : '';
        // Las llaves valen en inglés y en español.
        [[/\{(back|vuelta)\}/g, to && to.value ? day(to.value, 1) : '…'], [/\{(code|codigo)\}/g, code ? code.value : ''], [/\{(discount|descuento)\}/g, amount ? L.percent.replace('%s', amount.value) : ''], [/\{(orders|compras|left|quedan)\}/g, many]].forEach(function (x) {
            text = text.replace(x[0], function () { return x[1]; });
        });
        return text;
    }

    function preview(box, li) {
        var area = box.querySelector('.tp-preview');
        if (!area) { return; }
        var texts = pieces(box).filter(function (x) { return x.querySelector('[data-k=text]'); });
        li = li && texts.indexOf(li) >= 0 ? li : texts[0];
        if (!li) { area.replaceChildren(); return; }
        var what = li.dataset.what, popup = what === 'popup', color = field(box, 'color').value;
        function text(key) { var f = li.querySelector('[data-k=' + key + ']'); return f ? fill(box, f.value) : ''; }
        var n = node('div', popup ? 'tempora-popup' : 'tempora-notice is-' + li.dataset.look);
        n.style.setProperty('--tp-bg', color); n.style.setProperty('--tp-ink', window.TemporaEffects.ink(color));
        n.appendChild(node(popup ? 'h2' : 'p', '', text('text')));
        if (popup && text('detail')) { n.appendChild(node('p', '', text('detail'))); }
        if (what === 'countdown') {
            var c = node('div', 'tempora-count');
            ['12', '08', '45', '30'].forEach(function (v, i) { var s = node('span'); s.appendChild(node('b', '', v)); s.appendChild(d.createTextNode(L.units[i])); c.appendChild(s); });
            n.appendChild(c);
        }
        if (field(box, 'url').value) { n.appendChild(node('span', 'tempora-go', L.more)); }
        n.appendChild(node('span', 'tempora-close', '×'));
        area.replaceChildren(n);
    }

    function check(box) {
        var from = field(box, 'from'), to = field(box, 'to');
        if (to) {
            from.required = to.required = true;
            to.setCustomValidity(from.value && to.value && to.value < from.value ? L.order : '');
        }
        all('.tw-pieces li', box).forEach(function (li) {
            var on = li.querySelector('[type=checkbox]').checked;
            li.classList.toggle('is-off', !on);
            all('[data-k]', li).forEach(function (f) { f.disabled = !on; f.required = ['detail', 'max', 'each'].indexOf(f.dataset.k) < 0; });
        });
    }

    all('[data-edit]').forEach(function (box) {
        function update(e) { check(box); preview(box, e && e.target.closest('li')); }
        box.addEventListener('input', update);
        box.addEventListener('focusin', update);
        update();
    });

    function summary() {
        var area = root.querySelector('.tw-summary'), packs = [], list = node('ul');
        picked().forEach(function (id) {
            var box = edit(id), from = field(box, 'from'), rows = pieces(box);
            if (!rows.length) { return; }
            var li = node('li'), inner = node('ul');
            li.appendChild(node('strong', '', box.querySelector('legend').textContent));
            rows.forEach(function (row) {
                var dates = row.querySelector('.tw-when').textContent, t = row.querySelector('[data-k=text]'), money = all('[data-k=code],[data-k=amount]', row).map(function (f) { return f.value; }).join(', '), page = row.querySelector('[data-k=page]'), tag = row.querySelector('[data-k=tag]'), item = node('li');
                if (from) { dates = day(from.value, 0, { month: 'short', year: 'numeric' }) + ' – ' + day(field(box, 'to').value, 0, { month: 'short', year: 'numeric' }) + (field(box, 'yearly').checked ? ', ' + L.yearly : ''); }
                item.appendChild(node('span', '', row.querySelector('strong').textContent + (t ? ': ' + fill(box, t.value) : money ? ': ' + L.percent.replace('%s', money) : page ? ': ' + page.selectedOptions[0].textContent : tag ? ': ' + tag.value : '')));
                item.appendChild(node('span', 'tw-when', dates));
                inner.appendChild(item);
            });
            li.appendChild(inner); list.appendChild(li);
            box.dataset.packs.split('|').forEach(function (p) { if (p && packs.indexOf(p) < 0) { packs.push(p); } });
        });
        area.hidden = false;
        area.replaceChildren(list.children.length ? list : node('p', '', L.empty));
        if (packs.length) { area.appendChild(node('p', 'tp-help', L.packs.replace('%s', packs.join(', ')))); }
        send.disabled = !list.children.length;
    }

    function go(to, quiet) {
        step = to;
        all('[data-panel]').forEach(function (p) { p.hidden = +p.dataset.panel !== step; });
        all('.tw-steps li').forEach(function (li, i) {
            li.classList.toggle('is-done', i + 1 < step);
            if (i + 1 === step) { li.setAttribute('aria-current', 'step'); } else { li.removeAttribute('aria-current'); }
        });
        next.hidden = step === 4; send.hidden = step !== 4; count.hidden = step !== 2;
        sync();
        if (step === 4) { summary(); }
        draw();
        if (!quiet) { root.querySelector('[data-panel="' + step + '"] h2').focus({ preventScroll: true }); window.scrollTo(0, 0); }
    }

    form.addEventListener('change', sync);
    next.addEventListener('click', function () { if (step === 2 || form.reportValidity()) { go(step + 1); } });
    back.addEventListener('click', function (e) { if (step > 2) { e.preventDefault(); go(step - 1); } });
    // Intro en un campo avanza; no envía antes de tiempo.
    form.addEventListener('submit', function (e) { if (step !== 4) { e.preventDefault(); next.click(); } });
    go(+form.dataset.step, true);
})(document);
