// Genera data/authority/*.json con los calendarios de ICU que trae Node.
// Se ejecuta al preparar una versión; el plugin solo lee el resultado, sin red ni extensiones.
import { writeFileSync } from 'node:fs';

const FROM = 2025, TO = 2045, DAY = 86400000;

/** Luna nueva más cercana a un instante (Meeus, Astronomical Algorithms, cap. 49). Error de segundos. */
function newMoon(t) {
  const r = Math.PI / 180, sin = (d) => Math.sin(d * r);
  const k = Math.round((t / DAY + 2440587.5 - 2451550.09766) / 29.530588861), T = k / 1236.85;
  const E = 1 - 0.002516 * T - 0.0000074 * T * T;
  const M = 2.5534 + 29.1053567 * k - 0.0000014 * T * T;
  const m = 201.5643 + 385.81693528 * k + 0.0107582 * T * T;
  const F = 160.7108 + 390.67050284 * k - 0.0016118 * T * T;
  const O = 124.7746 - 1.56375588 * k + 0.0020672 * T * T;
  let jde = 2451550.09766 + 29.530588861 * k + 0.00015437 * T * T;
  jde += -0.4072 * sin(m) + 0.17241 * E * sin(M) + 0.01608 * sin(2 * m) + 0.01039 * sin(2 * F) + 0.00739 * E * sin(m - M)
    - 0.00514 * E * sin(m + M) + 0.00208 * E * E * sin(2 * M) - 0.00111 * sin(m - 2 * F) - 0.00057 * sin(m + 2 * F)
    + 0.00056 * E * sin(2 * m + M) - 0.00042 * sin(3 * m) + 0.00042 * E * sin(M + 2 * F) + 0.00038 * E * sin(M - 2 * F)
    - 0.00024 * E * sin(2 * m - M) - 0.00017 * sin(O) - 0.00007 * sin(m + 2 * M);
  jde += 0.000325 * sin(299.77 + 0.107408 * k) + 0.000165 * sin(251.88 + 0.016321 * k) + 0.000164 * sin(251.83 + 26.651886 * k)
    + 0.000126 * sin(349.42 + 36.412478 * k) + 0.00011 * sin(84.66 + 18.206239 * k);
  return (jde - 2440587.5) * DAY - 72000; // ~72 s entre tiempo dinámico y UTC
}

const calendars = {
  islamic: {
    ca: 'islamic-umalqura',
    source: 'Calendario Umm al-Qura (ICU). La fecha real puede variar un día según el avistamiento de la luna.',
    events: { 'new-year': ['1/1', 1], mawlid: ['3/12', 1], ramadan: ['9/1', '10/1'], 'eid-al-fitr': ['10/1', 1], 'eid-al-adha': ['12/10', 1] },
  },
  hebrew: {
    ca: 'hebrew',
    source: 'Calendario hebreo (ICU). Cada fiesta empieza al anochecer del día anterior. Duración de la diáspora.',
    events: { purim: ['Adar/14', 1], passover: ['Nisan/15', 8], shavuot: ['Sivan/6', 2], 'rosh-hashanah': ['Tishri/1', 2], 'yom-kippur': ['Tishri/10', 1], sukkot: ['Tishri/15', 7], hanukkah: ['Kislev/25', 8] },
  },
  chinese: {
    ca: 'chinese',
    zone: 8,
    source: 'Calendario chino: meses de ICU, inicio por la luna nueva en hora de Pekín. Contrastado con el Observatorio de Hong Kong.',
    events: { 'new-year': ['1/1', 1], lanterns: ['1/15', 1], 'dragon-boat': ['5/5', 1], qixi: ['7/7', 1], 'mid-autumn': ['8/15', 1] },
  },
  korean: {
    ca: 'dangi',
    zone: 9,
    source: 'Calendario coreano: meses de ICU, inicio por la luna nueva en hora de Seúl.',
    events: { seollal: ['1/1', 1], chuseok: ['8/15', 1] },
  },
};

for (const [name, cal] of Object.entries(calendars)) {
  const hebrew = name === 'hebrew';
  const fmt = new Intl.DateTimeFormat(`en-u-ca-${cal.ca}`, { timeZone: 'UTC', day: 'numeric', month: hebrew ? 'long' : 'numeric' });
  const label = (t) => {
    const p = Object.fromEntries(fmt.formatToParts(t).map((x) => [x.type, x.value]));
    // En año bisiesto hebreo, Purim es en Adar II.
    const month = hebrew ? p.month.replace('Adar II', 'Adar').replace('Adar I', 'Adar-I') : p.month;
    return `${month}/${p.day}`;
  };
  const days = [];
  for (let t = Date.UTC(FROM, 0, 1); t < Date.UTC(TO + 1, 2, 1); t += DAY) days.push([t, label(t)]);

  const years = {};
  for (const [key, [start, length]] of Object.entries(cal.events)) {
    days.forEach(([t, l], i) => {
      let d = new Date(t);
      if (cal.zone && l === start) {
        // ICU falla un día si la luna nueva cae cerca de medianoche: manda la luna.
        const offset = Number(start.split('/')[1]) - 1;
        const moon = Math.floor((newMoon(t - offset * DAY) + cal.zone * 3600000) / DAY) * DAY + offset * DAY;
        if (Math.abs(moon - t) > DAY) throw new Error(`${name} ${key} ${d.toISOString()}`);
        d = new Date(moon);
      }
      if (l !== start || d.getUTCFullYear() > TO) return;
      const n = typeof length === 'number' ? length : days.slice(i).findIndex(([, x]) => x === length);
      (years[d.getUTCFullYear()] ??= []).push({ key, month: d.getUTCMonth() + 1, day: d.getUTCDate(), ...(n > 1 ? { days: n } : {}) });
    });
  }
  const body = Object.entries(years).map(([y, list]) => `    "${y}": [\n${list.map((e) => '      ' + JSON.stringify(e)).join(',\n')}\n    ]`).join(',\n');
  writeFileSync(`data/authority/${name}.json`, `{\n  "source": ${JSON.stringify(cal.source)},\n  "years": {\n${body}\n  }\n}\n`);
}
