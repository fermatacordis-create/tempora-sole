// Sol, luna y cuentas de días para generar las tablas de data/authority. No viaja en el plugin.
// Fórmulas: Meeus, Astronomical Algorithms, caps. 25, 27, 47 y 49.

export const DAY = 86400000;
const r = Math.PI / 180;
const sin = (d) => Math.sin(d * r), cos = (d) => Math.cos(d * r);
const norm = (d) => ((d % 360) + 360) % 360;
const DT = 72 / 86400; // días entre tiempo dinámico y UTC

/** Siglos julianos desde 2000, en tiempo dinámico. */
const century = (t) => (t / DAY + 2440587.5 + DT - 2451545) / 36525;

/** Longitud aparente del sol, en grados. Error por debajo de un minuto de arco. */
export function sunLongitude(t) {
  const T = century(t), M = 357.52911 + 35999.05029 * T - 0.0001537 * T * T;
  const C = (1.914602 - 0.004817 * T) * sin(M) + (0.019993 - 0.000101 * T) * sin(2 * M) + 0.000289 * sin(3 * M);
  return norm(280.46646 + 36000.76983 * T + 0.0003032 * T * T + C - 0.00569 - 0.00478 * sin(125.04 - 1934.136 * T));
}

/** Longitud aparente de la luna, en grados. Términos principales: error de segundos de arco a pocas décimas de minuto. */
function moonLongitude(t) {
  const T = century(t);
  const L = 218.3164477 + 481267.88123421 * T, D = 297.8501921 + 445267.1114034 * T, M = 357.5291092 + 35999.0502909 * T;
  const m = 134.9633964 + 477198.8675055 * T + 0.0087414 * T * T, F = 93.272095 + 483202.0175233 * T;
  const terms = [
    [6288774, 0, 0, 1, 0], [1274027, 2, 0, -1, 0], [658314, 2, 0, 0, 0], [213618, 0, 0, 2, 0], [-185116, 0, 1, 0, 0], [-114332, 0, 0, 0, 2],
    [58793, 2, 0, -2, 0], [57066, 2, -1, -1, 0], [53322, 2, 0, 1, 0], [45758, 2, -1, 0, 0], [-40923, 0, 1, -1, 0], [-34720, 1, 0, 0, 0],
    [-30383, 0, 1, 1, 0], [15327, 2, 0, 0, -2], [-12528, 0, 0, 1, 2], [10980, 0, 0, 1, -2], [10675, 4, 0, -1, 0], [10034, 0, 0, 3, 0],
    [8548, 4, 0, -2, 0], [-7888, 2, 1, -1, 0], [-6766, 2, 1, 0, 0], [-5163, 1, 0, -1, 0], [4987, 1, 1, 0, 0], [4036, 2, -1, 1, 0],
    [3994, 2, 0, 2, 0], [3861, 4, 0, 0, 0], [3665, 2, 0, -3, 0], [-2689, 0, 1, -2, 0], [-2602, 2, 0, -1, 2], [2390, 2, -1, -2, 0],
    [-2348, 1, 0, 1, 0], [2236, 2, -2, 0, 0], [-2120, 0, 1, 2, 0], [-2069, 0, 2, 0, 0], [2048, 2, -2, -1, 0], [-1773, 2, 0, 1, -2],
    [-1595, 2, 0, 0, 2], [1215, 4, -1, -1, 0], [-1110, 0, 0, 2, 2],
  ];
  const E = 1 - 0.002516 * T;
  const sum = terms.reduce((s, [a, d, n, p, f]) => s + a * E ** Math.abs(n) * sin(d * D + n * M + p * m + f * F), 0);
  return norm(L + sum / 1e6 - 0.00478 * sin(125.04 - 1934.136 * T));
}

/** Luna nueva más cercana a un instante. Error de segundos. */
export function newMoon(t) {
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
  return (jde - 2440587.5 - DT) * DAY;
}

/** Instante en que el sol llega a una longitud, buscado alrededor de una fecha aproximada. */
export function sunAt(longitude, near) {
  let t = near;
  for (let i = 0; i < 6; i++) t += (((longitude - sunLongitude(t) + 540) % 360) - 180) * 365.2422 / 360 * DAY;
  return t;
}

/* ---- Calendario hindú, meses de luna nueva a luna nueva, Nueva Delhi ---- */

const LAT = 28.6139, LON = 77.209, IST = 5.5 * 3600000;
/** Diferencia entre el zodiaco de las estrellas (Lahiri) y el de las estaciones. */
const ayanamsa = (t) => 23.85309 + 1.39688 * century(t);
/** Día lunar: 0 es el primero de la luna creciente, 14 la luna llena, 29 la luna nueva. */
const tithi = (t) => Math.floor(norm(moonLongitude(t) - sunLongitude(t)) / 12);

