# Tempora SOLΞ — PRD

**Producto:** Tempora SOLΞ (también escrito Tempora SOLE)
**Lema:** «Cuando el tiempo activa la experiencia»
**Autor:** Notorius Vision · OPNV Systems
**Licencia:** GPL-2.0-or-later
**PHP:** ^8.2
**Composer:** notoriusvision/tempora
**PHPUnit:** ^10.5
**Sin librerías de fechas.**

Tempora es un motor temporal. El plugin de WordPress es solo el primer consumidor.

## Frontera

> «Tempora decide qué ocurre y cuándo. Los adaptadores deciden qué hacer con ello. El núcleo solo emite mensajes; la ejecución pertenece siempre a los consumidores del Action Bus.»

El Action Bus pertenece al núcleo desde M0. Ningún adaptador puede definir, modificar, ampliar o versionar su contrato.

## Qué hace el núcleo

- Resuelve reglas y ocurrencias.
- Calcula fases (`offset_days`, `offset_hours`, `during`, `after`).
- Emite mensajes del Action Bus.

## Qué no hace el núcleo

- No ejecuta acciones.
- No conoce WordPress ni WooCommerce.
- No consulta IP ni meteorología.
- No inyecta JavaScript.
- No depende de navegador ni de red.

## Esquema congelado del Action Bus

```json
{
  "event_id": "string",
  "action": "string",
  "mode": "persistent|micro",
  "duration_ms": "int",
  "context": "object"
}
```

- `duration_ms` `0` significa sin límite.
- En M0–M2, `context` sale vacío.
- Las ampliaciones futuras solo pueden añadir claves opcionales. Ninguna clave existente cambia de significado.

## Reglas de este corte

- `fixed`
- `relative` (`nth_weekday` y `offset_days`)
- `period` (cada año, de una regla a otra; puede acabar al año siguiente)
- `once` (una sola vez, con hora)
- `easter` (occidental y ortodoxa, con días de diferencia)
- `astronomical` (solsticios y equinoccios)
- `authority` (JSON versionado por año: islámico, hebreo, chino, coreano y Matariki)

Toda regla resuelta produce `start`, `end`, `timezone` y `source` (`computed` o `authority`).
Calendarios vacíos producen cero ocurrencias.

## Vector de certificación

`christmas` + `effect.snow` es solo el vector de prueba del contrato. No implica que Navidad active nieve. El administrador ata el evento a la acción. El plugin no nace con ese enlace.

## Hitos

- **M0:** núcleo (`RuleEngine`, `Resolver`, `Scheduler`, `ActionBus`) y pruebas de contrato.
- **M1:** plugin WordPress instalable, menú propio, zona horaria, hemisferio, paquetes desmarcados, eventos propios, nieve persistente en canvas propio.
- **M2:** paquetes `civic-es`, `civic-mx`, `seasonal-hemisphere`.

- **Avisos por fecha:** `content.banner` y agenda sin JSON en WordPress. El texto vive en el adaptador.

- **0.3.0:** 20 calendarios, fechas móviles, diez efectos, aviso, cuenta atrás, ventana, fases y revisión anual. Detalle en `docs/MILESTONES/CATALOGO.md`.
- **0.4.0:** asistente con plantillas y 27 calendarios. Detalle en `docs/MILESTONES/ASISTENTE.md`.
- **0.5.0:** descuentos y cupones con fecha para WooCommerce. Detalle en `docs/MILESTONES/CUPONES.md`.
- **Moodle 0.2.0:** avisos de exámenes y de entregas de tareas. Detalle en `docs/MILESTONES/MOODLE.md`.

## No objetivos de este corte

- Tempora Context (no se implementa; no crea una v2 ni toca Resolver, Scheduler ni Action Bus).
- Lo que falta del plan completo (ver `docs/ROADMAP.md`).
- Otros CMS, GraphQL, móvil y SOLΞ.

## Instalación

Nada queda activo al instalar. País e idioma, si el administrador los informa, solo se sugieren; no marcan casillas.
