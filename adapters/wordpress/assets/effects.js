/* Tempora: efectos en canvas propio. Sin librerías, sin imágenes y sin seguir el cursor. */
(function (w) {
    'use strict';

    var TAU = Math.PI * 2, dots = 1;   // dots: puntos por píxel del dibujo que se está pintando
    function rnd(a, b) { return a + Math.random() * (b - a); }
    function pick(list) { return list[Math.floor(Math.random() * list.length)]; }
    function mix(a, b, u) { return a + (b - a) * u; }

    /* Cada figura se dibuja una sola vez, con todo su detalle, y luego se estampa: es lo que permite muchas a la vez. */
    var S = 72;   // la figura va de -1 a 1; esto es lo que mide en puntos cada unidad
    function blank(side) { var n = document.createElement('canvas'); n.width = n.height = side; return n; }
    function stamp(draw, pad) {
        var half = S * (pad || 1.15), n = blank(Math.ceil(half * 2)), c = n.getContext('2d');
        n.unit = half / S;
        c.translate(half, half); c.scale(S, S); c.lineCap = c.lineJoin = 'round';
        draw(c);
        return halves(n);
    }
    /* La misma figura a la mitad, al cuarto… Encogerla de golpe deja los bordes dentados. */
    function halves(n) {
        for (var a = n; a.width > 10; a = a.less) { a.less = scaled(a, Math.round(a.width / 2)); }
        return n;
    }
    function scaled(img, to) {
        var n = blank(to); n.unit = img.unit;
        n.getContext('2d').drawImage(img, 0, 0, to, to);
        return n;
    }
    /* Desenfocada, para lo que está muy cerca. ctx.filter no existe en todos los navegadores. */
    function blur(img, to) {
        while (img.width > to) { img = img.less; }
        while (img.width < 160) { img = scaled(img, img.width * 2); }
        return halves(img);
    }
    function glow(color, core) {
        return stamp(function (c) {
            var g = c.createRadialGradient(0, 0, 0, 0, 0, 1);
            g.addColorStop(0, 'rgba(' + (core || color) + ',1)'); g.addColorStop(0.22, 'rgba(' + color + ',.55)');
            g.addColorStop(0.55, 'rgba(' + color + ',.14)'); g.addColorStop(1, 'rgba(' + color + ',0)');
            c.fillStyle = g; c.fillRect(-1, -1, 2, 2);
        }, 1);
    }
    function put(c, img, x, y, r, a, sx, sy) {
        var h = r * img.unit;
        while (img.less && img.less.width >= h * 2 * dots) { img = img.less; }
        c.save(); c.translate(x, y);
        if (a) { c.rotate(a); }
        if (sx !== undefined) { c.scale(sx, sy === undefined ? 1 : sy); }
        c.drawImage(img, -h, -h, h * 2, h * 2);
        c.restore();
    }
    function once(make) { var got; return function () { return got || (got = make()); }; }
    function rgb(hex) { return [1, 3, 5].map(function (i) { return parseInt(hex.substr(i, 2), 16); }); }
    function shade(hex, by) {   // by > 0 aclara, by < 0 oscurece
        return 'rgb(' + rgb(hex).map(function (v) { return Math.round(by > 0 ? v + (255 - v) * by : v * (1 + by)); }).join(',') + ')';
    }

    /* Medio contorno, de arriba abajo; el otro medio es su reflejo. */
    function outline(c, half, smooth) {
        var pts = half.concat(half.slice(1, -1).reverse().map(function (p) { return [-p[0], p[1]]; })), n = pts.length, i, a, b;
        c.beginPath();
        c.moveTo(pts[0][0], pts[0][1]);
        for (i = 1; i < n; i++) {
            a = pts[i]; b = pts[(i + 1) % n];
            if (!smooth) { c.lineTo(a[0], a[1]); }
            else if (i === n - 1) { c.quadraticCurveTo(a[0], a[1], b[0], b[1]); }
            else { c.quadraticCurveTo(a[0], a[1], (a[0] + b[0]) / 2, (a[1] + b[1]) / 2); }
        }
        c.closePath();
    }

    /*
     * Lo que cae. z es la distancia: de 0 (al fondo, pequeño, lento y tenue) a 1 (al lado). El viento es el mismo
     * para todos, a rachas, y empuja más a lo cercano.
     */
    function falling(o) {
        return {
            make: function (s, first, old) {
                var z = old ? old.z : Math.pow(Math.random(), o.far);
                return {
                    z: z, x: rnd(-0.05, 1.05) * s.W, y: first ? rnd(-0.1, 1) * s.H : rnd(-90, -30) * s.k,
                    r: mix(o.size[0], o.size[1], z) * rnd(0.85, 1.15) * s.k, v: mix(o.speed[0], o.speed[1], z) * rnd(0.85, 1.15) * s.k,
                    sway: rnd(0.4, 1) * o.sway * (0.4 + z) * s.k, ph: rnd(0, TAU), w: rnd(0.7, 1.5),
                    a: rnd(0, TAU), va: rnd(-1, 1) * o.spin, f: rnd(0, TAU), vf: rnd(1.4, 3) * (Math.random() < 0.5 ? -1 : 1), id: Math.floor(rnd(0, 1e6))
                };
            },
            step: function (p, dt, s) {
                p.swing = Math.sin(s.t * p.w + p.ph);
                p.y += p.v * (1 - (o.float || 0) * Math.abs(p.swing)) * dt;
                p.x += (p.swing * p.sway + s.gust * (0.35 + p.z) * s.k) * dt;
                p.a += p.va * dt; p.f += p.vf * dt;
                if (p.x < -80) { p.x = s.W + 60; } else if (p.x > s.W + 80) { p.x = -60; }
                return p.y < s.H + 60 * s.k;
            }
        };
    }
    function extend(base, more) {
        var out = {}, key;
        for (key in base) { out[key] = base[key]; }
        for (key in more) { out[key] = more[key]; }
        return out;
    }

    /* Copo de seis brazos con sus ramas. Lleva un reborde azul: así se ve también sobre una página blanca. */
    function crystal(branches, plate) {
        return stamp(function (c) {
            function arms() {
                for (var i = 0; i < 6; i++) {
                    c.rotate(TAU / 6);
                    c.beginPath(); c.moveTo(0, 0); c.lineTo(0, -0.95);
                    branches.forEach(function (b) { c.moveTo(-b[1] * 0.87, -b[0] - b[1] * 0.5); c.lineTo(0, -b[0]); c.lineTo(b[1] * 0.87, -b[0] - b[1] * 0.5); });
                    c.stroke();
                }
                if (plate) { c.beginPath(); for (i = 0; i < 6; i++) { c.lineTo(Math.sin(TAU * i / 6) * plate, -Math.cos(TAU * i / 6) * plate); } c.closePath(); c.stroke(); }
            }
            c.strokeStyle = 'rgba(96,140,196,.85)'; c.lineWidth = 0.17; arms();
            c.strokeStyle = '#f4faff'; c.lineWidth = 0.075; arms();
        });
    }
    var snowArt = once(function () {
        var puff = stamp(function (c) {
            var g = c.createRadialGradient(-0.2, -0.25, 0, 0, 0, 1);
            g.addColorStop(0, 'rgba(255,255,255,1)'); g.addColorStop(0.45, 'rgba(226,238,251,.95)');
            g.addColorStop(0.72, 'rgba(158,190,226,.6)'); g.addColorStop(1, 'rgba(150,185,224,0)');
            c.fillStyle = g; c.beginPath(); c.arc(0, 0, 1, 0, TAU); c.fill();
        }, 1);
        return { puff: puff, near: blur(puff, 18), flakes: [
            crystal([[0.32, 0.2], [0.58, 0.26]], 0.16), crystal([[0.24, 0.16], [0.44, 0.24], [0.66, 0.17]], 0),
            crystal([[0.5, 0.36]], 0.3), crystal([[0.62, 0.22], [0.4, 0.12]], 0.24)
        ] };
    });

    var LEAF = ['#c8431d', '#e08a24', '#e9b53a', '#9b3a17', '#b8671f', '#a33b2a'];
    var MAPLE = [[0, -1], [0.13, -0.7], [0.29, -0.79], [0.23, -0.34], [0.5, -0.6], [0.58, -0.45], [0.93, -0.5], [0.82, -0.27], [0.97, -0.14], [0.5, 0.2], [0.57, 0.36], [0.1, 0.29], [0, 0.31]];
    var OAK = [[0, -1], [0.27, -0.98], [0.36, -0.68], [0.12, -0.6], [0.54, -0.56], [0.52, -0.24], [0.18, -0.2], [0.6, -0.1], [0.52, 0.22], [0.16, 0.2], [0.42, 0.4], [0.2, 0.62], [0, 0.6]];
    var BIRCH = [[0, -1], [0.26, -0.62], [0.66, -0.2], [0.58, 0.3], [0.24, 0.56], [0, 0.6]];
    function leaf(shape, color) {
        return stamp(function (c) {
            var smooth = shape !== MAPLE, foot = smooth ? 0.58 : 0.3, g = c.createLinearGradient(-0.5, -1, 0.5, 0.6);
            g.addColorStop(0, shade(color, 0.28)); g.addColorStop(0.55, color); g.addColorStop(1, shade(color, -0.25));
            c.strokeStyle = shade(color, -0.45); c.lineWidth = 0.07;
            c.beginPath(); c.moveTo(0, foot - 0.1); c.quadraticCurveTo(0.02, foot + 0.2, 0.12, foot + 0.4); c.stroke();
            outline(c, shape, smooth); c.fillStyle = g; c.fill();
            c.lineWidth = 0.03; c.strokeStyle = shade(color, -0.35); c.stroke();
            c.save(); c.clip();
            c.fillStyle = 'rgba(50,16,0,.13)'; c.fillRect(0, -1.1, 1.1, 2.2);   // el pliegue
            c.strokeStyle = shade(color, 0.45); c.globalAlpha = 0.75; c.lineWidth = 0.04;
            c.beginPath(); c.moveTo(0, foot); c.lineTo(0, -0.9);
            (smooth ? [[0.36, 0.5, 0.1], [0.08, 0.6, -0.22], [-0.2, 0.55, -0.5], [-0.48, 0.36, -0.74]] : [[0.24, 0.86, -0.42], [0.24, 0.5, 0.28], [-0.3, 0.24, -0.62]]).forEach(function (v) {
                c.moveTo(0, v[0]); c.lineTo(v[1], v[2]); c.moveTo(0, v[0]); c.lineTo(-v[1], v[2]);
            });
            c.stroke(); c.restore();
        }, 1.2);
    }
    var leafArt = once(function () {
        var out = [];
        LEAF.forEach(function (color) { [MAPLE, OAK, BIRCH].forEach(function (shape) { out.push(leaf(shape, color)); }); });
        return { all: out, near: [] };
    });

    function petal(c, color) {   // con la muesca del cerezo
        var g = c.createLinearGradient(0, 0.95, 0, -0.95);
        g.addColorStop(0, shade(color, -0.22)); g.addColorStop(0.4, color); g.addColorStop(1, shade(color, 0.55));
        c.beginPath(); c.moveTo(0, 0.95);
        c.bezierCurveTo(-0.75, 0.35, -0.85, -0.55, -0.24, -0.95); c.quadraticCurveTo(-0.06, -0.9, 0, -0.68);
        c.quadraticCurveTo(0.06, -0.9, 0.24, -0.95); c.bezierCurveTo(0.85, -0.55, 0.75, 0.35, 0, 0.95); c.closePath();
        c.fillStyle = g; c.fill();
        c.strokeStyle = 'rgba(190,84,122,.45)'; c.lineWidth = 0.035; c.stroke();
        c.strokeStyle = 'rgba(200,80,125,.28)'; c.lineWidth = 0.03;
        c.beginPath(); [-0.3, 0, 0.3].forEach(function (x) { c.moveTo(0, 0.75); c.quadraticCurveTo(x * 0.9, 0.2, x, -0.45); }); c.stroke();
    }
    var petalArt = once(function () {
        var petals = ['#f6a9c0', '#f9c3d2', '#ef8fae'].map(function (color) { return stamp(function (c) { petal(c, color); }); });
        return { petals: petals, near: petals.map(function (i) { return blur(i, 24); }), flower: stamp(function (c) {
            var i, a;
            for (i = 0; i < 5; i++) { c.save(); c.rotate(TAU * i / 5); c.translate(0, -0.5); c.scale(0.5, 0.52); petal(c, '#f8b7ca'); c.restore(); }
            c.strokeStyle = '#c2446f'; c.fillStyle = '#f4c542'; c.lineWidth = 0.025;
            for (i = 0; i < 10; i++) {
                a = TAU * i / 10 + 0.3; c.beginPath(); c.moveTo(0, 0); c.lineTo(Math.cos(a) * 0.3, Math.sin(a) * 0.3); c.stroke();
                c.beginPath(); c.arc(Math.cos(a) * 0.32, Math.sin(a) * 0.32, 0.045, 0, TAU); c.fill();
            }
        }) };
    });

    var PARTY = ['#e8432e', '#f6b21b', '#1f86c7', '#8e3fa8', '#23a869', '#ee5f9b'];
    var PARTY_BACK = PARTY.map(function (c) { return shade(c, -0.32); }), PARTY_LIT = PARTY.map(function (c) { return shade(c, 0.45); });

    var heartArt = once(function () {
        var hearts = ['#d81e3f', '#ec4a6b', '#f58aa3'].map(function (color) {
            return stamp(function (c) {
                var g = c.createRadialGradient(-0.35, -0.45, 0.05, 0, 0, 1.35);
                g.addColorStop(0, shade(color, 0.5)); g.addColorStop(0.35, color); g.addColorStop(1, shade(color, -0.42));
                c.beginPath(); c.moveTo(0, 0.92);
                c.bezierCurveTo(-0.32, 0.58, -0.98, 0.2, -0.98, -0.34); c.bezierCurveTo(-0.98, -0.98, -0.2, -1.04, 0, -0.44);
                c.bezierCurveTo(0.2, -1.04, 0.98, -0.98, 0.98, -0.34); c.bezierCurveTo(0.98, 0.2, 0.32, 0.58, 0, 0.92); c.closePath();
                c.fillStyle = g; c.fill();
                c.save(); c.translate(-0.52, -0.46); c.rotate(-0.7);
                g = c.createLinearGradient(0, -0.16, 0, 0.16); g.addColorStop(0, 'rgba(255,255,255,.85)'); g.addColorStop(1, 'rgba(255,255,255,.05)');
                c.fillStyle = g; c.beginPath(); c.ellipse(0, 0, 0.27, 0.14, 0, 0, TAU); c.fill(); c.restore();
            });
        });
        return { all: hearts, near: hearts.map(function (i) { return blur(i, 22); }) };
    });

    /* Farolillo de papel: cuerpo abombado con costillas y la llama dentro. */
    var lanternArt = once(function () {
        return { glow: glow('255,150,40', '255,205,120'), body: ['#e2482a', '#ef7a26', '#d93a3a'].map(function (color) {
            return stamp(function (c) {
                var g = c.createLinearGradient(0, -1, 0, 0.85);
                g.addColorStop(0, shade(color, -0.2)); g.addColorStop(0.45, color); g.addColorStop(0.8, '#ffb64a'); g.addColorStop(1, '#ffe39a');
                c.beginPath(); c.moveTo(-0.42, 0.82); c.bezierCurveTo(-0.6, 0.3, -0.92, -0.2, -0.66, -0.66);
                c.bezierCurveTo(-0.46, -1.02, 0.46, -1.02, 0.66, -0.66); c.bezierCurveTo(0.92, -0.2, 0.6, 0.3, 0.42, 0.82); c.closePath();
                c.fillStyle = g; c.fill(); c.save(); c.clip();
                g = c.createRadialGradient(0, 0.5, 0, 0, 0.45, 0.95);
                g.addColorStop(0, 'rgba(255,250,214,.95)'); g.addColorStop(0.35, 'rgba(255,214,110,.55)'); g.addColorStop(1, 'rgba(255,190,80,0)');
                c.fillStyle = g; c.fillRect(-1, -1, 2, 2);
                c.strokeStyle = 'rgba(120,28,8,.22)'; c.lineWidth = 0.03;
                [-0.62, -0.32, 0, 0.32, 0.62].forEach(function (x) { c.beginPath(); c.moveTo(x * 0.5, -0.95); c.quadraticCurveTo(x * 1.5, -0.1, x * 0.66, 0.85); c.stroke(); });
                c.restore();
                c.strokeStyle = shade(color, -0.5); c.lineWidth = 0.07; c.beginPath(); c.ellipse(0, 0.82, 0.42, 0.07, 0, 0, TAU); c.stroke();
                c.fillStyle = '#fff6cf'; c.beginPath(); c.moveTo(0, 0.42); c.quadraticCurveTo(0.17, 0.7, 0, 0.8); c.quadraticCurveTo(-0.17, 0.7, 0, 0.42); c.fill();
            });
        }) };
    });

    var FIRE = [['#ff3b30', '#ffb02e'], ['#2f7bff', '#8fd3ff'], ['#19b36b', '#d8e04a'], ['#b044e0', '#ff8ad0'], ['#ff7a18', '#ffe07a'], ['#ff4d8d', '#ffd1e3']];
    var fireArt = once(function () {
        return FIRE.map(function (pair) {
            return pair.map(function (h) { return glow(rgb(h).join(','), rgb(h).map(function (v) { return Math.round(v + (255 - v) * 0.75); }).join(',')); });
        });
    });
    function burst(s, x, y) {
        var type = pick(['peony', 'peony', 'ring', 'willow', 'double']), willow = type === 'willow', set = willow ? 4 : Math.floor(rnd(0, FIRE.length));
        var n = Math.round((willow ? 60 : 92) * Math.max(0.42, Math.sqrt(s.k))), v = rnd(230, 390) * s.k * (willow ? 0.8 : 1), i, a, q;
        s.items.push({ flash: true, x: x, y: y, life: 1, fade: 4, set: set, r: v * 0.42 });
        for (i = 0; i < n; i++) {
            a = TAU * i / n + rnd(-0.06, 0.06);
            // Una esfera vista de frente: más densa hacia el borde.
            q = type === 'ring' ? rnd(0.94, 1) : type === 'double' ? (i % 2 ? rnd(0.9, 1) : rnd(0.42, 0.5)) : Math.sqrt(1 - Math.pow(rnd(0, 0.96), 2));
            s.items.push({
                x: x, y: y, vx: Math.cos(a) * q * v, vy: Math.sin(a) * q * v * (type === 'ring' ? 0.55 : 1), drag: willow ? 1.9 : 1.55,
                life: 1, fade: willow ? rnd(0.34, 0.44) : rnd(0.46, 0.64), set: set, tone: i % 2, r: rnd(1.6, 2.7) * Math.max(0.55, s.k),
                path: [], long: willow ? 20 : 13, spark: Math.random() < 0.3
            });
        }
    }

    var BULBS = ['#ff3b30', '#ffb300', '#1fb866', '#2f8bff', '#ff5fa2'];
    var bulbArt = once(function () {
        return BULBS.map(function (color) {
            return { glow: glow(rgb(color).join(',')), bulb: stamp(function (c) {
                var g = c.createRadialGradient(-0.15, 0.05, 0, 0, 0.1, 0.85);
                g.addColorStop(0, '#fffdf0'); g.addColorStop(0.3, shade(color, 0.4)); g.addColorStop(0.75, color); g.addColorStop(1, shade(color, -0.3));
                c.fillStyle = g; c.beginPath(); c.moveTo(-0.24, -0.5); c.bezierCurveTo(-0.75, -0.1, -0.5, 0.55, 0, 1); c.bezierCurveTo(0.5, 0.55, 0.75, -0.1, 0.24, -0.5); c.closePath(); c.fill();
                c.fillStyle = 'rgba(255,255,255,.75)'; c.beginPath(); c.ellipse(-0.2, -0.02, 0.07, 0.2, 0.25, 0, TAU); c.fill();
                c.fillStyle = '#23382c'; c.fillRect(-0.27, -0.95, 0.54, 0.48); c.fillStyle = 'rgba(255,255,255,.22)'; c.fillRect(-0.2, -0.95, 0.09, 0.48);
            }) };
        });
    });

    var dust = once(function () { return glow('255,190,80', '255,236,180'); });
    var sun = once(function () {
        return stamp(function (c) {
            var g = c.createRadialGradient(0, 0, 0, 0, 0, 1);
            g.addColorStop(0, '#fffdf2'); g.addColorStop(0.2, 'rgba(255,240,190,.98)'); g.addColorStop(0.36, 'rgba(255,212,110,.7)'); g.addColorStop(1, 'rgba(255,190,80,0)');
            c.fillStyle = g; c.fillRect(-1, -1, 2, 2);
        }, 1);
    });

    var kinds = {
        snow: extend(falling({ size: [2, 11], speed: [28, 105], sway: 26, far: 2.1, spin: 0.9 }), {
            n: 150, wind: 26,
            draw: function (c, p) {
                var art = snowArt();
                if (p.z > 0.93) { c.globalAlpha *= 0.62; put(c, art.near, p.x, p.y, p.r * 1.5); return; }   // casi en la cara: borroso
                if (p.z < 0.3) { c.globalAlpha *= 0.55 + p.z; put(c, art.puff, p.x, p.y, p.r); return; }
                put(c, art.flakes[p.id % 4], p.x, p.y, p.r * 1.25, p.a, 1, 0.72 + 0.28 * Math.cos(p.f * 0.4));
            }
        }),
        rain: {
            n: 190,
            make: function (s, first, old) {
                var z = old ? old.z : Math.pow(Math.random(), 1.7);
                return {
                    z: z, x: rnd(-0.02, 1.12) * s.W, y: first ? rnd(-0.2, 1) * s.H : rnd(-160, -20) * s.k,
                    len: mix(12, 58, z) * s.k, v: mix(620, 1450, z) * rnd(0.9, 1.1) * s.k, end: s.H - rnd(0, 0.09) * (1 - z) * s.H - 2
                };
            },
            tick: function (s, dt) { s.drops = s.drops.filter(function (q) { q.u += dt * 3.4; return q.u < 1; }); },
            step: function (p, dt, s) {
                p.y += p.v * dt; p.x -= p.v * 0.13 * dt;
                if (p.y < p.end) { return true; }
                if (p.z > 0.12 && s.drops.length < 90) { s.drops.push({ x: p.x, y: p.end, z: p.z, u: 0, l: rnd(-1, 0), m: rnd(0, 1) }); }
                return false;
            },
            draw: function (c, p, s) {
                var x = p.x + p.len * 0.13, y = p.y - p.len, g = c.createLinearGradient(x, y, p.x, p.y);
                g.addColorStop(0, 'rgba(120,160,205,0)'); g.addColorStop(0.75, 'rgba(84,128,182,' + mix(0.35, 0.75, p.z) + ')'); g.addColorStop(1, 'rgba(190,216,242,' + mix(0.4, 0.95, p.z) + ')');
                c.strokeStyle = g; c.lineWidth = mix(0.8, 2.3, p.z) * Math.max(0.7, s.k); c.lineCap = 'round';
                c.beginPath(); c.moveTo(x, y); c.lineTo(p.x, p.y); c.stroke();
            },
            // Al tocar el suelo: la onda y dos gotas que saltan.
            scene: function (c, s) {
                s.drops.forEach(function (q) {
                    var r = mix(4, 15, q.z) * s.k, h = 4 * q.u * (1 - q.u) * r * 1.3;
                    c.strokeStyle = c.fillStyle = 'rgba(84,128,182,' + 0.7 * (1 - q.u) + ')'; c.lineWidth = 1.2;
                    c.beginPath(); c.ellipse(q.x, q.y, r * (0.2 + q.u), r * 0.28 * (0.2 + q.u), 0, 0, TAU); c.stroke();
                    [q.l, q.m].forEach(function (side, i) { c.beginPath(); c.arc(q.x + side * r * 1.4 * q.u, q.y - h * (i ? 0.7 : 1), 1.3 * Math.max(0.7, s.k), 0, TAU); c.fill(); });
                });
            }
        },
        leaves: extend(falling({ size: [7, 24], speed: [38, 92], sway: 78, far: 1.2, spin: 0.7, float: 0.45 }), {
            n: 34, wind: 34,
            draw: function (c, p) {
                var art = leafArt(), near = p.z > 0.94;
                // Se mece como un péndulo: gira hacia donde va.
                var i = p.id % art.all.length, img = near ? art.near[i] || (art.near[i] = blur(art.all[i], 30)) : art.all[i];
                put(c, img, p.x, p.y, p.r * (near ? 1.3 : 1), p.a * 0.6 + (p.swing || 0) * 0.7, 1, 0.3 + 0.7 * Math.abs(Math.cos(p.f * 0.55)));
            }
        }),
        petals: extend(falling({ size: [4.5, 13], speed: [26, 70], sway: 54, far: 1.3, spin: 1.1, float: 0.4 }), {
            n: 52, wind: 40,
            draw: function (c, p) {
                var art = petalArt(), near = p.z > 0.94;
                if (!near && p.id % 11 === 0) { put(c, art.flower, p.x, p.y, p.r * 1.35, p.a, 1, 0.55 + 0.45 * Math.abs(Math.cos(p.f * 0.35))); return; }
                put(c, (near ? art.near : art.petals)[p.id % 3], p.x, p.y, p.r * (near ? 1.4 : 1), p.a, 0.3 + 0.7 * Math.abs(Math.cos(p.f * 0.7)), 1);
            }
        }),
        confetti: {
            n: 130, wind: 14,
            make: function (s, first, old) {
                var z = old ? old.z : Math.random(), left, a, v, p = {
                    z: z, x: rnd(0, s.W), y: first ? rnd(-0.1, 1) * s.H : rnd(-120, -20) * s.k, vx: 0, vy: 0,
                    r: mix(3.4, 7.4, z) * s.k, fall: mix(70, 165, z) * rnd(0.8, 1.2) * s.k,
                    a: rnd(0, TAU), va: rnd(-2.4, 2.4), f: rnd(0, TAU), vf: rnd(4, 9), ph: rnd(0, TAU), i: Math.floor(rnd(0, PARTY.length)), kind: pick([0, 0, 0, 1, 2])
                };
                if (first && s.show) {   // dos cañonazos, uno desde cada esquina
                    left = Math.random() < 0.5; a = rnd(0.95, 1.42); v = rnd(0.9, 2.3) * s.H + 260;
                    p.x = left ? -10 : s.W + 10; p.y = s.H * rnd(0.86, 1); p.wait = rnd(0, 0.28);
                    p.vx = Math.cos(a) * v * (left ? 1 : -1) * Math.min(2, Math.max(0.6, s.W / s.H)); p.vy = -Math.sin(a) * v;
                }
                return p;
            },
            step: function (p, dt, s) {
                if (p.wait > 0) { p.wait -= dt; return true; }
                var drag = Math.exp(-2.1 * dt);
                p.vx *= drag; p.vy = p.fall + (p.vy - p.fall) * drag;
                p.x += (p.vx + Math.sin(s.t * 1.7 + p.ph) * 26 * s.k + s.gust * s.k) * dt; p.y += p.vy * dt;
                p.a += p.va * dt; p.f += p.vf * dt;
                return p.y < s.H + 40 || p.vy < 0;
            },
            draw: function (c, p) {
                if (p.wait > 0) { return; }
                var turn = Math.cos(p.f), r = p.r, i;
                c.save(); c.translate(p.x, p.y); c.rotate(p.a);
                if (p.kind === 2) {   // serpentina
                    c.strokeStyle = PARTY[p.i]; c.lineWidth = r * 0.5; c.lineCap = c.lineJoin = 'round'; c.beginPath();
                    for (i = 0; i <= 24; i++) { c.lineTo((i / 24 - 0.5) * r * 5.4, Math.sin(i * 0.52 + p.f * 0.7) * r * 0.75); }
                    c.stroke(); c.strokeStyle = 'rgba(255,255,255,.35)'; c.lineWidth = r * 0.14; c.stroke();
                } else {   // la cara y el dorso, y un destello cuando queda de frente
                    c.fillStyle = Math.abs(turn) > 0.96 ? PARTY_LIT[p.i] : turn > 0 ? PARTY[p.i] : PARTY_BACK[p.i];
                    c.scale(1, Math.max(0.08, Math.abs(turn)));
                    if (p.kind) { c.beginPath(); c.arc(0, 0, r * 0.8, 0, TAU); c.fill(); } else { c.fillRect(-r, -r * 0.62, r * 2, r * 1.24); }
                }
                c.restore();
            }
        },
        hearts: {
            n: 30,
            make: function (s, first, old) {
                var z = old ? old.z : Math.pow(Math.random(), 1.3);
                return { z: z, x: rnd(0, s.W), y: first ? rnd(0, 1.05) * s.H : s.H + 40 * s.k, r: mix(6, 21, z) * rnd(0.85, 1.15) * s.k, v: mix(34, 96, z) * s.k, ph: rnd(0, TAU), w: rnd(0.8, 1.4), i: Math.floor(rnd(0, 3)) };
            },
            step: function (p, dt, s) { p.y -= p.v * dt; p.x += Math.sin(s.t * p.w + p.ph) * 26 * (0.4 + p.z) * s.k * dt; return p.y > -40 * s.k; },
            draw: function (c, p, s) {
                var art = heartArt(), near = p.z > 0.94, u = (s.t * 1.15 + p.ph / TAU) % 1;
                // Dos latidos seguidos y pausa.
                u = 1 + 0.13 * (Math.exp(-Math.pow((u - 0.12) / 0.06, 2)) + 0.6 * Math.exp(-Math.pow((u - 0.32) / 0.07, 2)));
                c.globalAlpha *= Math.min(1, Math.max(0, p.y / (s.H * 0.2))) * (near ? 0.55 : mix(0.65, 1, p.z));
                put(c, (near ? art.near : art.all)[p.i], p.x, p.y, p.r * u * (near ? 1.5 : 1), Math.sin(s.t * p.w + p.ph) * 0.24);
            }
        },
        lanterns: {
            n: 17,
            make: function (s, first, old) {
                var z = old ? old.z : Math.pow(Math.random(), 1.6);
                return { z: z, x: rnd(0, s.W), y: first ? rnd(0.05, 1) * s.H : s.H + 90 * s.k, r: mix(8, 34, z) * s.k, v: mix(11, 34, z) * s.k, ph: rnd(0, TAU), i: Math.floor(rnd(0, 3)) };
            },
            step: function (p, dt, s) {
                p.y -= p.v * dt; p.x += (Math.sin(s.t * 0.45 + p.ph) * 13 + 5) * (0.4 + p.z) * s.k * dt;
                if (p.x > s.W + 60) { p.x = -50; }
                return p.y > -90 * s.k;
            },
            draw: function (c, p, s) {
                var art = lanternArt(), f = 0.82 + 0.1 * Math.sin(s.t * 7 + p.ph) + 0.08 * Math.sin(s.t * 12.7 + p.ph * 2), a = c.globalAlpha * mix(0.6, 1, p.z);
                c.globalAlpha = a * 0.75 * f; put(c, art.glow, p.x, p.y + p.r * 0.2, p.r * 3);
                c.globalAlpha = a; put(c, art.body[p.i], p.x, p.y, p.r, Math.sin(s.t * 0.7 + p.ph) * 0.09);
            }
        },
        fireworks: {
            n: 0,
            tick: function (s, dt) {
                s.next = (s.next === undefined ? 0.05 : s.next) - dt;
                if (s.next > 0) { return; }
                s.next = rnd(0.35, 0.95);
                var x = rnd(0.14, 0.86) * s.W, y = rnd(0.13, 0.46) * s.H;
                if (!s.show) { burst(s, x, y); return; }
                // Sube frenando y revienta donde se para.
                s.items.push({ rocket: true, x: x, y: s.H, x0: x, x1: rnd(-50, 50), y0: s.H, y1: y, u: 0, path: [], long: 12, set: 4, tone: 1, r: 2, life: 1 });
            },
            step: function (p, dt, s) {
                if (p.path) { p.path.push(p.x, p.y); if (p.path.length > p.long * 2) { p.path.splice(0, 2); } }
                if (p.rocket) {
                    p.u += dt / 0.85;
                    var e = 1 - Math.pow(1 - Math.min(1, p.u), 2), k;
                    p.y = mix(p.y0, p.y1, e); p.x = p.x0 + p.x1 * (1 - e);
                    if (p.u >= 1) { s.born.push([p.x, p.y]); }
                    return p.u < 1;
                }
                p.life -= dt * p.fade;
                if (p.flash) { return p.life > 0; }
                k = Math.exp(-p.drag * dt);
                p.vx *= k; p.vy = p.vy * k + 95 * s.k * dt; p.x += p.vx * dt; p.y += p.vy * dt;
                return p.life > 0;
            },
            after: function (s) { s.born.splice(0).forEach(function (b) { burst(s, b[0], b[1]); }); },
            draw: function (c, p) {
                var art = fireArt()[p.set][p.tone || 0], a = c.globalAlpha, i, n;
                if (p.flash) { c.globalAlpha = a * p.life * 0.5; put(c, art, p.x, p.y, p.r * (1.4 - 0.5 * p.life)); return; }
                a *= Math.min(1, p.life * 1.8);
                if (p.spark && p.life < 0.45) { a *= Math.random() < 0.5 ? 0.25 : 1; }   // chisporrotea antes de apagarse
                n = p.path.length; c.strokeStyle = FIRE[p.set][p.tone]; c.lineCap = 'round';
                for (i = n - 4; i >= 0; i -= 4) {
                    c.globalAlpha = a * 0.9 * (i + 4) / n; c.lineWidth = p.r * (0.3 + 0.7 * (i + 4) / n);
                    c.beginPath(); c.moveTo(p.path[i], p.path[i + 1]); c.lineTo(i + 4 < n ? p.path[i + 4] : p.x, i + 4 < n ? p.path[i + 5] : p.y); c.stroke();
                }
                c.globalAlpha = a; put(c, art, p.x, p.y, p.r * 3);
            }
        },
        lights: {
            n: 0,
            scene: function (c, s) {
                var k = s.k, span = 230 * k, drop = 26 * k, r = 9.5 * k, per = 7, a = s.alpha, n = 0, i, j, x, u, on, art;
                c.save(); c.translate(0, s.top());
                for (j = 0; j * span < s.W + span; j++) {
                    x = (j - 0.35) * span;
                    c.globalAlpha = a; c.lineCap = 'round';
                    [['rgba(20,40,30,.95)', 2.4, 0], ['rgba(120,160,135,.55)', 0.8, -0.7]].forEach(function (l) {
                        c.strokeStyle = l[0]; c.lineWidth = l[1] * Math.max(0.7, k);
                        c.beginPath(); c.moveTo(x, 1 + l[2]); c.quadraticCurveTo(x + span / 2, 1 + drop * 2 + l[2], x + span, 1 + l[2]); c.stroke();
                    });
                    for (i = 0; i < per; i++, n++) {
                        u = (i + 0.5) / per; art = bulbArt()[n % BULBS.length];
                        // Encienden por turnos, sin destellos bruscos.
                        on = 0.35 + 0.65 * Math.pow(0.5 + 0.5 * Math.sin(s.t * 1.5 + n * TAU / 5), 1.5);
                        c.save(); c.translate(x + span * u, 1 + 4 * drop * u * (1 - u)); c.rotate((2 * u - 1) * 0.18 + Math.sin(s.t * 0.9 + n * 1.3) * 0.07);
                        c.globalAlpha = a * on * 0.8; put(c, art.glow, 0, r * 1.2, r * 4);
                        c.globalAlpha = a * (0.62 + 0.38 * on); put(c, art.bulb, 0, r * 0.95, r);
                        c.restore();
                    }
                }
                c.restore();
            }
        },
        lensflare: {
            n: 26, soft: true,   // todo son difuminados: con menos puntos se ve igual y cuesta la cuarta parte
            // Motas de polvo que cruzan la luz.
            make: function (s, first, old) {
                return { z: old ? old.z : Math.random(), x: rnd(0.2, 1) * s.W, y: rnd(0, 0.9) * s.H, r: rnd(1.4, 4.2) * Math.max(0.5, s.k), vx: rnd(-9, 4) * s.k, vy: rnd(-8, 5) * s.k, u: first ? Math.random() : 0, l: rnd(5, 10) };
            },
            step: function (p, dt) { p.x += p.vx * dt; p.y += p.vy * dt; p.u += dt / p.l; return p.u < 1; },
            draw: function (c, p, s) { c.globalAlpha *= Math.sin(p.u * Math.PI) * 0.8 * Math.min(1, Math.max(0, p.x / (s.W * 0.75))); put(c, dust(), p.x, p.y, p.r * 2); },
            scene: function (c, s) {
                var x = s.W * (0.84 + 0.02 * Math.sin(s.t * 0.25)), y = s.H * (0.1 + 0.02 * Math.cos(s.t * 0.3)), R = Math.max(s.W, s.H), a = s.alpha;
                var dx = s.W * 0.42 - x, dy = s.H * 0.72 - y, breath = 0.93 + 0.07 * Math.sin(s.t * 0.8), i, g, at, wide, len;
                g = c.createRadialGradient(x, y, 0, x, y, R * 0.75);
                g.addColorStop(0, 'rgba(255,206,105,' + 0.62 * breath + ')'); g.addColorStop(0.22, 'rgba(255,184,84,.27)'); g.addColorStop(0.6, 'rgba(255,170,90,.08)'); g.addColorStop(1, 'rgba(255,170,90,0)');
                c.fillStyle = g; c.fillRect(0, 0, s.W, s.H);
                c.save(); c.translate(x, y);
                for (i = 0; i < 12; i++) {   // rayos anchos y suaves que giran despacio
                    at = TAU * i / 12 + s.t * 0.025 + Math.sin(i * 7) * 0.12; wide = 0.035 + 0.03 * Math.abs(Math.sin(i * 3.1)); len = R * (0.34 + 0.22 * Math.abs(Math.sin(i * 1.7 + s.t * 0.12)));
                    g = c.createRadialGradient(0, 0, 0, 0, 0, len); g.addColorStop(0, 'rgba(255,214,120,.3)'); g.addColorStop(1, 'rgba(255,205,110,0)');
                    c.fillStyle = g; c.beginPath(); c.moveTo(0, 0); c.lineTo(Math.cos(at - wide) * len, Math.sin(at - wide) * len); c.lineTo(Math.cos(at + wide) * len, Math.sin(at + wide) * len); c.fill();
                }
                c.globalAlpha = a; put(c, sun(), 0, 0, 74 * s.k * breath); c.restore();
                [[0.42, 20, '255,160,70'], [0.66, 9, '90,190,220'], [0.95, 40, '255,140,90'], [1.22, 15, '130,205,140'], [1.5, 60, '120,160,235']].forEach(function (f, j) {
                    var r = f[1] * s.k;
                    c.save(); c.translate(x + dx * f[0], y + dy * f[0]); c.rotate(0.3); c.beginPath();
                    for (i = 0; i < 6; i++) { c.lineTo(Math.cos(TAU * i / 6) * r, Math.sin(TAU * i / 6) * r); }
                    c.closePath(); g = c.createRadialGradient(0, 0, r * 0.2, 0, 0, r);
                    g.addColorStop(0, 'rgba(' + f[2] + ',.05)'); g.addColorStop(0.85, 'rgba(' + f[2] + ',' + (j % 2 ? 0.24 : 0.17) + ')'); g.addColorStop(1, 'rgba(' + f[2] + ',.3)');
                    c.fillStyle = g; c.fill(); c.restore();
                });
            }
        }
    };

    /** Dibuja un efecto en un canvas. Devuelve controles. */
    function mount(canvas, type, opts) {
        opts = opts || {};
        var kind = kinds[type], c = canvas.getContext('2d'), raf = 0, last = 0, ending = 0, density = 1;
        var s = { W: 0, H: 0, k: opts.scale || 1, t: rnd(0, 20), items: [], drops: [], born: [], gust: 0, show: !!opts.show, alpha: opts.show ? 0 : 1, top: opts.top || function () { return 0; } };

        function size() {
            var d = density = kind.soft ? 0.75 : Math.min(2, w.devicePixelRatio || 1);
            s.W = canvas.clientWidth; s.H = canvas.clientHeight;
            canvas.width = s.W * d; canvas.height = s.H * d;
            c.setTransform(d, 0, 0, d, 0, 0);
            var n = Math.round(kind.n * (opts.scale ? 0.28 : Math.min(1, Math.max(0.35, s.W / 1200))));
            while (s.items.length < n) { s.items.push(kind.make(s, true)); }
            if (kind.make) { s.items.length = n; s.items.sort(function (a, b) { return a.z - b.z; }); }   // lo cercano, encima
        }
        function advance(dt) {
            s.t += dt;
            s.gust = (kind.wind || 0) * (Math.sin(s.t * 0.31) + 0.6 * Math.sin(s.t * 0.83 + 1));
            if (kind.tick) { kind.tick(s, dt); }
            s.items = s.items.map(function (p) {
                return kind.step(p, dt, s) ? p : (kind.make ? kind.make(s, false, p) : null);
            }).filter(Boolean);
            if (kind.after) { kind.after(s); }
        }
        function paint() {
            c.clearRect(0, 0, s.W, s.H);
            dots = density;
            c.globalAlpha = s.alpha;
            if (kind.scene) { kind.scene(c, s); }
            s.items.forEach(function (p) { c.globalAlpha = s.alpha; kind.draw(c, p, s); });
        }
        function loop(now) {
            var dt = Math.min(0.05, (now - (last || now)) / 1000);
            last = now;
            if (!ending && s.alpha < 1) { s.alpha = Math.min(1, s.alpha + dt * 2.5); }
            if (ending) {
                s.alpha = Math.min(s.alpha, Math.max(0, (ending - now) / 600));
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
        var m = mount(canvas, type, { show: true, top: function () {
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
