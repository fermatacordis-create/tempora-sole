# El personaje: la web habla

Desde la 0.15.0 (21 de diciembre de 2026). Son dos ajustes, los dos apagados de serie: los comentarios y la escalera de la paciencia.

## Quién es

Una web con ironía sobre sí misma: trabaja a todas horas, no libra nunca y se alegra de que haya alguien. No interroga al visitante ni le reclama nada.

## Reglas

- **Solo cosas ciertas.** Los minutos, la hora y las existencias son los reales. Lo que Tempora no sabe, no se dice o se dice como duda.
- **Sin prisa ni culpa.** Nada de «última oportunidad», ni botones que huyen, ni tapar algo que se quiera pulsar.
- **Poco.** Cuatro frases por visita como máximo, separadas al menos 90 segundos, y ninguna repetida.
- **Se puede callar.** Cada frase lleva «No molestar». Se recuerda en ese navegador hasta que se borren sus datos; es lo único que se guarda fuera de la visita, y solo si lo pide quien mira.
- **Donde se hace algo serio, silencio.** Ni en el carrito, ni al pagar, ni escribiendo, ni con una ventana abierta, ni después de comprar o enviar un formulario.
- **Accesible.** Lo anuncia el lector de pantalla sin interrumpir, no mueve el foco, respeta a quien pide menos movimiento y espera si se está sobre su botón.
- **Frases nuevas:** en inglés en `front.php` o `patience.php`, y en español en el catálogo. No llevan género para quien mira.

## Lo que comenta la web

Para cualquier web y en todos los sistemas. A los 20 segundos, una frase con ironía sobre sí misma: de madrugada, la hora y el turno de noche; en fin de semana, que ella no libra; el resto, la duda de si quien mira es un bot con buen gusto. Usa el reloj del visitante. No sale en el carrito ni al pagar, y en una ficha con escalera manda la escalera.

A quien se queda le dice otra a los 5 minutos, a los 45 y a las dos horas, con los minutos reales y sin preguntarle nada: «yo tampoco lo entiendo». Solo cuenta con la pestaña a la vista, una vez por escalón, y se calla del todo si se envía un formulario o se añade algo al carrito.

## La escalera de la paciencia

Solo WordPress con WooCommerce.

Quien lleva un buen rato mirando un producto recibe una frase corta, que se va sola a los ocho segundos:

| Rato mirando | Tono |
|---|---|
| 45 segundos | «Sigue igual, ¿verdad?» |
| 5 minutos | «Tómate tu tiempo.» |
| 45 minutos | «El precio aguanta», y las existencias si se pueden decir |

- El reloj solo corre con el precio a la vista y la pestaña activa. Si se vuelve a la ficha, sigue donde estaba.
- Cada escalón sale una vez por visita, no una vez por producto.
- Se calla del todo si se pulsa añadir al carrito, y espera mientras se escribe o hay una ventana abierta. En el carrito y al pagar no existe.
- **Las existencias son las de la tienda en ese momento**, y solo si WooCommerce ya las enseña. Si las oculta, no las cuenta o acepta encargos, sale la frase sin número.
- El rato no se guarda fuera de la visita, ni se manda a ningún sitio.
- Tras un pedido, un agradecimiento en la página de confirmación. Si el pago falló, no.

## La página «no encontrada»

Desde la 0.16.0, solo en WordPress, apagada de serie. Sustituye a la del tema: una frase («Esta página ha salido a por tabaco»), un 404 con un reloj en hora en el cero, el buscador, la portada y la tienda si la hay. Se puede poner una frase propia y elegir el color.

- Debajo de la broma va siempre la explicación seria: qué ha pasado y qué se puede hacer.
- Sigue siendo un 404 para los buscadores, y las redirecciones de WordPress y de otros plugins van antes.
- No carga el tema, los menús ni otros plugins: pesa poco, también cuando la pide un robot. A cambio, no lleva la cabecera de la web.

## Descartado

- «Mi tiempo medio de visita es…»: Tempora no mide a los visitantes, así que no hay media que contar.
- «Otra vez tú»: para saber que alguien vuelve hay que guardar algo en su navegador entre visitas, y eso pide su permiso. Pendiente de decidir; solo tendría sentido si el aviso de cookies de la web ya lo ha obtenido.
- El cupo de visitas de Google: no existe, y pedir que alguien se quede para contentar a Google da mala imagen.
- «Después de 10.000 bots, un humano»: Tempora no cuenta visitas ni distingue robots. Por eso se queda en duda.
- Recordar al día siguiente lo que alguien miró: es seguimiento, y necesita permiso.
- «Alguien está comprando mientras miras», «mínimo histórico» o «no va a bajar»: la tienda no puede asegurarlo.
- Reclamar reseñas a los días: sería publicidad por correo, y también necesita permiso.
- Quejas por las pocas visitas: Tempora no cuenta visitas, así que el número sería inventado.