/** Salida y puesta del sol de un día civil indio. */
function sunTimes(day) {
  const noon0 = day + DAY / 2 - LON / 360 * DAY, L = sunLongitude(noon0), e = 23.4393;
  const dec = Math.asin(sin(e) * sin(L)) / r, ra = Math.atan2(cos(e) * sin(L), cos(L)) / r;
  const T = century(noon0);
  const eq = ((norm(280.46646 + 36000.76983 * T - ra) + 180) % 360 - 180) * 4 * 60000;
  const half = Math.acos((sin(-0.833) - sin(LAT) * sin(dec)) / (cos(LAT) * cos(dec))) / r / 360 * DAY;
  return { rise: noon0 - eq - half, set: noon0 - eq + half };
}

// Cada fiesta: mes lunar, día lunar y el momento del día que decide.
// at: 0 salida del sol, 1 puesta (fracción del día con luz); 'dusk' el anochecer, 'night' la medianoche.
// last: si el día lunar cubre ese momento dos días seguidos, vale el segundo.
const FESTIVALS = {
  shivaratri: { month: 10, tithi: 28, at: 'night', last: true },
  holi: { month: 11, tithi: 14, at: 'dusk', plus: 1 },
  'ram-navami': { month: 0, tithi: 8, at: 0.5, last: true },
  'buddha-purnima': { month: 1, tithi: 14, at: 0 },
  'raksha-bandhan': { month: 4, tithi: 14, at: 'full' },
  janmashtami: { month: 4, tithi: 22, at: 0 },
  'ganesh-chaturthi': { month: 5, tithi: 3, at: 0.5 },
  navaratri: { month: 6, tithi: 0, at: 0 },
  dussehra: { month: 6, tithi: 9, at: 0.7 },
  diwali: { month: 6, tithi: 29, at: 'dusk' },
  'guru-nanak': { month: 7, tithi: 14, at: 0 },
};

/** @returns {Record<string, Record<number, string>>} fiesta -> año -> AAAA-MM-DD */
export function lunarFestivals(from, to) {
  const out = Object.fromEntries(Object.keys(FESTIVALS).map((k) => [k, {}]));
  const sign = (t) => Math.floor(norm(sunLongitude(t) - ayanamsa(t)) / 30);

  for (let t = newMoon(Date.UTC(from - 1, 11, 1)); t < Date.UTC(to + 1, 0, 1);) {
    const next = newMoon(t + 29.53 * DAY);
    // El mes se llama según el signo en que entra el sol; si no entra en ninguno, es un mes añadido.
    if (sign(t) !== sign(next)) {
      const month = sign(next);
      for (const [key, f] of Object.entries(FESTIVALS)) {
        if (f.month !== month) continue;
        const first = Math.floor((t + IST) / DAY) * DAY;
        const moment = (day) => {
          const { rise, set } = sunTimes(day);
          if (f.at === 'night') return (set + sunTimes(day + DAY).rise) / 2;
          if (f.at === 'dusk') return set + 40 * 60000;
          if (f.at === 'full') return rise + 144 * 60000;
          return rise + (set - rise) * f.at;
        };
        const days = [];
        for (let i = 0; i <= 31; i++) {
          const at = moment(first + i * DAY);
          if (at > t && at <= next + DAY && tithi(at) === f.tithi && Math.abs(at - (t + (f.tithi + 0.5) / 30 * (next - t))) < 3 * DAY) days.push(first + i * DAY);
        }
        let day = f.last ? days.at(-1) : days[0];
        if (day === undefined) {
          // Ese día lunar no toca el momento decisivo: vale el día en que empieza o, con last, aquel en que amanece.
          for (let i = 0; i <= 31 && day === undefined; i++) {
            const a = moment(first + i * DAY), b = moment(first + (i + 1) * DAY);
            if (a > t - DAY && tithi(a) === (f.tithi + 29) % 30 && tithi(b) === (f.tithi + 1) % 30) day = first + (f.last ? i + 1 : i) * DAY;
          }
        }
        if (day === undefined) throw new Error(`${key} ${new Date(t).toISOString()}`);
        // Holi: si la luna llena llega casi hasta el anochecer siguiente, la hoguera se deja para ese día.
        if (key === 'holi') {
          const { rise, set } = sunTimes(day + DAY);
          if (tithi(rise + (set - rise) * 0.875) === 14) day += DAY;
        }
        const date = new Date(day + (f.plus ?? 0) * DAY).toISOString().slice(0, 10);
        out[key][Number(date.slice(0, 4))] = date;
      }
    }
    t = next;
  }
  return out;
}

/* ---- Cuentas mayas, correlación 584283 ---- */

const long = (t) => Math.round(t / DAY + 2440588) - 584283;
/** Cuenta de 260 días: «número/nombre», con 11 para B'atz'. */
export const tzolkin = (t) => `${((long(t) + 3) % 13) + 1}/${long(t) % 20}`;
/** Primer día del año de 365 días según la cuenta k'iche' de Guatemala. Ancla: 18 de febrero de 2026. */
export const haab = (t) => (Math.round((t - Date.UTC(2026, 1, 18)) / DAY) % 365 + 365) % 365 === 0;
