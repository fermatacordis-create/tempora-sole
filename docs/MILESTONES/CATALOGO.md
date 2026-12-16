# 0.3.0 — Catálogo, efectos y pantalla nueva

El contrato del Action Bus no cambia.

## Calendarios

20 paquetes con 128 fechas en `packs/`: España, México, Francia, Alemania, Estados Unidos, regiones, cristianismo, cristianismo ortodoxo, islam, judaísmo, cultura china y coreana, quechua, mapuche, maorí, inuit, estaciones, astronomía y comercio. Todos desmarcados al instalar.

- Pascua, solsticios y equinoccios los calcula el núcleo.
- Las fechas islámicas, hebreas, chinas, coreanas y Matariki salen de las tablas de `data/authority/`, generadas con `bin/build-authority.mjs`. El plugin no consulta la red.

## Qué puede pasar en una fecha

- Efectos: nieve, lluvia, hojas, pétalos, corazones, confeti, fuegos artificiales, luces, farolillos y destello solar. Unos segundos o todo el tiempo.
- Contenidos: aviso, cuenta atrás y ventana.
- Fases: se puede empezar días antes de la fecha.

Hay un botón para parar la animación. Con `prefers-reduced-motion` no hay efectos. Nada sale en carrito, pago ni cuenta.

## Revisión anual

- En el plugin: de octubre a enero, un aviso pide repasar las fechas del año siguiente.
- En las entregas: `bin/check-calendars.php` falla si algún calendario no está revisado, y el ZIP sale con `-borrador` en el nombre. Pasos en `docs/REVISION-ANUAL.md`.

## Cierre

Comprobado el 16 de diciembre de 2026 en WordPress 6.7, PHP 8.2, WooCommerce 9.8.5 y Chromium: agenda, errores en la línea, aviso anual, ventana, cuenta atrás, efectos, parada de la animación, móvil y movimiento reducido. Sin errores de JavaScript ni avisos de PHP.

Carrito, pago (con un producto dentro) y cuenta: nada de Tempora.

Sin probar: cachés de página reales y un tema sin `wp_body_open`.
