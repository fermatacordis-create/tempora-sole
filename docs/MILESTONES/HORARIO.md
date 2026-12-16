# 0.10.0 — Horario del comercio

El contrato del Action Bus no cambia: el horario no es un evento del calendario, es un dato del comercio. Vive en el adaptador (`src/Hours.php` calcula, `includes/hours.php` pinta).

## En la web

- «Abierto hasta las 20:00», «Cerrado. Abrimos hoy a las 17:00», «…mañana a las 9:30», «…el lunes a las 9:30» o «…el 7 de enero a las 9:30».
- Al pulsar: la semana con el día de hoy marcado, los próximos días distintos y un botón para escribir por WhatsApp, correo o la página de contacto.
- Flotante en una esquina, o entero donde se escriba `[tempora_horario]`. En esa página el flotante no se repite. No sale en el carrito, el pago ni la cuenta.
- El estado lo decide el navegador con la hora de la zona del comercio, aunque el visitante esté en otro país, y cambia solo con la página abierta. La página lleva preparados 14 días y la primera apertura posterior; si una caché la guarda más tiempo, o no hay JavaScript, pone «Horario» y no afirma nada.

## En el escritorio

- Pestaña «Horario». Apagado de serie.
- Dos turnos por día. Cerrar de madrugada y 24 horas.
- Días con otro horario, sueltos o seguidos. Sin horas, cerrado.
- En la agenda, los avisos tienen «Esos días estoy cerrado». Los cierres y festivos del asistente lo llevan marcado, también los añadidos antes de esta versión. Los días de antelación del aviso no cuentan como cerrados.
- Un día escrito en «Días con otro horario» manda sobre la agenda.

## Límites

- Un solo comercio: no hay horarios por local ni por servicio.
- El botón abre WhatsApp, el correo o una página; Tempora no guarda ni envía mensajes.
- El número o el correo quedan a la vista de cualquiera.
- Las horas salen en 12 o 24 horas según los ajustes de WordPress.
- Si el reloj del visitante está mal, el estado también.
- No añade los datos del horario para buscadores: puede chocar con un plugin de SEO.

## Cierre

Comprobado el 16 de diciembre de 2026 con navegador: formulario y errores, nueve momentos distintos con el visitante en otra zona horaria, cambio de estado con la página abierta, festivos de la agenda, móvil, sin JavaScript, teclado, código en una página y apagado. Repetidas las pruebas de campañas, ofertas, cupones, pantallas y tienda. Sin errores de JavaScript en la última pasada ni avisos de PHP. Sin probar con una caché de página real ni con Elementor o Divi.
