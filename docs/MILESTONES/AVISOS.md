# Avisos por fecha

> Registro de la versión 0.2.0. Las clases de consumidor que se nombran aquí se sustituyeron por `ActionConsumer` en la 0.3.0; ver `CATALOGO.md`.

**Alcance:** anunciar algo entre dos fechas, sin JSON. Primer caso: las rebajas de otoño.

## Núcleo

Dos reglas nuevas. El contrato del Action Bus no cambia.

- `period`: `{"type": "period", "from": {regla}, "to": {regla}}`. Se repite cada año y puede acabar al año siguiente.
- `once`: `{"type": "once", "start": "2027-01-14 10:00", "end": "2027-01-14 12:00"}`. Una sola vez, en la zona horaria del sitio.

## Agenda

Cada línea dice qué pasa (aviso o nieve), cuándo (dos fechas o una fecha de un calendario marcado) y si está encendida. El adaptador la convierte en una regla y un mensaje con `event_id` `agenda-<id>`.

El texto, el enlace y el color viven en el adaptador. Al bus solo llega el `event_id`.

Si una línea tiene un error no se guarda la agenda: se conserva la anterior y se enseña lo escrito para corregirlo.

## Aviso

`BannerConsumer` escucha `content.banner`, `persistent` y `duration_ms` `0`. El aviso sale arriba, se puede cerrar hasta que se cierre la pestaña y usa letra negra o blanca según el color de fondo. No sale en carrito, pago ni cuenta.

## Caché de página

El servidor emite lo que está en curso y lo que empieza en las próximas 48 horas. Lo que aún no ha empezado va oculto en la página. Las fechas las calcula el núcleo; el navegador solo las respeta. El margen es corto a propósito: el texto de unas rebajas futuras no queda a la vista en el código de la página con semanas de antelación.

Al guardar se vacían las cachés conocidas (LiteSpeed, WP Rocket, W3 Total Cache, WP Super Cache, SiteGround) y se lanza `tempora_settings_saved` para las demás.

## Cierre

Comprobado el 16 de diciembre de 2026 con el ZIP 0.2.0 en WordPress 6.7, PHP 8.2, WooCommerce 9.8.5 y Chromium:

- El aviso sale entre sus fechas, y no antes ni después.
- Una página abierta cuando acaba el plazo lo quita sola; una copia abierta más tarde no lo muestra.
- Cerrado, no vuelve a salir al recargar.
- Sale en la tienda; no sale en carrito, pago ni cuenta.
- Los errores de fechas, texto y enlace se explican en la línea.
- Sin errores de JavaScript ni avisos de PHP de Tempora.

Sin probar: las cachés de página reales y un tema sin `wp_body_open`.
