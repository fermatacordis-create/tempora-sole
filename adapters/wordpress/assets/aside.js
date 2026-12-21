/* Tempora: lo que dice la web. Un comentario suelto, otros para quien se queda y, en las fichas de producto, la escalera de la paciencia. */
(function (w, d) {
    'use strict';

    var all = w.TemporaAside || {}, data = all.product, mood = all.mood, busy = false, muted = false;
    try { muted = !!localStorage.getItem('tempora-silencio'); } catch (e) { /* Sin memoria, se sigue. */ }
    if (muted) { return; }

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
    function pick(list) { return list[Math.floor(Math.random() * list.length)]; }

    /* Un comentario a los 20 segundos, según la hora de quien mira, y otro para quien se queda 5 minutos, 45 o dos horas.
       Solo cuenta el tiempo con la pestaña a la vista. En una ficha con escalera se cuenta, pero habla la escalera. */
    if (mood) {
        var been = +store('visita') || 0, said = +(store('voz') || -1), clock = setInterval(function () {
            if (d.hidden) { return; }
            store('visita', ++been);
            var level = been < 20 ? -1 : been < 300 ? 0 : been < 2700 ? 1 : been < 7200 ? 2 : 3;
            if (data || level <= said || occupied()) { return; }
            store('voz', said = level);
            var now = new Date(), h = now.getHours();
            var list = level ? mood.stay[level - 1] : h < 6 ? mood.night : now.getDay() % 6 ? mood.any : mood.weekend.concat(mood.any);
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
        if (occupied()) { return; }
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
    function say(text) {
        var calm = w.matchMedia && w.matchMedia('(prefers-reduced-motion: reduce)').matches;
        var box = d.createElement('div'), line = d.createElement('p'), off = d.createElement('button');
        busy = true;
        store('dichas', +store('dichas') + 1);
        store('ultima', Date.now());
        box.style.cssText = 'box-sizing:border-box;position:fixed;left:50%;bottom:88px;z-index:99990;width:max-content;max-width:min(340px,calc(100vw - 32px));margin:0;padding:12px 20px 6px;transform:translateX(-50%);border-radius:18px;background:#14213d;color:#fff;font-size:16px;line-height:1.4;text-align:center;box-shadow:0 12px 34px rgba(10,16,30,.3);pointer-events:none';
        line.className = 'tempora-aside';
        line.setAttribute('role', 'status');
        line.style.cssText = 'margin:0;color:inherit;font-size:inherit;line-height:inherit';
        off.type = 'button';
        off.className = 'tempora-hush';
        off.textContent = (mood || data).hush;
        off.style.cssText = 'all:unset;box-sizing:border-box;min-height:32px;padding:5px 12px;color:#cfd8ea;font-size:14px;line-height:22px;text-decoration:underline;cursor:pointer;pointer-events:auto';
        off.onfocus = function () { off.style.outline = '2px solid #fff'; };
        off.onblur = function () { off.style.outline = 'none'; };
        // Se recuerda en este navegador porque lo ha pedido quien mira. No se guarda nada más.
        off.onclick = function () {
            muted = true;
            try { localStorage.setItem('tempora-silencio', 1); } catch (e) { /* Al menos calla en esta página. */ }
            gone();
        };
        box.appendChild(line);
        box.appendChild(off);
        d.body.appendChild(box);
        // El lector de pantalla necesita que el hueco ya exista cuando llega el texto.
        setTimeout(function () { line.textContent = text; }, 60);
        var away = { opacity: 0, transform: calm ? 'translateX(-50%)' : 'translate(-50%,14px)' }, here = { opacity: 1, transform: 'translateX(-50%)' };
        if (box.animate) { box.animate([away, here], 400); }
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
