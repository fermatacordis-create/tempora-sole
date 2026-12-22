# 0.6.0 — Páginas con fecha

La «landing temporal» del PRD. El contrato del Action Bus no cambia: el núcleo emite `page.open` mientras la página debe estar abierta; qué página es vive en el adaptador.

## Qué hace

- Una página de WordPress se abre y se cierra sola, entre dos fechas o con un día del calendario.
- No se cambia la página ni su estado: se decide en cada visita. No depende de las tareas programadas.
- Cerrada, no sale en la visita directa, los menús, las listas de páginas, el buscador, el mapa del sitio de WordPress y de Yoast, la API ni al incrustarla. Quien puede editarla la sigue viendo, con un aviso en la barra de arriba.
- Opción de ponerla como portada esos días. Los ajustes de lectura de WordPress no se tocan.
- Fuera de fecha: una pantalla con el día en que abre y cuenta atrás (al llegar a cero se abre sola), o que ya ha terminado; textos y color editables. O bien lleva a otra dirección, con redirección temporal (302).
- Códigos: 404 antes de abrir y 410 si ha terminado y no se repite.
- Una página puede tener varias fechas, en varias líneas.

## Seguridad al equivocarse

- No se pueden cerrar la portada, la página del blog, la de privacidad ni las de la tienda.
- Si algo falla al calcular las fechas, la página queda cerrada.
- Si la página está en borrador, la agenda dice «Falta publicar la página», y la portada no cambia.
- Al apagar o borrar la línea, la página vuelve a verse: el plugin lo avisa con un enlace para editarla.

## Asistente

Plantilla «Página con fecha», con un aviso que enlaza con ella. Black Friday también la ofrece, sin marcar.

## Caché de página

La página no se guarda nunca en caché. Las demás (menús y portada) se vacían al empezar y al acabar (evento `tempora_change`, el mismo que usan los descuentos).

## Límites

- Solo páginas; no entradas ni productos.
- Solo la página elegida: las que cuelgan de ella se siguen viendo.
- Las imágenes y los archivos de la página tienen su propia dirección y no se esconden.
- Un enlace escrito a mano dentro de un texto no se quita: lleva a la pantalla de «todavía no».
- Con un plugin de varios idiomas, cada traducción es otra página y se programa aparte. Sin probar como portada.
- Los mapas del sitio de otros plugins de SEO, salvo Yoast, pueden seguir listando la dirección.
- Si una caché no se vacía a tiempo, la portada o un menú pueden cambiar tarde; la página, no.
- Si coinciden dos páginas como portada, sale la primera de la agenda.

## Cierre

Comprobado el 16 de diciembre de 2026 con WordPress 6.7, PHP 8.2, un tema de bloques y uno clásico: antes, durante y después en diez sitios distintos, portada, redirección, destino a sí misma, página en borrador, menú con submenú, asistente, móvil y un cambio de día real con el visitante delante. La tienda, sin cambios. Sin errores de JavaScript ni avisos de PHP. Sin probar con Yoast ni con una caché de página real.

## 0.16.0 — En obras

Casilla en cada página con fecha, apagada de serie: hasta que abre, al pie de la cuenta atrás sale una obra en marcha. **Los Minutos**, una cuadrilla de relojes de bolsillo, montan un reloj grande al que le faltan números y una aguja. Personajes y dibujo propios (`assets/works.svg`), sin nada de terceros.

- Son unos 9 KB dentro de la propia página: no carga el resto de la web ni usa JavaScript para dibujar.
- Uno martillea en el andamio, otro aprieta un engranaje, otro descansa en la grúa y tres van y vienen con un número, una pala y una carretilla.
- Botón para pararla. Quien pide menos movimiento la ve quieta.
- Si la página ya ha terminado o no tiene fecha de apertura, no sale.
- Sin desenfoque de fondo: mover a pantalla completa algo desenfocado cansa a los móviles.

## 0.17.0 — Toda la web en obras

Un botón en la pantalla de Tempora, arriba del todo, cierra la web entera sin elegir página ni fecha. Otro clic la abre. Apagado de serie.

- Los visitantes ven la frase, «Esta web está en obras» y a los Minutos. La frase y el color se pueden cambiar, y hay un enlace para verlo antes de cerrar.
- Quien puede escribir en la web la sigue viendo entera, con un aviso en la barra de arriba. Los clientes con cuenta, no.
- Responde 503 con «vuelve en una hora» y no se guarda en ninguna caché: los buscadores no borran lo que ya conocen, si dura poco.
- También se cierran las entradas, los feeds, el mapa del sitio y la lectura del contenido y de los productos por la API.
- Siguen abiertos: la entrada de usuarios (aunque un plugin la haya cambiado de sitio), `robots.txt`, `/.well-known/`, los avisos de los bancos y la vuelta de quien estaba pagando.
- Al desactivar el plugin se abre, y no vuelve cerrada al activarlo.

