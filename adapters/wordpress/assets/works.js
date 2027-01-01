/* La página «en construcción»: paralaje, polvo, desenfoque con [ y ], cuenta atrás, el botón de parar, las escenas y las frases. */
(function () {
    'use strict';
    const scene = document.getElementById('scene');
    const root = document.documentElement;
    const calm = matchMedia('(prefers-reduced-motion: reduce)');

    /* Cuenta desde la hora del servidor, no desde la del visitante. Al llegar a cero, la página se abre sola. */
    const count = document.getElementById('countdown');
    if (count) {
        const cells = count.querySelectorAll('b');
        const end = performance.now() + count.dataset.left * 1000;
        let done = false;
        const tick = () => {
            const total = Math.max(0, Math.ceil((end - performance.now()) / 1000));
            [Math.floor(total / 86400), Math.floor(total / 3600) % 24, Math.floor(total / 60) % 60, total % 60]
                .forEach((n, i) => { cells[i].textContent = String(n).padStart(2, '0'); });
            count.hidden = false;
            if (total === 0 && !done) {
                done = true;
                const headline = document.getElementById('headline');
                headline.textContent = count.dataset.open;
                if (count.dataset.more) {
                    const more = document.createElement('small');
                    more.textContent = count.dataset.more;
                    headline.append(more);
                }
                setTimeout(() => location.reload(), 2500);
            }
        };
        tick();
        setInterval(tick, 1000);
    }

    /* Paralaje suave con el ratón. */
    let raf = 0;
    document.addEventListener('pointermove', (e) => {
        if (raf || calm.matches || e.pointerType === 'touch') { return; }
        raf = requestAnimationFrame(() => {
            scene.style.setProperty('--px', ((e.clientX / innerWidth - .5) * 22).toFixed(1) + 'px');
            scene.style.setProperty('--py', ((e.clientY / innerHeight - .5) * 14).toFixed(1) + 'px');
            raf = 0;
        });
    });

    /* Desenfoque con las teclas [ y ]. */
    let blur = parseInt(getComputedStyle(root).getPropertyValue('--blur'), 10) || 0;
    document.addEventListener('keydown', (e) => {
        if (e.key === ']' || e.key === '}') { blur = Math.min(24, blur + 1); }
        else if (e.key === '[' || e.key === '{') { blur = Math.max(0, blur - 1); }
        else { return; }
        root.style.setProperty('--blur', blur + 'px');
    });
    setTimeout(() => document.getElementById('hint').classList.add('gone'), 7000);

    /* Polvo que sube del suelo. */
    for (let i = 0; i < 18; i++) {
        const d = document.createElement('div');
        const size = 3 + Math.random() * 7;
        d.className = 'dust';
        d.style.cssText = 'width:' + size + 'px;height:' + size + 'px;left:' + Math.random() * 100 + '%;top:' + (55 + Math.random() * 45)
            + '%;animation-duration:' + (9 + Math.random() * 12) + 's;animation-delay:' + -Math.random() * 15 + 's';
        scene.appendChild(d);
    }

    /* El visitante puede cambiar de escena. */
    let sceneNow = document.body.dataset.scene;
    const picks = document.querySelectorAll('.scene-picker button');
    picks.forEach((pick) => {
        pick.addEventListener('click', () => {
            sceneNow = pick.dataset.scene;
            picks.forEach((other) => other.setAttribute('aria-pressed', String(other === pick)));
            scene.querySelectorAll('.scene-svg').forEach((svg) => svg.classList.toggle('active', svg.dataset.scene === sceneNow));
        });
    });

    /*
     * Las frases: se turnan saltando de un bloque a otro y, dentro de cada bloque, sin repetir hasta agotarlas.
     * Las de un momento (entrar, F5, volver, mover el ratón) solo salen cuando pasa de verdad.
     * Antes de enseñar una, se anuncia con el evento «tempora:say»: si un asistente de la web la dice él
     * (y llama a preventDefault), el globo de aquí se esconde.
     */
    const data = document.getElementById('tempora-say');
    const ticker = document.getElementById('ticker');
    if (data && ticker) {
        const groups = JSON.parse(data.textContent).g;
        const tag = document.getElementById('tag');
        const phrase = document.getElementById('phrase');
        const fits = (x) => x[1].length === 0 || x[1].includes(sceneNow);
        const shuffle = (list) => {
            for (let i = list.length - 1; i > 0; i--) {
                const k = Math.floor(Math.random() * (i + 1));
                [list[i], list[k]] = [list[k], list[i]];
            }
            return list;
        };
        const bags = groups.map(() => []);
        // Los bloques, barajados en cada visita: así el tono salta y no salen seguidos los de un mismo tema.
        // Las frases propias de la web («o») no entran en la baraja: abren y luego sale una cada tres.
        const own = groups.findIndex((group) => group.o);
        const order = shuffle(groups.map((_, i) => i).filter((i) => i !== own));
        let turn = 0;
        let said = 0;
        const from = (g) => {
            const pool = groups[g].i.filter((x) => x[2] === '' && fits(x));
            if (pool.length === 0) { return null; }
            bags[g] = bags[g].filter(fits);
            if (bags[g].length === 0) { bags[g] = shuffle(pool); }
            return [groups[g].l, bags[g].pop()[0]];
        };
        const next = () => {
            const mine = own >= 0 && said++ % 3 === 0 ? from(own) : null;
            if (mine) { return mine; }
            for (let tries = 0; tries < order.length; tries++) {
                const g = order[turn];
                turn = (turn + 1) % order.length;
                const line = from(g);
                if (line) { return line; }
            }
            return own >= 0 ? from(own) : null;
        };
        const moment = (when) => {
            for (const group of groups) {
                const x = group.i.find((y) => y[2] === when && fits(y));
                if (x) { return [group.l, x[0]]; }
            }
            return null;
        };
        const say = (line) => {
            if (!line) { return; }
            const told = !document.dispatchEvent(new CustomEvent('tempora:say', {
                cancelable: true, detail: { text: line[1], label: line[0], scene: sceneNow },
            }));
            const fresh = ticker.hidden;
            ticker.hidden = told;
            if (told) { return; }
            const put = () => {
                tag.textContent = line[0];
                phrase.textContent = line[1];
                phrase.classList.remove('fading');
            };
            if (fresh) { put(); return; }
            phrase.classList.add('fading');
            setTimeout(put, 450);
        };

        let seen = 1;
        try {
            seen = Number(sessionStorage.getItem('tempora-seen') || 0) + 1;
            sessionStorage.setItem('tempora-seen', String(seen));
        } catch (e) { /* sin almacenamiento: nadie «vuelve» */ }
        const nav = performance.getEntriesByType('navigation')[0];
        say((nav && nav.type === 'reload' ? moment('reload') : seen > 1 ? moment('back') : null) || moment('start') || next());

        if (!calm.matches) {
            const waiting = [];
            const born = Date.now();
            const mouse = (e) => {
                if (e.pointerType !== 'mouse' || Date.now() - born < 3000) { return; }
                document.removeEventListener('pointermove', mouse);
                const line = moment('mouse');
                if (line) { waiting.push(line); }
            };
            document.addEventListener('pointermove', mouse);
            setInterval(() => {
                if (document.hidden || document.body.classList.contains('still')) { return; }
                say(waiting.shift() || next());
            }, 5500);
        }
    }

    const stop = document.getElementById('stop');
    stop.hidden = false;
    stop.onclick = () => {
        const text = stop.textContent;
        document.body.classList.toggle('still');
        stop.textContent = stop.dataset.other;
        stop.dataset.other = text;
    };
})();
