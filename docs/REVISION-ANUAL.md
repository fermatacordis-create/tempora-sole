# Revisión anual de los calendarios

Los calendarios viajan dentro del plugin: una versión nueva de Tempora es la que entrega las fechas al día.

**Cuándo:** cada año, entre octubre y noviembre, cuando los países ya han publicado el año siguiente.

## Al preparar la versión

1. Ejecutar `php bin/check-calendars.php`. Desde octubre exige el año siguiente y dice qué falta.
2. Contrastar cada calendario con su fuente:
   - **España:** BOE, «relación de fiestas laborales para el año…» de la Dirección General de Trabajo (octubre).
   - **México:** Ley Federal del Trabajo, artículo 74, y cambios en el Diario Oficial.
   - **Francia:** `https://calendrier.api.gouv.fr/jours-feries/metropole/<año>.json`.
   - **Alemania:** cambios en los festivos federales.
   - **Estados Unidos:** opm.gov, Federal Holidays.
   - **Islam, judaísmo, China, Corea:** `node bin/build-authority.mjs` (subir `TO` cuando queden pocos años) y contrastar China con el Observatorio de Hong Kong.
   - **China y Japón:** aviso anual del Consejo de Estado (noviembre) y calendario del Observatorio Astronómico Nacional (febrero).
   - **Hinduismo, budismo y sijismo:** lista de festivos del Gobierno de la India. Si un día oficial no coincide con el cálculo, anotarlo en `OFFICIAL` (`bin/build-authority.mjs`).
   - **Mayas y navajos:** calendario de la Academia de Lenguas Mayas de Guatemala y web de la Nación Navajo.
   - **Feria de Abril:** fiestas locales que aprueba el Pleno de Sevilla; se anota a mano en `data/authority/seville.json`.
   - **Matariki:** anexo 1 de la ley neozelandesa. La tabla acaba en 2035.
   - **Regiones, pueblos y comercio:** comprobar que ninguna fecha ha cambiado por ley o por acuerdo.
3. Anotar en `data/calendar-review.json` el año revisado y la fuente de cada uno.
4. Añadir a `tests/Integration/CalendarYearTest.php` las fechas oficiales del año nuevo.
5. `bin/build-zip.sh`. Si la revisión no está completa, el ZIP sale con «-borrador» en el nombre: no se entrega.

## En cada WordPress

De octubre a enero, el administrador ve un aviso en el escritorio, en Plugins y en Tempora. Si su versión no trae el año siguiente revisado, le pide actualizar. Si lo trae, le pide repasar sus fechas. Se quita con «Ya lo he repasado» y no vuelve hasta el año siguiente.
