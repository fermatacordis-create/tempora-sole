# Tempora — Roadmap

Tempora es un producto independiente. No forma parte de otro plugin ni lo necesita para funcionar.

## Estado

- **M0:** cerrado. Núcleo y contrato del Action Bus.
- **M1:** cerrado el 16 de diciembre de 2026. Detalle y pruebas en `docs/MILESTONES/M1.md`.
- **M2:** cerrado. Los tres paquetes de `packs/` se ven en el plugin con su nombre; las estaciones llevan el nombre que toca en el hemisferio del sitio.

- **Avisos por fecha:** cerrado el 16 de diciembre de 2026 (0.2.0). Detalle y pruebas en `docs/MILESTONES/AVISOS.md`.

`vendor/bin/phpunit`: 53 tests, 128 assertions, OK (PHP 8.5.4).

## Siguiente: conector de Moodle (no implementado)

Primer caso: **avisar de un examen** 7 días, 1 día y 2 horas antes.

- Usa las fechas únicas con hora (`once`), que ya existen, y las fases `offset_days` y `offset_hours`, que ya calcula el Scheduler.
- La fecha se lee del propio examen en Moodle; nadie la escribe dos veces.
- A quién se avisa lo decide el conector: solo los alumnos de ese curso. El núcleo no conoce usuarios.
- Moodle ya tiene calendario y avisos. Tempora debe aportar algo más: aviso visible, cuenta atrás o varios recordatorios.

Es la prueba de que el núcleo sirve fuera de WordPress.

## Más adelante (no implementado)

- **Otros CMS** (PrestaShop, Drupal, Joomla). Antes de cada conector hay que comprobar su versión de PHP: el núcleo pide 8.2.
- **Tempora Context.** No crea una v2 ni toca Resolver, Scheduler ni Action Bus. Solo rellenará `context`; las ampliaciones futuras solo podrán añadir claves opcionales, y ninguna clave existente cambiará de significado.
- **M3:** Pascua occidental (con Viernes Santo), Pascua ortodoxa, lunar, islámico, chino, astronómico, Matariki, Feria de Abril.
- **M4:** `theme.class`, `automation.webhook`, y WooCommerce después.
- **GraphQL, móvil y SOLΞ.**

## Límites conocidos

- **Caché de página:** la página lleva las fechas de inicio y fin, y el navegador las respeta. El fin se cumple siempre. El inicio puede retrasarse si una caché guardó la página más de 48 horas antes y no se ha renovado.
- **Reloj del visitante:** esas fechas se comparan con el reloj de su dispositivo.
- **Horas en la pantalla:** la agenda trabaja por días enteros. El motor ya admite horas (`once`).
- **Nieve blanca:** no se ve sobre fondo blanco, y no hay botón para pararla.
- **Estaciones:** cada evento dura un día. Para toda la estación, usar dos fechas en la agenda.
- **Idiomas:** el texto del aviso es uno solo para todo el sitio.
