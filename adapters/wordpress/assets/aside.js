/* Tempora: lo que dice la web. Un comentario suelto, otros para quien se queda y, en las fichas de producto, la escalera de la paciencia. */
(function (w, d) {
    'use strict';

    var all = w.TemporaAside || {}, data = all.product, mood = all.mood, busy = false, muted = false;
    try { muted = !!localStorage.getItem('tempora-silencio'); } catch (e) { /* Sin memoria, se sigue. */ }
    if (muted) { return; }

    /* Las frases van también en la página (.tempora-lines) para que las traduzcan los traductores de webs, que no tocan
       los datos de los guiones. Si una falta o ha perdido el hueco del número, se queda la original. */
    [].forEach.call(d.querySelectorAll('.tempora-lines [data-k]'), function (el) {
        var path = el.getAttribute('data-k').split('.'), last = path.pop();
        var list = path.reduce(function (o, k) { return o && o[k]; }, all), was = list && list[last];
        var text = el.textContent.trim().replace(/[%\u066a\uff05]\s?([sd])(?![a-z])/gi, function (m, k) { return '%' + k.toLowerCase(); });
        var gap = typeof was === 'string' && was.match(/%[sd]/);
        if (typeof was === 'string' && text && (!gap || text.indexOf(gap[0]) >= 0)) { list[last] = text; }
    });

    function store(key, value) {
        try {
            if (value !== undefined) { sessionStorage.setItem('tempora-' + key, value); }
            return sessionStorage.getItem('tempora-' + key);
        } catch (e) { return null; }
    }
    // Cuatro frases por visita como mucho, y nunca dos en minuto y medio.
    function occupied() {
        var a = d.activeElement;
        return busy || muted || +store('dichas') > 3 || Date.now() - store('ultima') < 90000 || d.querySelector('dialog[open]') || (a && (/^(INPUT|TEXTAREA|SELECT)$/.test(a.tagName) || a.isContentEditable));
    }
    // Un aviso de cookies o una ventana abierta va primero: la frase espera a que se cierre.
    function covered() {
        if (!d.elementFromPoint) { return false; }
        var h = w.innerHeight, x = w.innerWidth / 2, side = Math.min(170, x - 24);
        return [h / 4, h / 2, h * 0.75, h - 170, h - 110].some(function (y) {
            return [x, x - side, x + side].some(function (at) {
                for (var n = d.elementFromPoint(at, y); n && n !== d.body && n !== d.documentElement; n = n.parentElement) {
                    if (/(^|\s)tempora-/.test(n.getAttribute('class') || '')) { return false; }
                    // Hay webs enteras dentro de una caja fija: eso no es un aviso.
                    if (w.getComputedStyle(n).position === 'fixed') { return !n.querySelector('main, [role="main"], h1'); }
                }
                return false;
            });
        });
    }
    // Encima de la barra fija de abajo, del botón de parar y del horario, si coinciden con el bocadillo.
    function floor() {
        var up = Math.max(92, (parseInt(d.documentElement.style.getPropertyValue('--tempora-lift'), 10) || 0) + 28);
        var half = Math.min(210, w.innerWidth / 2 - 14), x = w.innerWidth / 2;
        [].forEach.call(d.querySelectorAll('.tempora-pause, .tempora-hours'), function (el) {
            var r = el.getBoundingClientRect();
            if (r.width && w.getComputedStyle(el).position === 'fixed' && r.top > w.innerHeight / 2 && r.right > x - half && r.left < x + half) { up = Math.max(up, Math.round(w.innerHeight - r.top) + 18); }
        });
        return up;
    }
    function pick(list) { return list[Math.floor(Math.random() * list.length)]; }

    /* Un comentario a los 20 segundos, según la hora de quien mira, y otro para quien se queda 5 minutos, 45 o dos horas.
       Solo cuenta el tiempo con la pestaña a la vista. En una ficha con escalera se cuenta, pero habla la escalera. */
    if (mood) {
        var been = +store('visita') || 0, said = +(store('voz') || -1), clock = setInterval(function () {
            if (d.hidden) { return; }
            store('visita', ++been);
            var level = been < 20 ? -1 : been < 300 ? 0 : been < 2700 ? 1 : been < 7200 ? 2 : 3;
            if (data || level <= said || occupied() || covered()) { return; }
            store('voz', said = level);
            var now = new Date(), h = now.getHours();
            // Lo que celebra hoy la Iglesia, si la web habla con los santos: el día lo dice este reloj, no el de la caché.
            var today = mood.day && mood.day[now.getFullYear() + '-' + ('0' + (now.getMonth() + 1)).slice(-2) + '-' + ('0' + now.getDate()).slice(-2)];
            var list = level ? mood.stay[level - 1] : today && h >= 6 ? [today] : h < 6 ? mood.night : now.getDay() % 6 ? mood.any : mood.weekend.concat(mood.any);
            say(pick(list).replace('%s', level ? Math.floor(been / 60) : h + ':' + ('0' + now.getMinutes()).slice(-2)));
        }, 1000);
        // Quien envía un formulario o compra ya sabe a qué ha venido: no se le dice nada más.
        var hush = function () { clearInterval(clock); store('voz', 9); };
        d.addEventListener('submit', hush, true);
        d.addEventListener('click', function (e) { if (e.target.closest && e.target.closest('.add_to_cart_button, .single_add_to_cart_button, [data-button-action="add-to-cart"], [data-block-name*="add-to-cart"]')) { hush(); } }, true);
    }

    /* La escalera. Cuenta solo mientras el precio está a la vista y la pestaña, activa. */
    var price = d.querySelector('.product .summary .price, .wp-block-woocommerce-product-price, .wc-block-components-product-price, .et_pb_wc_price .price, .product .price');
    if (!data || !price || !w.IntersectionObserver) { return; }

    var time = +store('rato-' + data.id) || 0, shown = {}, sight = false, last = 0, timer = 0;

    // Quien ya está comprando o escribiendo no necesita comentarios.
    function enough() { clearInterval(timer); watch.disconnect(); }
    d.addEventListener('click', function (e) { if (e.target.closest && e.target.closest('form.cart, .add_to_cart_button, .single_add_to_cart_button, [data-block-name*="add-to-cart"]')) { enough(); } }, true);
    var watch = new IntersectionObserver(function (seen) { sight = seen[seen.length - 1].isIntersecting; }, { threshold: 0.5 });
    watch.observe(price);
    timer = setInterval(function () {
        var now = Date.now(), dt = Math.min(2, (now - (last || now)) / 1000);
        last = now;
        if (!sight || d.hidden) { return; }
        time += dt;
        store('rato-' + data.id, Math.round(time));
        if (occupied() || covered()) { return; }
        var step = -1;
        data.steps.forEach(function (s, i) { if (time >= s.after) { step = i; } });
        if (step < 0 || shown[step] || store('paciencia-' + step)) { return; }
        // Un escalón por visita, sea cual sea el producto. Los de abajo ya no hacen falta.
        for (var i = 0; i <= step; i++) { shown[i] = true; store('paciencia-' + i, 1); }
        tell(data.steps[step]);
    }, 1000);

    function tell(step) {
        var text = pick(step.say).replace('%s', Math.round(time));
        if (!step.left) { say(text); return; }
        busy = true;
        w.fetch(data.stock + (data.stock.indexOf('?') < 0 ? '?' : '&') + 'id=' + data.id, { cache: 'no-store' })
            .then(function (r) { return r.ok ? r.json() : {}; })
            .then(function (now) { say(now.left ? step.left.replace('%d', now.left) : text); })
            .catch(function () { say(text); });
    }
    /* El reloj del bocadillo: marca la hora de quien mira y la aguja larga da una vuelta despacio. */
    function face(calm) {
        var ns = 'http://www.w3.org/2000/svg', svg = d.createElementNS(ns, 'svg'), now = new Date(), m = now.getMinutes();
        function part(name, attrs) { var el = d.createElementNS(ns, name); Object.keys(attrs).forEach(function (k) { el.setAttribute(k, attrs[k]); }); svg.appendChild(el); return el; }
        function hand(y, turn, wide) { return part('line', { x1: 24, y1: 24, x2: 24, y2: y, stroke: '#14213d', 'stroke-width': wide, 'stroke-linecap': 'round', transform: 'rotate(' + turn + ' 24 24)' }); }
        svg.setAttribute('viewBox', '0 0 48 48');
        svg.setAttribute('aria-hidden', 'true');
        svg.style.cssText = 'flex:none;display:block;width:52px;height:52px;max-width:none;margin:0;overflow:visible';
        part('circle', { cx: 24, cy: 24, r: 22, fill: '#ffc23d' });
        part('circle', { cx: 24, cy: 24, r: 17.5, fill: '#fff8e6' });
        [0, 90, 180, 270].forEach(function (a) { part('line', { x1: 24, y1: 9, x2: 24, y2: 11.5, stroke: '#b57900', 'stroke-width': 2, 'stroke-linecap': 'round', transform: 'rotate(' + a + ' 24 24)' }); });
        hand(16, now.getHours() % 12 * 30 + m / 2, 3.4);
        var long = hand(11.5, m * 6, 2.4);
        part('circle', { cx: 24, cy: 24, r: 2.4, fill: '#d9480f' });
        if (!calm && long.animate) {
            long.removeAttribute('transform');
            long.style.transformOrigin = '24px 24px';
            long.animate([{ transform: 'rotate(' + m * 6 + 'deg)' }, { transform: 'rotate(' + (m * 6 + 360) + 'deg)' }], { duration: 8000, fill: 'forwards' });
        }
        return svg;
    }
    function say(text) {
        var calm = w.matchMedia && w.matchMedia('(prefers-reduced-motion: reduce)').matches;
        var box = d.createElement('div'), line = d.createElement('p'), off = d.createElement('button');
        busy = true;
        store('dichas', +store('dichas') + 1);
        store('ultima', Date.now());
        // Un bocadillo con su reloj: lo dice Tempora, no un aviso del sistema. Los colores van aquí para que el tema no los cambie.
        box.className = 'tempora-aside-box';
        box.style.cssText = 'box-sizing:border-box;position:fixed;left:50%;bottom:' + floor() + 'px;z-index:99990;display:flex;align-items:center;gap:14px;width:max-content;max-width:min(420px,calc(100vw - 28px));margin:0;padding:14px 20px 10px 14px;transform:translateX(-50%);border:2px solid #ffc23d;border-radius:24px;background:#1b2a63;background:linear-gradient(125deg,#14213d,#2b3a8c 60%,#6a2c91);color:#fff;text-align:start;box-shadow:0 18px 44px rgba(10,16,30,.42),0 0 0 6px rgba(255,194,61,.18);pointer-events:none';
        var tail = d.createElement('span'), side = d.createElement('div'), clock = face(calm);
        tail.setAttribute('aria-hidden', 'true');
        tail.style.cssText = 'position:absolute;inset-inline-start:34px;bottom:-9px;width:14px;height:14px;transform:rotate(45deg);border:solid #ffc23d;border-width:0 2px 2px 0;background:#17244a';
        side.style.cssText = 'min-width:0;text-align:start!important';
        line.className = 'tempora-aside';
        line.setAttribute('role', 'status');
        line.style.cssText = 'margin:0!important;padding:0;color:#fff!important;font-size:17px!important;text-align:start!important;font-weight:600;line-height:1.4;overflow-wrap:break-word';
        off.type = 'button';
        off.className = 'tempora-hush';
        off.textContent = (mood || data).hush;
        off.style.cssText = 'all:unset;box-sizing:border-box;min-height:30px;padding:4px 0;color:#dfe5ff!important;font-size:13px;line-height:22px;text-decoration:underline;cursor:pointer;pointer-events:auto';
        off.onfocus = function () { off.style.outline = '2px solid #fff'; };
        off.onblur = function () { off.style.outline = 'none'; };
        // Se recuerda en este navegador porque lo ha pedido quien mira. No se guarda nada más.
        off.onclick = function () {
            muted = true;
            try { localStorage.setItem('tempora-silencio', 1); } catch (e) { /* Al menos calla en esta página. */ }
            gone();
        };
        side.appendChild(line);
        side.appendChild(off);
        box.appendChild(tail);
        box.appendChild(clock);
        box.appendChild(side);
        d.body.appendChild(box);
        // El lector de pantalla necesita que el hueco ya exista cuando llega el texto.
        setTimeout(function () { line.textContent = text; }, 60);
        var away = { opacity: 0, transform: calm ? 'translateX(-50%)' : 'translate(-50%,14px)' }, here = { opacity: 1, transform: 'translateX(-50%)' };
        if (box.animate) {
            // Entra con un pequeño bote; quien pide menos movimiento lo ve aparecer sin más.
            box.animate(calm ? [away, here] : [{ opacity: 0, transform: 'translate(-50%,40px) scale(.86)' }, { opacity: 1, transform: 'translate(-50%,-8px) scale(1.03)', offset: 0.65 }, here], { duration: calm ? 400 : 620, easing: 'ease-out' });
            if (!calm) { clock.animate([{ transform: 'rotate(0)' }, { transform: 'rotate(-14deg)' }, { transform: 'rotate(12deg)' }, { transform: 'rotate(-7deg)' }, { transform: 'rotate(0)' }], { duration: 700, delay: 560 }); }
        }
        function gone() {
            if (box.animate) { box.animate([here, away], { duration: 400, fill: 'forwards' }); }
            setTimeout(function () { box.remove(); busy = false; }, 400);
        }
        // Nadie persigue un botón que se va: con el ratón o el foco encima, espera.
        setTimeout(function wait() {
            if (muted) { return; }
            if (off.matches(':hover, :focus')) { setTimeout(wait, 1000); return; }
            gone();
        }, 7600);
    }
})(window, document);
