# 0.4.0 — Asistente, plantillas y calendarios que faltaban

El contrato del Action Bus no cambia.

## Calendarios

27 paquetes con 181 fechas. Nuevos: hinduismo, budismo, sijismo, China, Japón, pueblos mayas y Nación Navajo. Se añaden la Feria de Abril y los días de la Madre y del Padre de otros países.

- **Hinduismo:** se calcula con la posición del sol y la luna en Nueva Delhi (`bin/lib/astronomy.mjs`) y se contrasta con fechas publicadas de 2020 a 2031. De 2025 en adelante coincide todo salvo Holi de 2027, donde manda el día oficial (`OFFICIAL` en `bin/build-authority.mjs`).
- **Feria de Abril:** la anuncia cada año el Ayuntamiento. Su tabla lleva `"announced": true` y la revisión anual solo exige el año siguiente.

## Asistente

Menú Tempora > Asistente. Cuatro pasos: tu web, elige, retoca y confirma. Nada cambia en el sitio hasta el último, y se puede añadir todo apagado.

- Las plantillas están en `includes/templates.php`: ventas, fiestas, cambio de temporada, cierres y otras culturas. Cada una dice qué calendarios necesita; se marcan al confirmar.
- `src/Templates.php` las convierte en líneas normales de la agenda, con los mismos controles de siempre. Cada línea recuerda de qué plantilla salió (`tpl`) para no repetirla.
- `{vuelta}` se cambia por el día siguiente al último de cierre.
- Las temporadas empiezan con el solsticio o el equinoccio que toca en cada hemisferio.
- Funciona sin JavaScript: se ve como un solo formulario.

La agenda se ordena sola: primero lo que hay que corregir y lo activo, después por fecha. Si el servidor corta un formulario demasiado grande, no se guarda nada y se avisa.

## Cierre

Comprobado el 16 de diciembre de 2026 en WordPress 6.7, PHP 8.2 y Chromium: recorrido completo, fechas vacías o al revés, añadir apagado, festivos de dos países, edición y borrado posteriores, móvil y sin JavaScript. Sin errores de JavaScript ni avisos de PHP.
