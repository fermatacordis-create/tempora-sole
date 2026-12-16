# 0.9.0 — Campañas

Una campaña es un nombre y unas fechas. Lo que hace son sus líneas de la agenda, en el orden en que están. El contrato del Action Bus no cambia: el orden vive en el adaptador de WordPress.

## En la web

- Lo que va después de un efecto breve espera a que acabe; lo que va después de una ventana, a que se cierre. Los avisos, cuentas atrás y efectos continuos no hacen esperar a nadie.
- En la segunda página que se visita no se repite lo que ya se vio: queda la barra.
- Con «reducir movimiento», la ventana sale sin esperar al confeti.
- Descuentos, cupones, etiquetas y páginas valen desde el principio de sus fechas.
- Si se agota una oferta con límite, los carteles y efectos de su campaña dejan de salir.

## Textos que se rellenan solos

`{descuento}`, `{codigo}`, `{compras}` y `{quedan}` salen de la oferta de la campaña; `{vuelta}` es el día siguiente al último y funciona también fuera de una campaña. `{quedan}` se pregunta al momento; si no hay respuesta, ese cartel no sale. Un texto que cita algo que la campaña no tiene no se puede guardar.

## En el escritorio

- «Nueva campaña» y «Añadir a esta campaña»; subir y bajar; sacar una línea o meterla en otra campaña.
- Cambiar las fechas de la campaña cambia las de sus líneas, salvo las que tienen «Otras fechas».
- Apagar la campaña apaga todo sin tocar cada línea. Borrarla borra lo que lleva.
- «Ver en la web» enseña lo guardado, solo al administrador, aunque esté apagada o no sea su fecha. No cambia los precios.

## Asistente

Plantilla nueva «Oferta para los primeros»: confeti, ventana, barra con las que quedan y descuento para 50 compras. Las plantillas con varias piezas marcadas crean una campaña; los festivos del país siguen yendo sueltos. Lo que ya estaba en la agenda no cambia.

## Límites

- Si una campaña tiene varias ofertas, los textos hablan de la primera, y basta que se agote una para que los carteles dejen de salir.
- La etiqueta de un producto no se quita al agotarse la oferta.
- El orden es dentro de cada campaña. Dos campañas a la vez no se esperan entre sí, aunque nunca hay dos ventanas abiertas.

## Cierre

Comprobado el 16 de diciembre de 2026 con WooCommerce y navegador: orden completo, segunda visita, móvil, movimiento reducido, oferta agotada con una compra real, vista previa, edición entera de una campaña y errores. Repetidas las pruebas de ofertas, cupones, pantallas, tienda y páginas. Sin errores de JavaScript ni avisos de PHP. Sin probar con una caché de página real.
