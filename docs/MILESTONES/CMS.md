# Tempora en PrestaShop, OpenCart y Magento (0.5.0), Drupal, Joomla y TYPO3 (0.4.0)

**La tanda del 27 de diciembre de 2026 (0.5.0 las tiendas, 0.4.0 los demás), publicada en GitHub el 29 de diciembre:** lo de WordPress 0.21.1, 0.21.2 y 0.22.0.

- **Plantillas de todo el año en el asistente:** Carnaval, Semana Santa, abuelos, Blue Monday, jardín, cambio de armario, verano y frío, nieve, días de la Tierra, del medio ambiente y de los animales, deporte, fin de curso y de trimestre, Sant Jordi, Sant Joan, fiestas del pueblo y de las comunidades, festivales, temporada turística, escapadas en festivos, Todos los Santos, comuniones, bodas y la renta, en tres grupos nuevos: «A lo largo del año», «Curso escolar» y «Fiestas locales y turismo».
- **No tapar el menú del móvil** y **botón traducible:** los textos del botón «Parar la animación» y de «Quedan N» van también en la página como texto oculto (`#tempora-text`), para que los traduzcan los traductores de webs.
- No cambia nada más: el código propio de cada sistema es el mismo de la tanda anterior.

**La tanda del 22 de diciembre de 2026 (0.4.0 las tiendas, 0.3.0 los demás), publicada en GitHub:** lo de WordPress 0.20 y 0.21.

- **Campañas enteras desde el asistente:** Navidad hasta Reyes, Black Friday, San Valentín, Halloween, rebajas de enero y de verano, vuelta al cole, Día de la Madre y del Padre, Día del Soltero, Día de la Mujer, horarios de Navidad y de Semana Santa, carta de temporada y los grupos «Restaurantes y bares» y «Servicios y citas».
- **Felicitar los festivos**, por país, y **el saludo en el idioma de la visita:** el campo «Quién lo ve» enseña un aviso solo a quien tiene el navegador en esos idiomas. Lo decide el navegador; Tempora no mira de dónde es nadie ni guarda nada. Plantillas del Año Nuevo lunar y del Medio Otoño.
- **«Lo que viene»** encima de la agenda, los huecos «[…]» que no salen en la web hasta escribirlos, «Moverlo» unos días y ver una campaña en la web antes de su fecha.
- Siguen siendo solo de WordPress los cupones, el límite de compras, las preventas, las páginas con fecha, la página no encontrada, las obras y la escalera de la paciencia. En las tiendas, las campañas llevan su descuento con fechas.

**La tanda del 21 de diciembre de 2026 (0.3.0 las tiendas, 0.2.0 los demás), publicada en GitHub:**

- **Arreglado:** los eventos y enlaces escritos en JSON volvían deformados a Ajustes, que luego no dejaba guardarlos. Estaba en todas las versiones anteriores de los seis.
- Los diez efectos, redibujados. La sorpresa de las cuentas atrás y las doce uvas. Los comentarios de la web (`docs/PERSONAJE.md`). Todo apagado de serie.
- Siguen siendo solo de WordPress la escalera de la paciencia, la página 404 y las páginas en obras.
- En Joomla, el instalador solo copia los archivos que nombra su lista. `bin/build-cms.sh` no empaqueta si falta alguno.

La 0.1.0 de los seis, publicada en GitHub el 21 de diciembre de 2026. La 0.2.0 de PrestaShop (descuentos), publicada el mismo día. La 0.2.0 de OpenCart (descuentos), publicada el mismo día. La 0.2.0 de Magento (descuentos), publicada el mismo día.

**La 0.1.0 de Magento no arrancaba, y se ha retirado:** el archivo publicado llevaba una línea repetida que PHP no admite, y puede dejar la tienda sin funcionar. La copia del laboratorio no la tenía. La 0.2.0 lo corrige, y `bin/build-cms.sh` ya no empaqueta nada que PHP no entienda.

## Qué hace en cada sistema

| | WordPress | PrestaShop, Drupal, Joomla, Magento, TYPO3, OpenCart | Moodle |
|---|---|---|---|
| Avisos, cuentas atrás, ventanas y efectos | Sí | Sí | No |
| Campañas en orden y asistente con plantillas | Sí | Sí | No |
| Horario del comercio y cómo escribir | Sí | Sí | No |
| Ver algo en la web antes de su fecha | Sí | Sí | No |
| Calendarios revisados y aviso anual | Sí | Sí | No |
| Descuentos con fechas | Sí, con WooCommerce | **Solo PrestaShop, OpenCart y Magento** | No |
| Límite de compras, cupones, preventas y etiquetas | Sí, con WooCommerce | **No** | No |
| Páginas que se abren y se cierran solas | Sí | **No** | No |
| Exámenes y entregas | No | No | Sí |

