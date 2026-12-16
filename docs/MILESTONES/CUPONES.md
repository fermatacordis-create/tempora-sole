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

## Límite de usos (0.7.0)

- «Usos en total» (los 100 primeros) y «Usos por cliente» (uno por persona). Vacíos, sin límite.
- No hay contador: cada pedido lleva apuntado su cupón (`_tempora_coupon`) y se cuentan los pedidos. Cancelado, fallido o en la papelera no cuenta; si se recupera, vuelve a contar. Un reembolso sí cuenta, como en WooCommerce.
- Un pedido sin pagar guarda su uso lo mismo que WooCommerce guarda las existencias (60 minutos de serie).
- Dos clientes que pagan a la vez el último uso pasan de uno en uno (`GET_LOCK` de MySQL). Al que se queda sin él se le quita del carrito y se le pide que revise el total.
- Al cliente se le reconoce por su cuenta o por su correo de facturación, sin distinguir mayúsculas.
- Si el cupón se repite cada año, la cuenta empieza de cero cada vez. Cambiar las fechas o el código no la pone a cero; borrar la línea y crear otra, sí.
- La agenda dice cuántos van («12 de 100 usos») y «Agotado».

## Asistente

Plantillas «Descuento en la tienda» y «Cupón con fecha». Black Friday, Cyber Monday y las rebajas ofrecen también el descuento, sin marcar. En los avisos, `{codigo}` y `{descuento}` se cambian por lo que se haya puesto.

## Caché de página

Al empezar y al acabar cada descuento se vacían las cachés conocidas (evento `tempora_change`). Al vaciarse queda programado el cambio siguiente.

## Límites

- Quien compra con otro correo y sin cuenta cuenta como otra persona, igual que en WooCommerce.
- El aviso que anuncia un cupón no se quita al agotarse: sigue hasta su fecha.
- Si un pedido se queda sin pagar más de 60 minutos y se paga después, puede pasarse del límite en uno.
- Las renovaciones de suscripciones pueden contar como usos. Sin probar.
- Con varias bases de datos que escriben a la vez (Galera), dos pagos simultáneos podrían pasarse del límite.
- Si la caché no se vacía a tiempo, una página puede enseñar el precio anterior. El carrito y el pago siempre usan el correcto.
- El filtro «en oferta» de WooCommerce y los catálogos que se generan con tareas programadas no ven el descuento.
- En la Unión Europea, el precio tachado debe ser el más bajo de los 30 días anteriores. El plugin lo avisa, no lo comprueba.

## Cierre

Comprobado el 16 de diciembre de 2026 en una tienda con WordPress 6.7, WooCommerce y PHP 8.2: subcategorías, producto ya rebajado, rebaja futura, variantes, cupones antes, durante y después de su fecha, compra mínima, pedido completo, apagado con el carrito abierto y asistente. Sin errores de JavaScript ni avisos de PHP. Sin probar con una caché de página real.

Límites de uso comprobados el mismo día con WooCommerce 9.8.5, con el pago clásico y el de bloques y con los dos modos de guardar pedidos: agotado, cancelar y recuperar, pedido sin pagar, misma persona y ocho clientes pagando a la vez el último uso (lo consigue uno).
