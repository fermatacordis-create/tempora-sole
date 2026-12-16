# Tempora — Roadmap

Tempora es un producto independiente. No forma parte de otro plugin ni lo necesita para funcionar.

## Estado

- **M0:** cerrado. Núcleo y contrato del Action Bus.
- **M1:** cerrado el 16 de diciembre de 2026. Detalle y pruebas en `docs/MILESTONES/M1.md`.
- **M2:** cerrado. Los tres paquetes de `packs/` se ven en el plugin con su nombre; las estaciones llevan el nombre que toca en el hemisferio del sitio.

- **Avisos por fecha:** cerrado el 16 de diciembre de 2026 (0.2.0). Detalle y pruebas en `docs/MILESTONES/AVISOS.md`.

- **Catálogo, efectos y pantalla nueva:** cerrado el 16 de diciembre de 2026 (0.3.0). Detalle en `docs/MILESTONES/CATALOGO.md`.

- **Asistente, plantillas y calendarios que faltaban:** cerrado el 16 de diciembre de 2026 (0.4.0). Detalle en `docs/MILESTONES/ASISTENTE.md`.

- **Descuentos y cupones con fecha:** cerrado el 16 de diciembre de 2026 (0.5.0). Detalle y límites en `docs/MILESTONES/CUPONES.md`.

`vendor/bin/phpunit`: 129 tests, 5850 assertions, OK (PHP 8.5.4).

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
- **Calendarios:** Losar y fiestas propias de Tailandia, Birmania y Sri Lanka; más países y regiones.
- **Tienda:** páginas temporales y cupones con límite de usos.
- **Avisos fuera de la web:** correo, push, webhook y cola.
- **Para desarrolladores:** REST, GraphQL, SDK de PHP y JavaScript, móvil y SOLΞ.
- **Perfiles culturales** y `theme.class`.

## Límites conocidos

- **Caché de página:** el fin se cumple siempre. El inicio puede retrasarse si una caché guardó la página más de 48 horas antes y no se ha renovado.
- **Descuentos y caché:** una página guardada puede enseñar el precio anterior hasta que se vacía; el carrito y el pago, nunca.
- **Reloj del visitante:** las fechas se comparan con el reloj de su dispositivo.
- **Horas en la pantalla:** la agenda trabaja por días enteros. El motor ya admite horas (`once`).
- **Idiomas:** cada texto es uno solo para todo el sitio.
- **Fechas religiosas:** las islámicas pueden variar un día según el país.
- **Festivos trasladados:** cuando una comunidad o un país mueve un festivo que cae en domingo, el calendario muestra la fecha original.
- **Hinduismo, budismo y sijismo:** fechas de Nueva Delhi; otras tradiciones pueden variar un día. De 2032 en adelante, sin contrastar.
- **Feria de Abril:** solo los años ya anunciados.
- **«Volvemos el…» con «Repetir cada año»:** el día se escribe al añadirlo; si cambian las fechas, hay que cambiar el texto.
- **Alemania y México 2027:** contrastados solo con una fuente no oficial.
- **Matariki 2029–2035:** sin contrastar con la ley.
