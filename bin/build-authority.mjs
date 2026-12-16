// Genera data/authority/*.json con los calendarios de ICU que trae Node.
// Se ejecuta al preparar una versión; el plugin solo lee el resultado, sin red ni extensiones.
import { writeFileSync } from 'node:fs';
import { DAY, newMoon, sunAt, lunarFestivals, tzolkin, haab } from './lib/astronomy.mjs';

const FROM = 2025, TO = 2045;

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
    events: { 'new-year': ['1/1', 1], lanterns: ['1/15', 1], 'dragon-boat': ['5/5', 1], qixi: ['7/7', 1], 'mid-autumn': ['8/15', 1], 'buddha-birthday': ['4/8', 1], ullambana: ['7/15', 1] },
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
  if (name === 'chinese') {
    for (let y = FROM; y <= TO; y++) {
      // Festivo legal: la víspera y los tres primeros días del año. Qingming: el sol a 15 grados, en hora de Pekín.
      const spring = years[y].find((e) => e.key === 'new-year');
      add(years, 'spring-festival', Date.UTC(y, spring.month - 1, spring.day - 1), 4);
      add(years, 'qingming', sunAt(15, Date.UTC(y, 3, 5)) + 8 * 3600000);
    }
  }
  save(name, cal.source, years);
}

// India: cálculo para Nueva Delhi. Donde el Gobierno indio publica otro día, manda el oficial.
const OFFICIAL = { holi: { 2027: '2027-03-23' } };
const LENGTH = { navaratri: 9 };
const hindu = {};
for (const [key, dates] of Object.entries(lunarFestivals(FROM, TO))) {
  for (let y = FROM; y <= TO; y++) add(hindu, key, Date.parse(OFFICIAL[key]?.[y] ?? dates[y]), LENGTH[key]);
}
save('hindu', 'Cálculo lunar para Nueva Delhi. Contrastado con fechas publicadas de 2025 a 2031. Otras regiones y tradiciones pueden celebrarlo un día antes o después.', hindu);

const japanese = {};
for (let y = FROM; y <= TO; y++) {
  add(japanese, 'vernal-equinox', sunAt(0, Date.UTC(y, 2, 20)) + 9 * 3600000);
  add(japanese, 'autumnal-equinox', sunAt(180, Date.UTC(y, 8, 23)) + 9 * 3600000);
}
save('japanese', 'Equinoccios en hora de Tokio. El Gobierno de Japón confirma cada febrero los del año siguiente.', japanese);

const mayan = {};
for (let t = Date.UTC(FROM, 0, 1); t < Date.UTC(TO + 1, 0, 1); t += DAY) {
  if (tzolkin(t) === '8/11') add(mayan, 'waqxaqib-batz', t);
  if (haab(t)) add(mayan, 'ab-new-year', t);
}
save('mayan', "Cuentas de 260 y 365 días de las comunidades mayas de Guatemala. Contrastado con las celebraciones de 2025 y 2026.", mayan);

function add(years, key, t, days = 1) {
  const d = new Date(t);
  (years[d.getUTCFullYear()] ??= []).push({ key, month: d.getUTCMonth() + 1, day: d.getUTCDate(), ...(days > 1 ? { days } : {}) });
}

function save(name, source, years) {
  const body = Object.entries(years).map(([y, list]) => `    "${y}": [\n${list.map((e) => '      ' + JSON.stringify(e)).join(',\n')}\n    ]`).join(',\n');
  writeFileSync(`data/authority/${name}.json`, `{\n  "source": ${JSON.stringify(source)},\n  "years": {\n${body}\n  }\n}\n`);
}
