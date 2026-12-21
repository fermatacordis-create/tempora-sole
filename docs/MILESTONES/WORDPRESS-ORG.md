# Preparar WordPress.org (0.11.0)

Estado: preparado en el repositorio privado. **No se ha enviado ni publicado nada.**

## Qué cambia

- Los textos del código están en inglés y el español es su traducción (`adapters/wordpress/languages/`). Cualquier español (México, Argentina…) usa la misma. Los demás idiomas ven inglés.
- Las llaves valen en los dos idiomas: `{back}`/`{vuelta}`, `{code}`/`{codigo}`, `{discount}`/`{descuento}`, `{orders}`/`{compras}`, `{left}`/`{quedan}`.
- El código corto es `[tempora_hours]`; `[tempora_horario]` sigue valiendo.
- Ficha `readme.txt`, icono, cabecera y seis capturas. Las imágenes están en `.wordpress-org/`, fuera del ZIP: WordPress.org las pide aparte. Desde el 21-dic-2026, el icono y la cabecera salen de los dibujos del dueño; el lema de la cabecera va en inglés, como la ficha.
- Ajustes › «Borrar todo lo de Tempora al eliminar el plugin», sin marcar de serie. Los pedidos no se tocan.
- En el horario, cada tramo queda entero en su línea.

`bin/build-languages.sh` regenera los archivos de idioma. Una prueba falla si falta alguna traducción al español.

## Comprobado

- Plugin Check: sin errores ni avisos. Las excepciones llevan su motivo escrito junto al código.
- 157 pruebas automáticas. Con navegador: horario, campañas, ofertas, cupones, pantallas, tienda y páginas con fecha.
- WordPress 6.5.5 (mínimo declarado: pantallas, aviso y efecto) y 7.2; WooCommerce 9.8.8 y 11.3.2.
- Sitio en inglés, español, español de México y francés (que ve inglés).
- Caché de página con WP Super Cache: al guardar se vacía y se ve el cambio.
- Elementor gratuito, en sus tres plantillas de página: avisos, efecto y horario.
- Desinstalar con la casilla y sin ella.

## Sin comprobar

- Divi (es de pago), otras cachés, varios idiomas en un mismo sitio, multisitio y pasarelas de pago externas.

## Antes de enviar

1. El dueño confirma el nombre. `tempora` no tiene plugin publicado, pero eso no garantiza que lo concedan.
2. Crear la página `https://opnv.systems/tempora`, que hoy no existe y figura en la cabecera del plugin.
3. Enviar el ZIP con la cuenta `opnvsole` y esperar la revisión.
