# Action Bus — Contrato

## Propósito

> «Tempora decide qué ocurre y cuándo. Los adaptadores deciden qué hacer con ello. El núcleo solo emite mensajes; la ejecución pertenece siempre a los consumidores del Action Bus.»

El Action Bus es el único canal por el que el núcleo comunica que un evento ha ocurrido en una fase determinada.

## Esquema

| Campo | Tipo | Notas |
|-------|------|-------|
| `event_id` | `string` | Identificador del evento. |
| `action` | `string` | Acción solicitada. El núcleo no la ejecuta. |
| `mode` | `persistent` \| `micro` | Modo de la acción. |
| `duration_ms` | `int` | `0` significa sin límite. |
| `context` | `object` | En el corte actual sale vacío. |

```json
{
  "event_id": "string",
  "action": "string",
  "mode": "persistent|micro",
  "duration_ms": "int",
  "context": "object"
}
```

## Invariantes

- `duration_ms` `0` significa sin límite.
- En el corte actual, `context` sale vacío (`[]` en PHP).
- El mensaje tiene exactamente las cinco claves del esquema: ni más ni menos.
- El núcleo no ejecuta acciones.
- El núcleo no conoce CMS, no consulta IP ni meteorología, no inyecta JavaScript y no depende de navegador ni de red.
- La ejecución pertenece siempre a los consumidores del Action Bus.

## Compatibilidad

- Las ampliaciones futuras solo pueden añadir claves opcionales.
- Ninguna clave existente cambia de significado.
- Un adaptador no puede definir, modificar, ampliar ni versionar este contrato.
- El contrato es del núcleo desde M0.

## Responsabilidades

| Pieza | Responsabilidad |
|-------|-----------------|
| Núcleo | Resolver reglas y ocurrencias, calcular fases y emitir mensajes. |
| Consumidores | Decidir qué hacer con el mensaje y ejecutarlo. |
| Adaptadores | Consumir el contrato sin modificarlo. |
