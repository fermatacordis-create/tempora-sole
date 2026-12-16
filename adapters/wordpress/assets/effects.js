/* Tempora: efectos en canvas propio. Sin librerías y sin seguir el cursor. */
(function (w) {
    'use strict';

    var TAU = Math.PI * 2;
    function rnd(a, b) { return a + Math.random() * (b - a); }
    function pick(list) { return list[Math.floor(Math.random() * list.length)]; }

    /* Caen desde arriba y vuelven a empezar. */
    function falling(size, speed, sway) {
        return {
            make: function (s, first) {
                return {
                    x: rnd(0, s.W), y: first ? rnd(-s.H * 0.2, s.H) : rnd(-60, -10),
                    r: rnd(size[0], size[1]) * s.k, v: rnd(speed[0], speed[1]) * s.k,
                    sway: rnd(sway * 0.4, sway) * s.k, ph: rnd(0, TAU), w: rnd(0.6, 1.6), a: rnd(0, TAU), va: rnd(-2, 2), c: 0
                };
            },
            step: function (p, dt, s) {
                p.y += p.v * dt;
                p.x += Math.sin(s.t * p.w + p.ph) * p.sway * dt;
                p.a += p.va * dt;
                return p.y < s.H + 40;
            }
        };
    }

    function extend(base, more) {
        var out = {}, key;
        for (key in base) { out[key] = base[key]; }
        for (key in more) { out[key] = more[key]; }
        return out;
    }

    var LEAF = ['#b5451b', '#d9822b', '#e0a63a', '#8a3b12', '#a8571e'];
    var PETAL = ['#f7c6d4', '#f2a9bf', '#fbdfe7'];
    var PARTY = ['#e4572e', '#f3a712', '#2e86ab', '#a23b72', '#3bb273'];

    var kinds = {
        snow: extend(falling([1.8, 5.4], [35, 95], 28), {
            n: 140,
            draw: function (c, p) {
                var i, R;
                if (p.r < 3.4) {   // los lejanos, un punto suave
                    c.fillStyle = 'rgba(150,185,224,.75)';
                    c.beginPath(); c.arc(p.x, p.y, p.r * 0.7, 0, TAU); c.fill();
                    return;
                }
                R = p.r * 1.7;     // los cercanos, un copo de seis puntas
                c.save(); c.translate(p.x, p.y); c.rotate(p.a);
                c.strokeStyle = 'rgba(132,171,216,.95)'; c.lineWidth = 1.3; c.lineCap = 'round';
                c.beginPath();
                for (i = 0; i < 6; i++) {
                    c.rotate(TAU / 6);
                    c.moveTo(0, 0); c.lineTo(0, R);
                    c.moveTo(-R * 0.28, R * 0.85); c.lineTo(0, R * 0.55); c.lineTo(R * 0.28, R * 0.85);
                }
                c.stroke(); c.restore();
            }
        }),
        rain: extend(falling([9, 20], [650, 950], 0), {
            n: 170,
            draw: function (c, p) {
                c.strokeStyle = 'rgba(70,110,160,.6)';
                c.lineWidth = 1.2;
                c.beginPath(); c.moveTo(p.x, p.y); c.lineTo(p.x - p.r * 0.14, p.y + p.r); c.stroke();
            }
        }),
        leaves: extend(falling([7, 13], [45, 90], 60), {
            n: 26,
            draw: function (c, p) {
                p.c = p.c || pick(LEAF);
                c.save(); c.translate(p.x, p.y); c.rotate(p.a); c.scale(1, 0.35 + 0.65 * Math.abs(Math.cos(p.a * 1.3)));
                c.fillStyle = p.c;
                c.beginPath(); c.moveTo(-p.r, 0);
                c.quadraticCurveTo(0, -p.r * 0.95, p.r, 0); c.quadraticCurveTo(0, p.r * 0.95, -p.r, 0); c.fill();
                c.strokeStyle = 'rgba(60,25,5,.4)'; c.lineWidth = 0.8;
                c.beginPath(); c.moveTo(-p.r * 1.35, 0); c.lineTo(p.r * 0.8, 0); c.stroke();
                c.restore();
            }
        }),
        petals: extend(falling([5, 9], [30, 65], 48), {
            n: 34,
            draw: function (c, p) {
                p.c = p.c || pick(PETAL);
                c.save(); c.translate(p.x, p.y); c.rotate(p.a); c.scale(1, 0.4 + 0.6 * Math.abs(Math.sin(p.a)));
                c.fillStyle = p.c; c.strokeStyle = 'rgba(196,92,128,.35)'; c.lineWidth = 0.7;
                c.beginPath(); c.moveTo(0, p.r);
                c.bezierCurveTo(-p.r * 1.1, p.r * 0.1, -p.r * 0.7, -p.r, 0, -p.r * 0.6);
                c.bezierCurveTo(p.r * 0.7, -p.r, p.r * 1.1, p.r * 0.1, 0, p.r); c.fill(); c.stroke();
                c.restore();
            }
        }),
        confetti: extend(falling([4, 7], [120, 230], 40), {
            n: 80,
            draw: function (c, p) {
                p.c = p.c || pick(PARTY);
                c.save(); c.translate(p.x, p.y); c.rotate(p.a); c.scale(1, Math.cos(p.a * 2.2));
                c.fillStyle = p.c; c.fillRect(-p.r, -p.r * 0.55, p.r * 2, p.r * 1.1);
                c.restore();
            }
        }),
        hearts: {
            n: 20,
            make: function (s, first) {
                return { x: rnd(0, s.W), y: first ? rnd(0, s.H) : s.H + 30, r: rnd(7, 16) * s.k, v: rnd(40, 85) * s.k, ph: rnd(0, TAU), c: pick(['#d7263d', '#e85d75', '#f08ca0']) };
            },
            step: function (p, dt, s) { p.y -= p.v * dt; p.x += Math.sin(s.t * 1.2 + p.ph) * 16 * s.k * dt; return p.y > -30; },
            draw: function (c, p, s) {
                var r = p.r * (1 + 0.06 * Math.sin(s.t * 4 + p.ph));
                c.save(); c.translate(p.x, p.y); c.globalAlpha *= 0.85; c.fillStyle = p.c;
                c.beginPath(); c.moveTo(0, r * 0.9);
                c.bezierCurveTo(-r * 1.5, -r * 0.1, -r * 0.75, -r * 1.1, 0, -r * 0.35);
                c.bezierCurveTo(r * 0.75, -r * 1.1, r * 1.5, -r * 0.1, 0, r * 0.9); c.fill();
                c.restore();
            }
        },
        lanterns: {
            n: 12,
            make: function (s, first) {
                return { x: rnd(0, s.W), y: first ? rnd(0, s.H) : s.H + 50, r: rnd(9, 19) * s.k, v: rnd(16, 38) * s.k, ph: rnd(0, TAU) };
            },
            step: function (p, dt, s) { p.y -= p.v * dt; p.x += Math.sin(s.t * 0.5 + p.ph) * 12 * s.k * dt; return p.y > -60; },
            draw: function (c, p, s) {
                var r = p.r, f = 0.85 + 0.15 * Math.sin(s.t * 5 + p.ph), g;
                c.save(); c.translate(p.x, p.y);
                g = c.createRadialGradient(0, 0, r * 0.4, 0, 0, r * 2.6);
                g.addColorStop(0, 'rgba(255,170,60,' + 0.4 * f + ')'); g.addColorStop(1, 'rgba(255,170,60,0)');
                c.fillStyle = g; c.fillRect(-r * 2.6, -r * 2.6, r * 5.2, r * 5.2);
                g = c.createLinearGradient(0, -r * 1.2, 0, r * 1.2);
                g.addColorStop(0, '#d8431f'); g.addColorStop(1, '#ffb545');
                c.fillStyle = g;
                c.beginPath(); c.moveTo(-r * 0.7, -r * 1.1); c.quadraticCurveTo(0, -r * 1.5, r * 0.7, -r * 1.1);
                c.lineTo(r * 0.85, r * 0.8); c.quadraticCurveTo(0, r * 1.15, -r * 0.85, r * 0.8); c.closePath(); c.fill();
                c.restore();
            }
        },
        fireworks: {
            n: 0,
            tick: function (s, dt) {
                s.next = (s.next || 0) - dt;
                if (s.next > 0) { return; }
                s.next = rnd(0.35, 0.9);
                var x = rnd(s.W * 0.12, s.W * 0.88), y = rnd(s.H * 0.12, s.H * 0.5), c = pick(PARTY), count = Math.round(46 * Math.sqrt(s.k)), v = rnd(130, 210) * s.k, i, a, q;
                for (i = 0; i < count; i++) {
                    a = TAU * i / count + rnd(-0.05, 0.05); q = v * rnd(0.55, 1);
                    s.items.push({ x: x, y: y, vx: Math.cos(a) * q, vy: Math.sin(a) * q, life: 1, c: c, r: rnd(1.4, 2.6) * Math.max(0.7, s.k) });
                }
            },
            step: function (p, dt, s) {
                p.px = p.x; p.py = p.y; p.vx *= 1 - 1.4 * dt; p.vy = p.vy * (1 - 1.4 * dt) + 70 * s.k * dt;
                p.x += p.vx * dt; p.y += p.vy * dt; p.life -= dt * 0.7;
                return p.life > 0;
            },
            draw: function (c, p) {
                c.save(); c.globalAlpha *= Math.max(0, p.life); c.strokeStyle = p.c; c.lineWidth = p.r; c.lineCap = 'round';
                c.beginPath(); c.moveTo(p.x - p.vx * 0.06, p.y - p.vy * 0.06); c.lineTo(p.x, p.y); c.stroke(); c.restore();
            }
        },
        lights: {
            n: 0,
            scene: function (c, s) {
                c.save(); c.translate(0, s.top());
                var span = 190 * s.k, drop = 11 * s.k, gap = span / 6, x, i, u, y, on, g, colors = ['#e4572e', '#f3a712', '#3bb273', '#2e86ab'], n = 0;
                for (x = -span / 2; x < s.W + span; x += span) {
                    c.strokeStyle = 'rgba(38,54,44,.85)'; c.lineWidth = 1.6;
                    c.beginPath(); c.moveTo(x, 2); c.quadraticCurveTo(x + span / 2, 2 + drop * 2, x + span, 2); c.stroke();
                    for (i = 0; i < 6; i++, n++) {
                        u = (i + 0.5) / 6; y = 2 + 4 * drop * u * (1 - u);
                        on = 0.45 + 0.55 * Math.pow(Math.abs(Math.sin(s.t * 1.3 + n * 1.7)), 2);
                        c.save(); c.translate(x + gap * (i + 0.5), y + 8 * s.k);
                        g = c.createRadialGradient(0, 0, 0, 0, 0, 24 * s.k);
                        c.globalAlpha *= on; g.addColorStop(0, colors[n % 4]); g.addColorStop(1, 'rgba(255,255,255,0)');
                        c.globalAlpha *= 0.5; c.fillStyle = g; c.fillRect(-24 * s.k, -24 * s.k, 48 * s.k, 48 * s.k);
                        c.globalAlpha = s.alpha * (0.55 + 0.45 * on); c.fillStyle = colors[n % 4];
                        c.beginPath(); c.ellipse(0, 0, 3.6 * s.k, 5.4 * s.k, 0, 0, TAU); c.fill();
                        c.fillStyle = 'rgba(38,54,44,.9)'; c.fillRect(-2 * s.k, -8 * s.k, 4 * s.k, 3.6 * s.k);
                        c.restore();
                    }
                }
                c.restore();
            }
        },
        lensflare: {
            n: 0,
            scene: function (c, s) {
                var u = 0.5 + 0.5 * Math.sin(s.t * 0.6 - 1), x = s.W * (0.82 - 0.1 * u), y = s.H * (0.12 + 0.05 * u), R = Math.max(s.W, s.H) * 0.55, dx = s.W / 2 - x, dy = s.H / 2 - y, g;
                g = c.createRadialGradient(x, y, 0, x, y, R);
                g.addColorStop(0, 'rgba(255,214,120,.75)'); g.addColorStop(0.18, 'rgba(255,190,90,.32)'); g.addColorStop(1, 'rgba(255,190,90,0)');
                c.fillStyle = g; c.fillRect(0, 0, s.W, s.H);
                [[0.45, 26, '255,170,80'], [0.8, 14, '120,190,220'], [1.25, 46, '255,150,90'], [1.6, 22, '150,200,140']].forEach(function (f) {
                    c.fillStyle = 'rgba(' + f[2] + ',.2)';
                    c.beginPath(); c.arc(x + dx * f[0], y + dy * f[0], f[1] * s.k, 0, TAU); c.fill();
                });
            }
        }
    };

    /** Dibuja un efecto en un canvas. Devuelve controles. */
    function mount(canvas, type, opts) {
        opts = opts || {};
        var kind = kinds[type], c = canvas.getContext('2d'), raf = 0, last = 0, ending = 0;
        var s = { W: 0, H: 0, k: opts.scale || 1, t: rnd(0, 20), items: [], alpha: 1, top: opts.top || function () { return 0; } };

        function size() {
            var d = Math.min(2, w.devicePixelRatio || 1);
            s.W = canvas.clientWidth; s.H = canvas.clientHeight;
            canvas.width = s.W * d; canvas.height = s.H * d;
            c.setTransform(d, 0, 0, d, 0, 0);
            var n = Math.round(kind.n * (opts.scale ? 0.28 : Math.min(1, Math.max(0.35, s.W / 1200))));
            while (s.items.length < n) { s.items.push(kind.make(s, true)); }
            if (kind.make) { s.items.length = n; }
        }
        function advance(dt) {
            s.t += dt;
            if (kind.tick) { kind.tick(s, dt); }
            s.items = s.items.map(function (p) {
                return kind.step(p, dt, s) ? p : (kind.make ? kind.make(s, false) : null);
            }).filter(Boolean);
        }
        function paint() {
            c.clearRect(0, 0, s.W, s.H);
            c.globalAlpha = s.alpha;
            if (kind.scene) { kind.scene(c, s); }
            s.items.forEach(function (p) { c.globalAlpha = s.alpha; kind.draw(c, p, s); });
        }
        function loop(now) {
            var dt = Math.min(0.05, (now - (last || now)) / 1000);
            last = now;
            if (ending) {
                s.alpha = Math.max(0, (ending - now) / 600);
                if (s.alpha === 0) { api.stop(); if (api.done) { api.done(); } return; }
            }
            advance(dt); paint();
            raf = requestAnimationFrame(loop);
        }
        var api = {
            start: function () { if (!raf) { last = 0; raf = requestAnimationFrame(loop); } },
            stop: function () { cancelAnimationFrame(raf); raf = 0; },
            fade: function (done) { api.done = done; ending = ending || performance.now() + 600; },
            still: function () { for (var i = kind.make ? 1 : 40; i > 0; i--) { advance(0.03); } paint(); },   // lo que cae ya está repartido
            resize: size
        };
        size();
        return api;
    }

    /** A pantalla completa, por encima y sin capturar clics. */
    function stage(type) {
        if (!kinds[type]) { return null; }
        var canvas = document.createElement('canvas');
        canvas.className = 'tempora-effect';
        canvas.setAttribute('aria-hidden', 'true');
        canvas.style.cssText = 'position:fixed;inset:0;width:100%;height:100%;pointer-events:none;z-index:99990';
        document.body.appendChild(canvas);
        // Las luces cuelgan por debajo del aviso y de la barra de WordPress, sin taparlos.
        var bars = document.querySelectorAll('#wpadminbar,.tempora-notice.is-bar');
        var m = mount(canvas, type, { top: function () {
            return [].reduce.call(bars, function (y, bar) { return bar.hidden ? y : Math.max(y, bar.getBoundingClientRect().bottom); }, 0);
        } });
        w.addEventListener('resize', m.resize);
        m.start();
        return {
            pause: m.stop,
            resume: m.start,
            end: function () { m.start(); m.fade(function () { w.removeEventListener('resize', m.resize); canvas.remove(); }); }
        };
    }

    /** Negro o blanco, lo que mejor se lea sobre un color. */
    function ink(hex) {
        var l = [1, 3, 5].reduce(function (sum, at, i) {
            var c = parseInt(hex.substr(at, 2), 16) / 255;
            return sum + [0.2126, 0.7152, 0.0722][i] * (c <= 0.04045 ? c / 12.92 : Math.pow((c + 0.055) / 1.055, 2.4));
        }, 0);
        return l > 0.179 ? '#000000' : '#ffffff';
    }

    w.TemporaEffects = { ink: ink, mount: mount, stage: stage, types: Object.keys(kinds) };
})(window);
