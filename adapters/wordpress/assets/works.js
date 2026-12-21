/* La página «en construcción»: paralaje, polvo, desenfoque con [ y ], cuenta atrás y el botón de parar. */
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
                document.getElementById('headline').textContent = count.dataset.open;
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

    const stop = document.getElementById('stop');
    stop.hidden = false;
    stop.onclick = () => {
        const text = stop.textContent;
        document.body.classList.toggle('still');
        stop.textContent = stop.dataset.other;
        stop.dataset.other = text;
    };
})();
