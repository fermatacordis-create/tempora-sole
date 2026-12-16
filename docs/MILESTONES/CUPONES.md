# 0.5.0 — Descuentos y cupones con fecha

El contrato del Action Bus no cambia: al bus solo va el identificador de la línea. El importe, el código y las categorías viven en el adaptador de WordPress. Solo aparece si hay WooCommerce.

## Descuento

- Baja el precio entre dos fechas, en toda la tienda o en las categorías elegidas (con sus subcategorías). Máximo 90 %.
- No se guarda nada en los productos. El precio se calcula al mostrarlo, así que al acabar o al apagarlo vuelve solo.
- Se calcula sobre el precio normal. Si el producto ya tiene una rebaja mejor, se queda esa; no se suman. Entre varios descuentos gana el mayor.
- El editor de productos y la API de gestión siguen viendo el precio real.
- Fuera: suscripciones y productos cuyo precio pone otro plugin en el carrito.

## Cupón

- Un código que solo funciona en sus fechas, en porcentaje o en importe, con compra mínima, categorías y opción de no valer para lo ya rebajado.
- No crea un cupón en WooCommerce. No deja usar un código que ya exista allí.
- Antes de empezar dice desde qué día vale; al acabar, que ya ha terminado.

## Asistente

Plantillas «Descuento en la tienda» y «Cupón con fecha». Black Friday, Cyber Monday y las rebajas ofrecen también el descuento, sin marcar. En los avisos, `{codigo}` y `{descuento}` se cambian por lo que se haya puesto.

## Caché de página

Al empezar y al acabar cada descuento se vacían las cachés conocidas (evento `tempora_price_change`). Al vaciarse queda programado el cambio siguiente.

## Límites

- Los cupones no cuentan usos: no hay «uno por cliente» ni «los 100 primeros».
- Si la caché no se vacía a tiempo, una página puede enseñar el precio anterior. El carrito y el pago siempre usan el correcto.
- El filtro «en oferta» de WooCommerce y los catálogos que se generan con tareas programadas no ven el descuento.
- En la Unión Europea, el precio tachado debe ser el más bajo de los 30 días anteriores. El plugin lo avisa, no lo comprueba.

## Cierre

Comprobado el 16 de diciembre de 2026 en una tienda con WordPress 6.7, WooCommerce y PHP 8.2: subcategorías, producto ya rebajado, rebaja futura, variantes, cupones antes, durante y después de su fecha, compra mínima, pedido completo, apagado con el carrito abierto y asistente. Sin errores de JavaScript ni avisos de PHP. Sin probar con una caché de página real.