Lo que un sistema no tiene no aparece en su pantalla.

## Versiones

| Sistema | Declarado | Probado | Dónde está la pantalla |
|---|---|---|---|
| PrestaShop | 8.0 a 9.x | 8.1.7 (PHP 8.1) y 9.2.0 | Personalizar › Tempora |
| Drupal | 10.3 o posterior, y 11 | 10 y 11.4 | Administración › Tempora (`/admin/tempora`) |
| Joomla | 5 y 6 | 5 y 6.2.2 | Componentes › Tempora |
| Magento | 2.4 | Mage-OS equivalente a 2.4.9 | Contenido › Tempora |
| TYPO3 | 13.4 y 14.3 | 13.4.42 y 14.3.14 | Web (en la 14, Content) › Tempora |
| OpenCart | 3.0.5 y 4.1 | 3.0.5.1 y 4.1.0.4 | Tempora, en el menú |

Necesitan PHP 8.1 o posterior (TYPO3, 8.2). El núcleo se escribe para PHP 8.2; al hacer el ZIP se quita lo único que la 8.1 no entiende (`readonly class`).

## Cómo se instala

- **PrestaShop:** Módulos › Subir un módulo, con el ZIP.
- **Drupal:** descomprimir en `modules/contrib/` y activarlo.
- **Joomla:** Sistema › Instalar extensiones, con el ZIP. Lleva la pantalla y el complemento que lo enseña en la web, que se enciende solo.
- **Magento:** descomprimir en la carpeta de la tienda y ejecutar `bin/magento module:enable NotoriusVision_Tempora` y `bin/magento setup:upgrade`. Para actualizar, lo mismo; `setup:upgrade` hace falta siempre, porque Magento guarda código generado de la versión anterior. En modo producción, después, `bin/magento setup:di:compile` y `bin/magento setup:static-content:deploy`, como con cualquier módulo. En modo producción, también `setup:di:compile` y `setup:static-content:deploy`.
- **TYPO3:** Extensiones › Subir, con `tempora_0.2.0.zip` sin cambiarle el nombre; o con Composer, como paquete local.
- **OpenCart:** descomprimir y subir el `tempora.ocmod.zip` de la versión (carpeta `opencart-4` u `opencart-3`) en Extensiones › Instalador, sin cambiarle el nombre. Después, activarlo en Extensiones › Módulos. Para actualizar, en la 3 basta con subir el nuevo y abrir el panel; en la 4, OpenCart no deja subirlo encima: hay que desactivarlo en Módulos, desinstalarlo y borrarlo en el Instalador, y poner el nuevo. La agenda se conserva, si en Ajustes no se marcó borrarla.

Al desinstalar en PrestaShop, Drupal, Joomla y OpenCart se conserva la agenda, salvo que en Ajustes se marque borrarlo todo. En Magento la agenda queda en la tabla `flag`; en TYPO3 con Composer, en `sys_registry`.

## Los descuentos en PrestaShop

Un porcentaje, entre dos fechas o en los días de un calendario, para toda la tienda, para unos productos o para unas categorías y las que cuelgan de ellas.

- **No se guarda nada en los productos.** PrestaShop calcula cada precio y avisa (`actionProductPriceCalculation`); si Tempora lo mejora, se cambia ahí. Al acabar la fecha, al apagarlo o al desinstalar, el precio de siempre vuelve solo.
- **No se suman: gana el más bajo.** Vale para los precios específicos del producto, sean porcentaje, importe, precio fijo o por cantidad. El descuento del grupo de clientes se sigue aplicando al final, como hace PrestaShop.
- **Se ve como un descuento de PrestaShop:** precio tachado, etiqueta «-25 %», carrito, línea del pedido. Un vale que excluye los productos rebajados también excluye estos.
- **La página «Ofertas»** incluye estos productos mientras dura el descuento. Entonces no enseña filtros.
- **En el panel de la tienda, el servicio web y las tareas programadas** se ven los precios normales. Un pedido creado a mano desde el panel no lleva el descuento.
- **Lo guardado en la caché de la portada** se vacía solo en la primera visita después de empezar o acabar un descuento.

No llega a: el bloque «En oferta» de la portada, y ordenar o filtrar por precio, que usan el precio normal, porque leen directamente la tabla de precios específicos o la de productos. Un módulo de caché de páginas enteras debe escuchar `actionTemporaSettingsSaved`.

El código está en `adapters/prestashop/classes/TemporaPrices.php`. Lo que no depende de la tienda (qué descuentos están en curso y cuál le toca a un producto) está en `adapters/web/src/Offers.php` y `src/Site/Discounts.php`, listo para otra tienda: su `Host` tiene que poner también la interfaz `Shop`.