Límites: quien ya tenía la tienda abierta puede acabar su compra. Las imágenes y los archivos tienen su propia dirección y no se esconden. Una copia guardada fuera de WordPress (Cloudflare u otra) hay que vaciarla a mano.

## 0.18.0 — La página «en construcción», nueva

Sustituye a la escena de los relojes de la 0.16.0. Parte de la página que diseñó el owner y sale igual en una página con fecha y en toda la web.

- Pantalla completa: atardecer, grúa con gancho y baliza, excavadora, camión, andamio con un currante martilleando y tres más que cruzan con llave inglesa, pala y carretilla. Todo desenfocado; delante, el cartel de obra, la frase y la cuenta atrás.
- Sigue al ratón, sube polvo del suelo y las teclas `[` y `]` cambian el desenfoque. El de partida se elige en el panel (de 0 a 24, viene en 8).
- La web entera puede llevar fecha: enseña la cuenta atrás y se abre sola a esa hora. Sin fecha no hay cuenta atrás.
- Los currantes son dibujo propio: piel de persona, ojos normales, chaleco reflectante y cascos de varios colores (0.18.1), para que no se confundan con personajes de otros.
- Botón para pararla. Quien pide menos movimiento la ve quieta. No pide nada a la red: dibujo, estilos y código van dentro (`assets/works.svg`, `.css` y `.js`).
- El color de fondo ya no se usa aquí: la escena tapa toda la pantalla.

## 0.19.0 — Páginas sueltas, escenas y mensajes

- **Solo algunas páginas.** «En obras» puede cerrar toda la web o solo las páginas que se marquen. Con páginas sueltas, la portada, los listados, la tienda y la API siguen abiertos; esas páginas dan 503 con «vuelve luego», igual que la web entera.
- **Cinco escenas más**, del diseño del owner: oficina, reloj, fábrica, escultor y capilla. La fábrica lleva un operario propio (gorra, gafas, mono y taladro), no un personaje conocido; la capilla es una capilla cualquiera. Se elige una en el panel, o «una distinta en cada visita». Si se deja, el visitante cambia de escena con un selector arriba a la izquierda.
- **El currante del martillo** clava una tabla de lado: el brazo sale del hombro hacia fuera.
- **Mensajes en un globo.** 710 frases en 71 bloques, en inglés en el código y en castellano en el `.po`. Se turnan saltando de bloque (el orden de los bloques se baraja en cada visita) y, dentro de cada bloque, sin repetir hasta agotarlas. Las de un momento (entrar, F5, volver, mover el ratón) solo salen cuando pasa de verdad. Cada frase se puede apagar, y cada bloque entero con una casilla.
- **Apagadas de serie** las que no son verdad en casi ninguna web: cookies, SEO, agencia, factura, buscador, cuatro estrellas, la IA, «el día que todo esté bien», la cima sin pagar, cinco IA, el laboratorio. Quien las quiera, las enciende. «Google» se escribe «el buscador»: no se habla de una empresa real en las webs de los clientes. Las frases larguísimas o en bucle no entran: no caben en un globo.
- **Titular a elegir**: «Estamos trabajando en ello» o «Desastre en progreso» (con «Bienvenido a la obra · pase y no mire mucho»). Al abrir, «¡Ya estamos abiertos!» y, con el segundo, «Milagro. Ha pasado. No lo repetiremos.». La frase propia, si se escribe, va en su lugar.
- **Para un asistente** (el de OPNV u otro): antes de enseñar cada frase, Tempora lanza el evento `tempora:say` en `document`, cancelable, con `{text, label, scene}`. Si el asistente la dice él y llama a `preventDefault()`, el globo de Tempora se esconde. Tempora no depende de ningún asistente.
- **Dónde se pinta el asistente** (0.19.1): la pantalla «en obras» se imprime sin `wp_footer`, así que llama a `do_action('tempora_works_footer', ['phrases' => bool, 'scene' => string])` justo antes de su script. Un plugin pinta ahí su asistente y su oyente, que así oye ya la primera frase. OPNV lo usa para que SOLΞ diga las frases.
- **Accesibilidad**: el globo no lleva `aria-live` (una frase cada 5,5 s no se le lee a nadie); el botón de parar también para las frases; sin movimiento, una frase y quieta; el selector usa `aria-pressed`.
