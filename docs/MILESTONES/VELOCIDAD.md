# 0.13.2 — Que los adornos no retrasen la página

El Action Bus y el núcleo no cambian: todo está en el adaptador de WordPress.

## Qué hace

- **Los dibujos de los efectos** (`effects.js`) se piden cuando la página ha terminado de cargar y el navegador está libre. No se piden si el visitante prefiere menos movimiento, si paró la animación o si hoy no toca ningún efecto.
- **Las campañas** esperan a que llegue el dibujo. Si la descarga falla, siguen con el paso siguiente.
- **Los estilos** se escriben dentro de la página, con el mecanismo propio de WordPress: no hay que esperar otra descarga. Si la página ya lleva muchos estilos escritos, WordPress puede volver a enlazarlos.
- **Una barra ya cerrada** se quita antes de pintar, y la página no da un salto.

Ya estaba así antes: los scripts van al final con `defer`, y el efecto flota sobre la página sin mover nada. `IntersectionObserver` no hace falta: el efecto ocupa toda la pantalla, no un sitio de la página.

## Medidas

Lighthouse en modo móvil, ficha de producto de la tienda local, barra y nieve, mediana de tres:

| | Sin Tempora | 0.13.1 | 0.13.2 |
|---|---|---|---|
| Nota | 92 | 91 | 92 |
| Primera pintura | 2,31 s | 2,41 s | 2,26 s |
| Contenido principal | 3,01 s | 3,08 s | 3,08 s |
| Salto de la página | 0,000 | 0,001 | 0,001 |

Son medidas de una tienda local: las diferencias de menos de una décima pueden ser ruido. Una web lenta por otros motivos lo seguirá siendo.

## Límites

- Con la cabecera fija de Divi, la barra mueve la cabecera al cargar: 0,006 en ordenador y 0,009 en móvil (Google da por bueno hasta 0,1).
- Una barra que sale después de otro paso de la campaña sí empuja la página hacia abajo. No se guarda un hueco vacío.
