/* Tempora: el guiño. Una cápsula que se equivoca de fecha. Solo se descarga cuando alguien lo encuentra. */
(function (w, d) {
    'use strict';

    var CAPSULE = '<svg viewBox="0 0 200 190" width="200" height="190" xmlns="http://www.w3.org/2000/svg">'
        + '<defs><linearGradient id="tpg-a" x1="0" x2="1"><stop offset="0" stop-color="#2c4a86"/><stop offset=".45" stop-color="#3f66b0"/><stop offset="1" stop-color="#1b2f5b"/></linearGradient>'
        + '<radialGradient id="tpg-b"><stop offset="0" stop-color="#fff6d2"/><stop offset=".6" stop-color="#ffcf6b"/><stop offset="1" stop-color="#e8982c"/></radialGradient></defs>'
        // Quien viaja, detrás de la cápsula.
        + '<g data-part="who"><path d="M98 190c0-26 10-38 25-38s25 12 25 38z" fill="#6b4a2f"/>'
        + '<circle cx="123" cy="124" r="22" fill="#f3c9a0"/><path d="M100 120c-3-24 14-32 27-29 14 0 24 12 19 29-5-11-13-14-23-14s-18 4-23 14z" fill="#5a3520"/>'
        + '<g data-part="eyes" fill="#22304f"><circle cx="117" cy="126" r="2.8"/><circle cx="131" cy="126" r="2.8"/></g><path d="M118 135q6 5 12 0" fill="none" stroke="#a4623c" stroke-width="2.4" stroke-linecap="round"/>'
        + '<path d="M101 142q22 13 44 0l3 9q-25 14-50 0z" fill="#d9622b"/><path d="M110 146l2 10m9-7v10m11-11l-2 10" stroke="#f5c451" stroke-width="4"/>'
        + '<g data-part="scarf"><path d="M140 146q16 4 19 18t16 14l-3 10q-20-3-24-19t-14-15z" fill="#d9622b"/><path d="M153 153l-7 7m13 6l-9 4m17 2l-6 8" stroke="#f5c451" stroke-width="4"/></g></g>'
        // La cápsula: cúpula de cristal, esfera de reloj y un reloj de arena por puerta. Dibujo propio.
        + '<g data-part="box"><circle data-part="lamp" cx="60" cy="13" r="8" fill="#ffd97a"/><path d="M57 20h6v10h-6z" fill="#b98a3a"/>'
        + '<path d="M18 190V78c0-66 84-66 84 0v112z" fill="url(#tpg-a)"/><path d="M18 88h84M18 176h84" stroke="#f2b84b" stroke-width="4"/>'
        + '<circle cx="60" cy="61" r="19" fill="#fffaf0" stroke="#f2b84b" stroke-width="4"/><g data-part="hands" stroke="#22304f" stroke-width="3" stroke-linecap="round"><path d="M60 61V48"/><path d="M60 61l9 6"/></g>'
        + '<rect x="34" y="99" width="52" height="66" rx="10" fill="#14213d"/><path d="M43 107h34M43 157h34" stroke="#f2b84b" stroke-width="4" stroke-linecap="round"/>'
        + '<path d="M47 110h26c0 14-9 16-9 22s9 8 9 22H47c0-14 9-16 9-22s-9-8-9-22z" fill="url(#tpg-b)"/></g></svg>';

    w.TemporaEgg = function (say, calm) {
        if (d.querySelector('[data-tempora-egg]')) { return; }
        var box = d.createElement('div'), bubble = d.createElement('p'), art = d.createElement('div'), life = calm ? 4500 : 5800;
        box.setAttribute('data-tempora-egg', '');
        box.style.cssText = 'position:fixed;left:50%;bottom:0;z-index:99992;width:200px;margin-left:-100px;pointer-events:none';
        bubble.setAttribute('role', 'status');
        bubble.style.cssText = 'box-sizing:border-box;position:relative;left:50%;width:max-content;max-width:min(280px,calc(100vw - 32px));margin:0 0 12px;padding:10px 16px;transform:translateX(-50%);border-radius:16px;background:#14213d;color:#fff;font-size:15px;line-height:1.4;text-align:center;box-shadow:0 10px 30px rgba(10,16,30,.3);opacity:0';
        art.setAttribute('aria-hidden', 'true');
        art.style.cssText = 'height:190px;overflow:hidden;line-height:0';
        box.appendChild(bubble);
        d.body.appendChild(box);
        function part(name) { return art.querySelector('[data-part="' + name + '"]'); }
        function play(el, frames, more) {
            var o = { duration: life, fill: 'both', easing: 'ease-in-out' }, k;
            for (k in more) { o[k] = more[k]; }
            return el.animate(frames, o);
        }
        // El lector de pantalla necesita que el hueco ya exista cuando llega el texto.
        setTimeout(function () { bubble.textContent = say[Math.floor(Math.random() * say.length)].replace('%s', new Date().getFullYear()); }, 60);
        setTimeout(function () { box.remove(); }, life);
        if (!bubble.animate) { bubble.style.opacity = 1; return; }
        if (calm) {   // quien pidió menos movimiento recibe solo la frase
            box.style.bottom = '24px';
            play(bubble, [{ opacity: 0 }, { opacity: 1, offset: 0.1 }, { opacity: 1, offset: 0.88 }, { opacity: 0 }]);
            return;
        }

        art.innerHTML = CAPSULE;
        box.appendChild(art);
        [['who', '50% 100%'], ['scarf', '140px 146px'], ['hands', '60px 61px'], ['box', '60px 130px']].forEach(function (p) { part(p[0]).style.transformOrigin = p[1]; });
        // Llega y se va a medias, como quien no acaba de encontrar la fecha. Sin destellos: son fundidos.
        play(part('box'), [
            { opacity: 0, transform: 'scale(.92)' }, { opacity: 0.55, offset: 0.05 }, { opacity: 0.15, offset: 0.1 }, { opacity: 0.85, offset: 0.16 },
            { opacity: 1, transform: 'scale(1)', offset: 0.22 }, { opacity: 1, transform: 'scale(1)', offset: 0.88 }, { opacity: 0, transform: 'scale(.1) rotate(400deg)' }
        ]);
        play(part('who'), [
            { transform: 'translateX(-62px)', opacity: 0 }, { transform: 'translateX(-62px)', opacity: 0, offset: 0.21 }, { transform: 'translateX(-62px)', opacity: 1, offset: 0.22 },
            { transform: 'translateX(4px) rotate(5deg)', opacity: 1, offset: 0.31 }, { transform: 'translateX(4px) rotate(3deg)', opacity: 1, offset: 0.76 },
            { transform: 'translateX(-62px)', opacity: 1, offset: 0.83 }, { transform: 'translateX(-62px)', opacity: 0, offset: 0.84 }, { transform: 'translateX(-62px)', opacity: 0 }
        ]);
        play(part('eyes'), [{ transform: 'none', offset: 0 }, { transform: 'none', offset: 0.36 }, { transform: 'translateX(-5px)', offset: 0.42 }, { transform: 'translateX(-5px)', offset: 0.5 }, { transform: 'translateX(4px)', offset: 0.56 }, { transform: 'translateX(4px)', offset: 0.66 }, { transform: 'none', offset: 0.7 }, { transform: 'none', offset: 1 }]);
        play(part('scarf'), [{ transform: 'rotate(-7deg)' }, { transform: 'rotate(6deg)' }], { duration: 700, iterations: Infinity, direction: 'alternate' });
        play(part('hands'), [{ transform: 'rotate(0)' }, { transform: 'rotate(-1080deg)' }]);
        play(part('lamp'), [{ opacity: 1 }, { opacity: 0.35 }], { duration: 600, iterations: Infinity, direction: 'alternate' });
        play(bubble, [{ opacity: 0 }, { opacity: 0, offset: 0.27 }, { opacity: 1, offset: 0.33 }, { opacity: 1, offset: 0.78 }, { opacity: 0, offset: 0.84 }, { opacity: 0 }]);
    };

    /* Las doce uvas: una por segundo hasta el cambio de año, y la felicitación. */
    var bunch = null;
    w.TemporaEgg.grapes = function (end, text, calm) {
        if (bunch) { return; }
        bunch = d.createElement('div');
        bunch.style.cssText = 'position:fixed;left:0;right:0;bottom:88px;z-index:99992;display:flex;flex-wrap:wrap;justify-content:center;align-items:center;gap:6px;min-height:44px;pointer-events:none';
        bunch.setAttribute('role', 'status');
        d.body.appendChild(bunch);
        var eaten = 0, timer = setInterval(function () {
            var left = Math.ceil(end - Date.now() / 1000), g;
            while (eaten < 12 && eaten < 13 - left && left > 0) {
                eaten++;
                g = d.createElement('span');
                g.setAttribute('aria-hidden', 'true');
                g.style.cssText = 'width:24px;height:28px;border-radius:50%;background:radial-gradient(circle at 34% 28%,#f4ffd0 0,#b9d95a 30%,#7fa52d 75%,#5d7f1c 100%);box-shadow:0 3px 8px rgba(40,60,10,.35)';
                bunch.appendChild(g);
                if (!calm && g.animate) { g.animate([{ opacity: 0, transform: 'translateY(-70px) scale(.6)' }, { opacity: 1, transform: 'translateY(4px) scale(1.12)', offset: 0.7 }, { opacity: 1, transform: 'none' }], { duration: 480, easing: 'ease-out' }); }
            }
            if (left > 0) { return; }
            clearInterval(timer);
            bunch.textContent = '';
            g = d.createElement('p');
            g.textContent = text;
            g.style.cssText = 'margin:0;padding:12px 24px;border-radius:99px;background:#14213d;color:#fff;font-size:20px;font-weight:700;line-height:1.3';
            bunch.appendChild(g);
            setTimeout(function () { bunch.remove(); }, 6000);
        }, 100);
    };
})(window, document);
