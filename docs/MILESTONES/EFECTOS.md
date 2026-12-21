# 0.14.0 — Los efectos, dibujados de nuevo

Hecho el 21 de diciembre de 2026, en local. El contrato del Action Bus y la agenda no cambian.

## Los diez efectos

Cada figura se dibuja una vez con todo su detalle y luego se estampa. Lo lejano es pequeño, lento y tenue; lo muy cercano, borroso. El viento sopla a rachas, igual para todo.

- **Nieve:** copos de seis brazos, con reborde azul para que se vean sobre blanco.
- **Lluvia:** cae inclinada y salpica abajo.
- **Hojas y pétalos:** arce, roble y abedul con nervios; pétalos de cerezo y alguna flor entera.
- **Confeti:** sale disparado desde las dos esquinas, con serpentinas.
- **Corazones:** con brillo, y laten.
- **Farolillos:** de papel, con la llama dentro.
- **Fuegos:** sube el cohete y revienta en esfera, anillo, doble o palmera.
- **Luces:** bombillas en su cable, que se encienden por turnos y sin destellos bruscos.
- **Destello de sol:** rayos que giran despacio y polvo en la luz.

`effects.js` pesa unos 10 KB comprimido y se sigue descargando con la página ya cargada. En un móvil lento simulado (procesador seis veces más lento) ninguno baja de 40 imágenes por segundo.

## La sorpresa

En Ajustes, apagada por defecto. Quien pulsa tres veces seguidas una cuenta atrás ve asomar a un viajero del tiempo con una frase. Una vez por visita; `egg.js` solo se descarga entonces. Quien pidió menos movimiento recibe solo la frase.

- Tres toques y no el botón derecho: funciona igual en móvil y no quita el menú del navegador.
- La cápsula es un dibujo propio. No es la cabina azul de *Doctor Who*, que es marca registrada.
- **Doce uvas:** si una cuenta atrás termina con el año, cae una por segundo en los últimos doce, y al final felicita.

## Descartado

- Avisos que se quejan porque no se compra, botones que huyen y páginas que se repiten al bajar: molestan a quien quiere comprar y presionan.
- El sonido, por ahora.
