/* Buscador de productos para los sistemas que no traen uno. La lista de siempre sigue debajo: es la que se envía. */
(function (d) {
    'use strict';

    function node(tag, cls, text) { var n = d.createElement(tag); if (cls) { n.className = cls; } if (text) { n.textContent = text; } return n; }

    [].forEach.call(d.querySelectorAll('.tempora-kit select.tp-picker'), function (list) {
        var box = node('div', 'tp-pick'), chosen = node('ul', 'tp-pick-chosen'), input = node('input'), found = node('ul', 'tp-pick-found'), wait, last = 0;
        input.type = 'search'; input.id = list.id; input.autocomplete = 'off'; input.placeholder = list.dataset.placeholder;
        list.removeAttribute('id'); list.hidden = true; found.hidden = true;
        found.setAttribute('role', 'status');
        box.append(chosen, input, found); list.after(box);

        function draw() {
            chosen.replaceChildren.apply(chosen, [].map.call(list.options, function (o) {
                var li = node('li', '', o.textContent), x = node('button', '', '×');
                x.type = 'button'; x.setAttribute('aria-label', list.dataset.remove + ': ' + o.textContent);
                x.addEventListener('click', function () { o.remove(); draw(); changed(); input.focus(); });
                li.appendChild(x);
                return li;
            }));
        }
        function changed() { list.dispatchEvent(new Event('change', { bubbles: true })); }
        function close() { found.hidden = true; found.replaceChildren(); }
        function show(items) {
            var fresh = items.filter(function (p) { return ![].some.call(list.options, function (o) { return o.value === String(p.id); }); });
            found.replaceChildren.apply(found, fresh.length === 0 ? [node('li', 'tp-help', list.dataset.none)] : fresh.map(function (p) {
                var li = node('li'), b = node('button', '', p.name);
                b.type = 'button';
                b.addEventListener('click', function () { list.add(new Option(p.name, p.id, true, true)); input.value = ''; close(); draw(); changed(); input.focus(); });
                li.appendChild(b);
                return li;
            }));
            found.hidden = false;
        }
        input.addEventListener('input', function (e) {
            e.stopPropagation();
            clearTimeout(wait);
            var text = input.value.trim(), turn = ++last;
            if (text.length < 2) { close(); return; }
            wait = setTimeout(function () {
                var url = new URL(list.dataset.search, location.href);
                url.searchParams.set('tempora_search', text);
                fetch(url, { credentials: 'same-origin', headers: { Accept: 'application/json' } })
                    .then(function (r) { return r.json(); })
                    .then(function (items) { if (turn === last) { show(items); } }, function () { if (turn === last) { close(); } });
            }, 250);
        });
        box.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') { close(); input.focus(); }
            if (e.key === 'Enter' && e.target === input) { e.preventDefault(); var b = found.querySelector('button'); if (b) { b.focus(); } }
        });
        d.addEventListener('click', function (e) { if (!box.contains(e.target)) { close(); } });
        draw();
    });
})(document);
