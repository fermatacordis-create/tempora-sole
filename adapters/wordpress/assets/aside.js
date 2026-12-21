/* Tempora: lo que dice la web. Un comentario por visita y, en las fichas de producto, la escalera de la paciencia. */
(function (w, d) {
    'use strict';

    var all = w.TemporaAside || {}, data = all.product, mood = all.mood, busy = false;

    function store(key, value) {
        try {
            if (value !== undefined) { sessionStorage.setItem('tempora-' + key, value); }
            return sessionStorage.getItem('tempora-' + key);
        } catch (e) { return null; }
    }
    function occupied() {
        var a = d.activeElement;
        return busy || d.querySelector('dialog[open]') || (a && (/^(INPUT|TEXTAREA|SELECT)$/.test(a.tagName) || a.isContentEditable));
    }
    function pick(list) { return list[Math.floor(Math.random() * list.length)]; }

    /* Un comentario por visita, según la hora de quien mira. En una ficha con escalera manda la escalera. */
    if (mood && !data && !store('voz')) {
        var been = +store('visita') || 0, clock = setInterval(function () {
            if (d.hidden) { return; }
            store('visita', ++been);
            if (been < 20 || occupied()) { return; }
            clearInterval(clock);
            store('voz', 1);
            var now = new Date(), h = now.getHours(), list = h < 6 ? mood.night : now.getDay() % 6 ? mood.any : mood.weekend.concat(mood.any);
            say(pick(list).replace('%s', h + ':' + ('0' + now.getMinutes()).slice(-2)));
        }, 1000);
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
        var text = pick(step.say);
        if (!step.left) { say(text); return; }
        busy = true;
        w.fetch(data.stock + (data.stock.indexOf('?') < 0 ? '?' : '&') + 'id=' + data.id, { cache: 'no-store' })
            .then(function (r) { return r.ok ? r.json() : {}; })
            .then(function (now) { say(now.left ? step.left.replace('%d', now.left) : text); })
            .catch(function () { say(text); });
    }
    function say(text) {
        var calm = w.matchMedia && w.matchMedia('(prefers-reduced-motion: reduce)').matches, box = d.createElement('p');
        busy = true;
        box.className = 'tempora-aside';
        box.setAttribute('role', 'status');
        box.style.cssText = 'box-sizing:border-box;position:fixed;left:50%;bottom:88px;z-index:99990;width:max-content;max-width:min(340px,calc(100vw - 32px));margin:0;padding:12px 20px;transform:translateX(-50%);border-radius:18px;background:#14213d;color:#fff;font-size:16px;line-height:1.4;text-align:center;box-shadow:0 12px 34px rgba(10,16,30,.3);pointer-events:none';
        d.body.appendChild(box);
        // El lector de pantalla necesita que el hueco ya exista cuando llega el texto.
        setTimeout(function () { box.textContent = text; }, 60);
        if (box.animate) {
            var low = calm ? 'translateX(-50%)' : 'translate(-50%,14px)', up = 'translateX(-50%)';
            box.animate([{ opacity: 0, transform: low }, { opacity: 1, transform: up, offset: 0.05 }, { opacity: 1, transform: up, offset: 0.94 }, { opacity: 0, transform: low }], { duration: 8000, fill: 'both' });
        }
        setTimeout(function () { box.remove(); busy = false; }, 8000);
    }
})(window, document);