## Los descuentos en OpenCart 3 y 4

Lo mismo que en PrestaShop: un porcentaje con fechas, sin guardar nada en los productos, que no se suma a otra rebaja y desaparece solo.

- **Se ve como una oferta de OpenCart:** precio tachado y nuevo en la ficha, las categorías, el buscador y la portada. La página «Ofertas» incluye estos productos, bien contados y ordenados.
- **El carrito** hace sus propias cuentas y no avisa a nadie. Se cambia, al empezar la página, por uno que amplía el que haya y ajusta el precio de cada línea; los totales, los impuestos y el pedido salen de ahí. Si no se puede ampliar, no hay descuento tampoco en la ficha: nunca se promete un precio que no se cobra.
- **El precio de las opciones** no se rebaja: así tratan sus ofertas OpenCart y sus fichas.
- **Lo que se cobra por plazos o suscripción** no se toca. Un precio puesto a mano al corregir un pedido (OpenCart 4), tampoco.
- **Variantes** (OpenCart 4): lo que se elige para un producto vale también para ellas.
- **Los pedidos que se hacen o corrigen desde el panel** pasan por la tienda y llevan el descuento, igual que las ofertas de OpenCart. Probado en la 3; en la 4 usa el mismo camino, sin probar. En las fichas del panel se ve el precio normal.

No llega a ordenar por precio una categoría, que usa el precio guardado, ni a los módulos que lean los precios directamente de la base de datos: enseñarán el normal, aunque el carrito cobre el rebajado.

El código está en `adapters/opencart/TemporaPrices.php` y `TemporaCart.php`; el mismo sirve para las dos versiones.

## Los descuentos en Magento

Lo mismo: un porcentaje con fechas, sin guardar nada en los productos ni en las reglas de precios, que no se suma a otra rebaja y desaparece solo.

- **Magento compara varios precios y se queda el más bajo** (oferta, regla de catálogo, por cantidad). Tempora añade uno más, tanto en la ficha y las listas como en el carrito y el pedido. Llega también a GraphQL y a la caja, que va por REST.
- **Productos con tallas o colores:** lo que se elige para el producto, o para su categoría, vale para cada talla. También se puede elegir una sola.
- **Paquetes y grupos** no tienen precio propio: se eligen los productos que llevan dentro, y por eso el buscador no los ofrece. En un paquete de precio fijo no hay descuento.
- **Páginas guardadas:** la primera visita después de empezar o acabar un descuento las vacía. Con Varnish lo hace la tarea programada, cada cinco minutos. Los carritos a medias se vuelven a sumar al abrirlos.
- **Los pedidos hechos desde el panel** pasan por el mismo cálculo, como con las reglas de catálogo. Los vales y reglas de carrito se aplican después, encima.

Ordenar o filtrar por precio usa el índice de precios de Magento, con el normal. En las listas, un producto con tallas enseña «Desde» y el precio rebajado, sin tachar el anterior: así lo hace el tema de Magento. El carrito pequeño de la cabecera puede tardar en ponerse al día hasta que el cliente cambie algo.

El código está en `adapters/magento/Model/Prices.php`.

## Cómo se traduce

Un solo catálogo sirve para los seis: `adapters/web/languages/tempora.pot` (vale para los seis). Va dentro de cada ZIP, en `engine/languages/`.

1. Abrir `tempora.pot` con Poedit u otro programa y guardar como `tempora-fr_FR.po` (idioma y país).
2. Dejar el `.po` en `engine/languages/`. No hay que compilar nada.

Si no hay traducción para el país, se usa la del mismo idioma en otro. Lo que falte sale en inglés. El español está completo.

El nombre y la descripción que cada sistema enseña en su lista de extensiones van aparte, en su formato: `language/` en Joomla, `i18n/` en Magento, `Resources/Private/Language/` en TYPO3.

**WordPress** tiene su propio `.pot` (`adapters/wordpress/languages/`), porque lleva más pantallas.

**Moodle** guarda los textos en archivos PHP. `bin/moodle-po.php` saca `adapters/moodle/languages/local_tempora.pot` (76 textos), y con `php bin/moodle-po.php fr.po fr` convierte un `.po` traducido en el archivo que Moodle lee.

`bin/build-languages.sh` rehace todos los catálogos.

## Cómo está hecho

Las pantallas se escriben una sola vez, en `adapters/wordpress/includes/`. `bin/build-engine.php` las copia dentro de cada ZIP junto al núcleo, y `adapters/web/` pone lo que en WordPress ponen las funciones del sistema. Cada sistema solo aporta un `Host`: dónde guardar, qué idioma y zona horaria hay, quién ha entrado y cómo vaciar la caché. El Action Bus no se ha tocado.

## Pruebas

