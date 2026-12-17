# 0.8.0 — Productos concretos, primeras compras y etiquetas

El contrato del Action Bus no cambia. Se añade una acción del adaptador: `commerce.label`.

## Productos concretos

- Descuentos, cupones y etiquetas se pueden limitar a unos productos, a unas categorías o a las dos cosas: vale lo que esté en la lista **o** en la categoría. Sin elegir nada, toda la tienda (la etiqueta sí pide algo).
- Un producto con variantes se elige entero.
- Si a un producto le tocan varios descuentos, se queda el mayor. A igualdad, el que no tiene límite.

## Primeras compras, sin código

- El descuento admite los mismos límites que los cupones: compras en total y por cliente. Se cuentan pedidos, no unidades.
- Al agotarse, el precio vuelve al normal para todos y se vacían las cachés conocidas. Si un pedido se cancela, la oferta vuelve.
- Si la oferta acaba o se agota mientras alguien está pagando, no se le cobra más sin avisar: se para el pago, se explica y se enseña el total nuevo. También cuando acaba por fecha.
- Opcional: en la ficha, «Precio para las 50 primeras compras. Quedan 12.». El número se pregunta al momento (`/wp-json/tempora/v1/left`), también si la página viene de una caché. Solo responde por las ofertas que lo enseñan.

## Etiquetas

- «Novedad» o lo que se escriba, sobre la foto en la tienda y junto al nombre en la ficha. Con fecha, productos y color.

## Asistente

Plantilla nueva «Producto nuevo»: etiqueta, aviso que lleva al producto y descuento para las primeras compras, sin marcar. «Descuento en la tienda» pasa a «Descuento con fecha» y deja elegir productos.

## Límites

- Un solo pedido con muchas unidades cuenta como una compra.
- Quien aún no ha escrito su correo ve la oferta aunque ya la haya gastado; se le avisa al pagar.
- Con Divi, las etiquetas salen encima del precio, si la ficha lleva el módulo de precio. No salen en las fichas hechas con Elementor u otro constructor, ni en el bloque antiguo «Todos los productos».
- Un descuento enseña tachado el precio normal. Para un producto nuevo, marcar «precio de lanzamiento» (0.12.0, `PREVENTA.md`).
- Los límites de la 0.7.0 siguen valiendo (`CUPONES.md`).

## Cierre

Comprobado el 16 de diciembre de 2026 con WooCommerce 9.8.5, pago clásico y de bloques, y los dos modos de guardar pedidos: lista y categoría, variantes, tres primeras compras, ocho clientes a la vez por la última, uno por cliente, oferta que acaba mientras se paga, cancelación y cupones por producto. Pantallas con un tema de bloques y con Storefront. Sin errores de JavaScript ni avisos de PHP. Sin probar con una caché de página real ni con pasarelas de pago externas.
