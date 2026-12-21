# Tempora en PrestaShop, Drupal, Joomla, Magento, TYPO3 y OpenCart (0.1.0)

PrestaShop, Drupal, Joomla y Magento, publicados en GitHub el 21 de diciembre de 2026. TYPO3 y OpenCart, hechos en local el mismo día, sin publicar.

## Qué hace en cada sistema

| | WordPress | PrestaShop, Drupal, Joomla, Magento, TYPO3, OpenCart | Moodle |
|---|---|---|---|
| Avisos, cuentas atrás, ventanas y efectos | Sí | Sí | No |
| Campañas en orden y asistente con plantillas | Sí | Sí | No |
| Horario del comercio y cómo escribir | Sí | Sí | No |
| Ver algo en la web antes de su fecha | Sí | Sí | No |
| Calendarios revisados y aviso anual | Sí | Sí | No |
| Descuentos, cupones, preventas y etiquetas | Sí, con WooCommerce | **No** | No |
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
- **Magento:** descomprimir en la carpeta de la tienda y ejecutar `bin/magento module:enable NotoriusVision_Tempora` y `bin/magento setup:upgrade`. En modo producción, también `setup:di:compile` y `setup:static-content:deploy`.
- **TYPO3:** Extensiones › Subir, con `tempora_0.1.0.zip` sin cambiarle el nombre; o con Composer, como paquete local.
- **OpenCart:** descomprimir y subir el `tempora.ocmod.zip` de la versión (carpeta `opencart-4` u `opencart-3`) en Extensiones › Instalador, sin cambiarle el nombre. Después, activarlo en Extensiones › Módulos.

Al desinstalar en PrestaShop, Drupal, Joomla y OpenCart se conserva la agenda, salvo que en Ajustes se marque borrarlo todo. En Magento la agenda queda en la tabla `flag`; en TYPO3 con Composer, en `sys_registry`.

## Cómo se traduce

Un solo catálogo sirve para los seis: `adapters/web/languages/tempora.pot` (491 textos). Va dentro de cada ZIP, en `engine/languages/`.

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

## Límites

- **Magento:** probado en modo de desarrollo, no en producción ni con Varnish.
- **TYPO3:** probado con Composer; la subida del ZIP desde el panel y el borrado al desinstalar, no.
- **Varias tiendas** (PrestaShop, Magento, OpenCart) o varios sitios (TYPO3): una sola agenda para todas.
- **Textos de los avisos:** uno para todos los idiomas de la web, como en WordPress.
- **Magento en el móvil:** su panel no se adapta a pantallas pequeñas.
- El módulo no está firmado ni enviado a ningún directorio (PrestaShop Addons, drupal.org, Joomla Extensions Directory, Adobe Commerce Marketplace). Cada uno tiene su propia revisión.
