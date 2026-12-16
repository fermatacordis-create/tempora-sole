# Tempora — Roadmap

Tempora es un producto independiente. No forma parte de otro plugin ni lo necesita para funcionar.

## Estado

- **M0:** cerrado. Núcleo y contrato del Action Bus.
- **M1:** cerrado el 16 de diciembre de 2026. Detalle y pruebas en `docs/MILESTONES/M1.md`.
- **M2:** cerrado. Los tres paquetes de `packs/` se ven en el plugin con su nombre; las estaciones llevan el nombre que toca en el hemisferio del sitio.

`vendor/bin/phpunit`: 40 tests, 81 assertions, OK (PHP 8.5.4).

## Siguiente: avisos por fecha (no implementado)

Primer caso: **anunciar las rebajas de otoño** en una tienda.

- Periodos de varios días («del 20 de septiembre al 15 de octubre»), también a caballo entre dos años.
- Fechas únicas con hora («el 14 de enero de 2027 a las 10:00»), que no se repiten cada año.
- `content.banner` en WordPress. Se adelanta desde M4.
- Pantalla sin JSON: qué día, qué pasa, desde y hasta.

Por decidir antes de empezar: dónde vive el texto del aviso. El contrato no tiene un campo para él y `context` sale vacío en M0–M2. Propuesta: lo guarda el adaptador, junto al enlace evento -> acción, y el contrato no cambia.

## Después: conector de Moodle (no implementado)

Primer caso: **avisar de un examen** 7 días, 1 día y 2 horas antes.

- Necesita las fechas únicas con hora del paso anterior y las fases `offset_days` y `offset_hours`, que ya calcula el Scheduler.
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

- **Caché de página:** la nieve se decide al generar la página. Una copia guardada puede mostrarla tarde o de más. Hay que resolverlo antes de los avisos con fecha de fin.
- **Nieve blanca:** no se ve sobre fondo blanco, y no hay botón para pararla.
- **Estaciones:** cada evento dura un día; «invierno» es solo su primer día hasta que haya periodos.
- **Carrito, pago y cuenta de WooCommerce:** excluidos en el código, sin probar con WooCommerce instalado.
