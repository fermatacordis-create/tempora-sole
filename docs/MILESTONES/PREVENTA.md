# 0.12.0 y 0.13.0 — Preventa, precio de lanzamiento y día de salida

El contrato del Action Bus no cambia. Se añade una acción del adaptador: `commerce.presale`.

## Preventa

- Se eligen productos o categorías y unas fechas. El cliente paga **todo el importe** al reservar.
- El producto sale **el día siguiente al último** de las fechas, el mismo día que escribe `{vuelta}`. No hay otro campo que rellenar.
- Mientras dura, el botón dice «Reservar» y la ficha, «Preventa. Disponible el 15 de enero de 2027. Pagas el importe completo al reservar.».
- El día se ve también en el carrito y al pagar, con el pago clásico y con bloques, y queda escrito en el pedido y en sus correos. Cambiar o borrar la línea de la agenda no cambia lo prometido.
- En la agenda se ve cuántas unidades hay reservadas. No cuentan los pedidos sin pagar, cancelados, fallidos o devueltos enteros.
- Los buscadores reciben el producto como reservable, con su fecha.

## Descargas

- Se pueden reservar, pero no bajar antes del día de salida, ni con la dirección directa del archivo. Ese día se abren solas.
- WooCommerce completa un pedido de descargas en cuanto se paga; con una preventa se queda en «Procesando». Si la tienda lo completa a mano, la descarga se abre antes.

## Precio de lanzamiento

- Es una casilla del descuento. La tienda dice «Precio de lanzamiento: 40 €. Después, 50 €.», sin nada tachado ni cartel de oferta: el precio de después aún no ha existido.
- Si al producto le toca otro descuento igual, gana el de lanzamiento. Si el otro es mayor, gana ese y se ve como una rebaja, con el precio normal tachado.
- Con variantes de precios distintos, el de después sale al elegir una.
- Un cupón que no vale para productos rebajados tampoco vale sobre un precio de lanzamiento.

## Asistente

Plantilla «Lanzamiento de un producto»: aviso con el día de salida, etiqueta «Preventa», la preventa y un precio de lanzamiento del 20 %. La cuenta atrás viene sin marcar.

## Día de salida (0.13.0)

- **A la tienda:** un correo a las 8 de la mañana con los productos que han salido, sus unidades y cuántos pedidos hay por entregar. Viene encendido. En el escritorio, en los pedidos y en Tempora, un aviso con el enlace a la lista de esos pedidos; desaparece al completarlos.
- **Al cliente:** un correo con su pedido y, si es un archivo, el enlace para bajarlo. Viene **apagado**. Solo a pedidos pagados (o contra reembolso ya aceptados) que siguen sin completar.
- Los dos se encienden, se apagan y se escriben en WooCommerce > Ajustes > Correos electrónicos.
- Manda el día escrito en cada pedido, también si la línea de la agenda se ha borrado.
- Si la tienda alarga la preventa, el día prometido no se escribe al cliente: se avisa a la tienda de quién la esperaba. Al cliente se le escribe el día nuevo. Las descargas sí se abren el día prometido.
- Cada reserva se avisa una sola vez. Se atienden 50 pedidos por minuto.

Límites: depende de las tareas programadas de WordPress, que en una web sin visitas pueden retrasarse; y de que la web envíe bien sus correos. Quien paga después del día de salida no recibe el correo. Si la preventa se acorta, se sigue avisando el día prometido.

Comprobado con los dos modos de guardar pedidos: tienda y cliente, apagado y encendido, pedidos cancelados y sin pagar, preventa alargada, 55 pedidos a la vez, texto sin formato, vista previa, lista filtrada y pantallas. Los correos se han interceptado, no se han enviado de verdad.

## Límites

- El producto tiene que estar publicado, con precio y con existencias. Para poner un tope de reservas, se usan las existencias de WooCommerce.
- Tempora no envía los pedidos ni los cambia de estado.
- Si un pedido mezcla algo reservado y algo disponible, la tienda decide si lo envía junto o separado. Completarlo abre también las descargas reservadas.
- Un pedido contra reembolso de descargas lo completa WooCommerce cuando la tienda lo marca como pagado.
- No se cobra una señal ni una parte: siempre todo.
- Sin preventa en suscripciones, productos externos ni agrupados (sí en los productos que forman el grupo: allí el día se ve en el carrito).
- Las unidades devueltas de un pedido que sigue vivo se siguen contando.
- El día se guarda en el idioma de la web en ese momento.
- En las fichas hechas con Divi, la etiqueta y el texto salen junto al precio: hace falta el módulo de precio. Con otros constructores, el texto puede no salir; el botón, el precio, el carrito y el pedido, sí.
- El módulo Tienda de Divi no pone botones de compra: ahí se ven la etiqueta y el precio, no «Reservar».

## Cierre

Comprobado el 17 de diciembre de 2026 con WooCommerce 11.3.2 y 9.8.8: ficha, listado, variantes, carrito, pago clásico y con bloques, pedido, correo, recuento, cancelación, descarga cerrada, abierta por fecha y abierta a mano, producto agotado, límites y cupones. Con un tema de bloques y con Storefront, en ordenador y en móvil. Asistente y formulario. Repetidas las pruebas de campañas, ofertas, cupones, horario y páginas. Plugin Check, sin errores ni avisos. Sin probar: pasarelas de pago externas.

## Divi (0.13.1)

Comprobado el 17 de diciembre de 2026 con Divi 5.20.1: ficha normal, ficha hecha con el constructor, plantilla para todos los productos, módulo Tienda, variantes, carrito, pago, pedido y descargas, en ordenador y en móvil.

- **Corregido:** la cabecera fija de Divi tapaba la barra de aviso. Ahora baja mientras la barra se ve y vuelve a su sitio al bajar la página o al cerrarla, también con la franja superior y con la barra de WordPress.
- **Corregido:** en las fichas hechas con el constructor, la etiqueta no salía en su sitio y el texto quedaba encima del título.
- Una ficha con módulos en el formato de Divi 4 se vio repetida en la prueba. Pasa igual con Tempora desactivado.
- Sin probar: el editor visual de Divi y las cabeceras hechas con su creador de temas.