De punta a punta con navegador en las once versiones de la tabla, 0 fallos: guardar un aviso y un horario, avisar de un dato mal escrito, el asistente entero, la web como visitante en dos visitas seguidas, cerrar un aviso, ver una campaña antes de su fecha con el enlace firmado y sin la firma, que esa vista previa no se quede en la caché, nada en el carrito ni donde se entra a la cuenta, no entrar sin sesión y no aceptar un envío falso. Además: desinstalar con y sin borrar en PrestaShop, Drupal, Joomla y OpenCart.

Descuentos en PrestaShop 8.1.7 y 9.2.0, 0 fallos: 1.307 comprobaciones de precio en cada una (nueve clases de precio específico, con y sin impuestos, con variante, por cantidad, con grupo y preguntando en distinto orden); y con navegador, crearlo en la agenda y en el asistente, ficha, categoría, portada, «Ofertas», carrito, vale, pedido cobrado en euros y en dólares, actualizar desde la 0.1.0 y volver al precio normal al apagarlo.

Descuentos en OpenCart 3.0.5.1 y 4.1.0.4: 245 y 347 comprobaciones de precio (ofertas y descuentos por cantidad, con y sin opciones, impuestos, orden, páginas, plazos, variantes y a quién le toca), 0 fallos de Tempora; y con navegador, el mismo recorrido que en PrestaShop, con pedidos en dólares y en euros y actualización desde la 0.1.0, 0 fallos. En la 4.1.0.4 de prueba, la página «Ofertas» de OpenCart sale vacía aunque haya ofertas, también con Tempora apagado; con un descuento de Tempora en curso, salen todas.

Descuentos en Magento (Mage-OS equivalente a 2.4.9): 219 comprobaciones de precio (oferta, regla de catálogo y precio por cantidad, impuestos incluidos o no, tallas, paquetes, y a quién le toca), 0 fallos; y con navegador, crearlo, página ya guardada que se renueva, carrito empezado antes, categoría, tallas, GraphQL, pedido de invitado por la vía de la caja y vuelta al precio normal, 0 fallos. Repetido con la tienda compilada y en modo producción: igual, y la tarea programada funciona. Sin probar: Varnish.

En el ZIP de Magento, las clases del motor terminan en `.inc`. Al compilar, Magento abre cada `.php` del módulo y guarda esas clases en su configuración, y la tienda no arrancaba. Lo hace `bin/build-cms.sh`; en el repositorio siguen siendo `.php`.

La tanda 0.4.0 y 0.3.0 (22-dic), en las mismas once instalaciones, actualizando desde lo publicado: el recorrido anterior, 0 fallos, y uno nuevo: un aviso solo para el chino (lo ve un navegador en chino, no uno en castellano), el asistente añade las rebajas de enero y la felicitación del Año Nuevo lunar con su idioma, «Lo que viene» las anuncia, la campaña se ve en la web antes de su fecha con su enlace firmado, y todo se borra al acabar. 0 fallos en las once.

La tanda 0.3.0 y 0.2.0, actualizando desde lo publicado en las once versiones: el mismo recorrido y, además, el JSON de ida y vuelta, los comentarios con su botón de silencio, la nieve nueva y todo apagado otra vez, 0 fallos. PrestaShop repite sus 1.307 comprobaciones de precio en cada versión. Magento, compilado y en modo producción.

La tanda 0.5.0 y 0.4.0 (27 al 29-dic), en las mismas once instalaciones, actualizando desde lo publicado: el aviso solo para el chino, el texto oculto del botón en la página, los tres grupos nuevos y ocho plantillas en el asistente (Carnaval, fin de curso, Sant Jordi, Blue Monday, Sant Joan, escapadas, fiestas del pueblo y cierre de temporada), añadir el Carnaval, el fin de curso y el Blue Monday, el Carnaval atado a su fiesta, verlo en la web antes de su fecha con el enlace firmado, y todo borrado al acabar. 0 fallos en las once. En PrestaShop, vaciar la caché como administrador del contenedor deja la carpeta sin permiso para la web: hay que devolvérsela (`chown www-data var`).

## Límites

- **Magento:** probado en modo desarrollo y producción; con Varnish, no.
- **TYPO3:** probado con Composer; la subida del ZIP desde el panel y el borrado al desinstalar, no.
- **Varias tiendas** (PrestaShop, Magento, OpenCart) o varios sitios (TYPO3): una sola agenda para todas.
- **Textos de los avisos:** uno para todos los idiomas de la web, como en WordPress.
- **Magento en el móvil:** su panel no se adapta a pantallas pequeñas.
- El módulo no está firmado ni enviado a ningún directorio (PrestaShop Addons, drupal.org, Joomla Extensions Directory, Adobe Commerce Marketplace). Cada uno tiene su propia revisión.
