# 0.9.0 — Campañas

Una campaña es un nombre y unas fechas. Lo que hace son sus líneas de la agenda, en el orden en que están. El contrato del Action Bus no cambia: el orden vive en el adaptador de WordPress.

## En la web

- Lo que va después de un efecto breve espera a que acabe; lo que va después de una ventana, a que se cierre. Los avisos, cuentas atrás y efectos continuos no hacen esperar a nadie.
- En la segunda página que se visita no se repite lo que ya se vio: queda la barra.
- Con «reducir movimiento», la ventana sale sin esperar al confeti.
- Descuentos, cupones, etiquetas y páginas valen desde el principio de sus fechas.
- Si se agota una oferta con límite, los carteles y efectos de su campaña dejan de salir.

## Textos que se rellenan solos

`{descuento}`, `{codigo}`, `{compras}` y `{quedan}` salen de la oferta de la campaña; `{vuelta}` es el día siguiente al último y funciona también fuera de una campaña. `{quedan}` se pregunta al momento; si no hay respuesta, ese cartel no sale. Un texto que cita algo que la campaña no tiene no se puede guardar.

## En el escritorio

- «Nueva campaña» y «Añadir a esta campaña»; subir y bajar; sacar una línea o meterla en otra campaña.
- Cambiar las fechas de la campaña cambia las de sus líneas, salvo las que tienen «Otras fechas».
- Apagar la campaña apaga todo sin tocar cada línea. Borrarla borra lo que lleva.
- «Ver en la web» enseña lo guardado, solo al administrador, aunque esté apagada o no sea su fecha. No cambia los precios.

## Asistente

Plantilla nueva «Oferta para los primeros»: confeti, ventana, barra con las que quedan y descuento para 50 compras. Las plantillas con varias piezas marcadas crean una campaña; los festivos del país siguen yendo sueltos. Lo que ya estaba en la agenda no cambia.

## Límites

- Si una campaña tiene varias ofertas, los textos hablan de la primera, y basta que se agote una para que los carteles dejen de salir.
- La etiqueta de un producto no se quita al agotarse la oferta.
- El orden es dentro de cada campaña. Dos campañas a la vez no se esperan entre sí, aunque nunca hay dos ventanas abiertas.

## Cierre

Comprobado el 16 de diciembre de 2026 con WooCommerce y navegador: orden completo, segunda visita, móvil, movimiento reducido, oferta agotada con una compra real, vista previa, edición entera de una campaña y errores. Repetidas las pruebas de ofertas, cupones, pantallas, tienda y páginas. Sin errores de JavaScript ni avisos de PHP. Sin probar con una caché de página real.

# 0.20.0 — Campañas enteras y «Lo que viene»

Petición del owner (22-dic-2026): plantillas que preparen la temporada entera, no una sola cosa, y que el administrador vea con tiempo lo que viene.

## Plantillas nuevas o rehechas

- **Navidad de principio a fin** (Fiestas): cuenta atrás «Faltan para Navidad» del 1 al 24 de diciembre, luces hasta Reyes, nieve en Nochebuena y Navidad, ventana «¡Feliz Navidad!» el 25 avisando de que se cierra, barra de fin de año, fuegos el 31 y el 1, ventana de Año Nuevo cerrado y «¡Felices Reyes!» el 5 y el 6 (marcada solo en España y México).
- **Semana del Black Friday** (rehace «Black Friday»): cuenta atrás la semana antes del lunes, una ventana «La oferta de hoy» de lunes a jueves, confeti y la gran oferta el viernes, ventana del Cyber Monday y barra de lunes a lunes. Descuento y página, desmarcados como antes.
- **San Valentín**: aviso la semana antes (acaba el 12), oferta de regalo los tres últimos días, cartel «Eres un desastre y lo sabemos. Por eso hoy abrimos hasta las [tu hora de cierre…]» el 13 y el 14, y corazones.
- **Halloween**: el aviso empieza una semana antes; recomendada también a tiendas.
- **Horario de Navidad** (Vacaciones y días cerrados, piezas sueltas): 24 y 31 con hora de cierre por escribir; 25, 1 y 6 cerrados, que cuentan como cerrados en el horario.
- **Restaurantes y bares** (grupo nuevo): mesas para las fiestas (todo diciembre), menú para llevar en fiestas, cena de San Valentín y carta de temporada (un aviso de una semana al empezar cada estación, según el hemisferio).

Segunda tanda (mismo día, a partir de un esquema de Gemini revisado: se quitaron los errores de fechas, la geolocalización por IP y lo que ya hacía Tempora):

- **Rebajas de enero y de verano**: aviso dos días antes, barra todo el tiempo, descuento y etiqueta «Rebajas» (desmarcados) y la última semana (ventana en enero, del 22 al 28 de febrero; barra en verano, del 25 al 31 de agosto). En una tienda, eligen productos.
- **Vuelta al cole**: para tiendas, servicios y asociaciones; barra, ventana con horarios o plazas, etiqueta, cupón y página (desmarcados).
- **Día del Soltero (11/11)**: aviso y cuenta atrás dos días antes, confeti, descuento y cupón (desmarcados).
- **Día de la Madre y del Padre**: aviso la semana antes, ventana o cuenta atrás los últimos días, agradecimiento el día después; descuento, cupón y etiqueta desmarcados. Padre, también para restaurantes.
- **Día Internacional de la Mujer**: aviso los tres días antes con la actividad o el mensaje. Nada comercial.
- **Horario de Semana Santa** (piezas sueltas): horario desde tres días antes del Domingo de Ramos, Viernes Santo cerrado (marcado solo en España y Alemania, donde es festivo en todo el país) y «¡Feliz Pascua!».
- **Servicios y citas** (grupo nuevo): citas antes de las fiestas (del 20 de noviembre al 20 de diciembre, ventana la última semana) y revisiones antes del verano y del invierno con cupón.
- **Felicitar los festivos** (una por país, piezas sueltas): «¡Feliz …!» cada festivo nacional, sin cerrar ni vender. Fuera los días de duelo o recuerdo (Viernes Santo, Todos los Santos, Memorial Day, Veterans Day, Armisticio, Victoria).
- Los cupones llevan códigos de ejemplo (COLE10, DIA1111, MAMA10, PAPA10, REVISION10) y vienen desmarcados.
- Descartado del esquema: saludo según el país de la IP (dato personal y licencia de la base de datos). Si se hace, será por idioma o zona horaria del navegador, en otra versión.

## Huecos por escribir

Un texto con `[…]` (corchetes con puntos suspensivos dentro) es un hueco para el administrador. Esa línea no sale en la web hasta que se escribe (`Agenda::unfinished`, comprobado en `SiteRuntime::run`, así que vale para todos los CMS); en la agenda sale «Falta escribir su texto». Unos corchetes sin «…» no cuentan.

## Días movidos

Una línea con fecha de calendario puede caer unos días antes (negativo) o después: campo «Moverlo», `shift` en la agenda, de −90 a 90. Se monta con `OffsetDaysRule`, que ya existía; el contrato del Action Bus no cambia. Se combina con «Empieza días antes» y «Sigue días después».

## Lo que viene

Recuadro en el Escritorio de WordPress y arriba de la agenda, solo para quien administra. Una línea por campaña o por plantilla:
- lo que empieza en los próximos 14 días (lo que ya está en marcha no se repite);
- los huecos por escribir de lo que empieza en los próximos 30 días;
- hasta tres plantillas cuyos calendarios están marcados y cuya fecha llega en 21 días sin nada preparado.

## Pantalla

- «En obras» tiene su pestaña, con su propio formulario; mientras la web esté cerrada, un aviso arriba lleva a ella. «Guardar» de la agenda no sale en esa pestaña.
- La pantalla queda centrada en monitores anchos, con las pestañas en el medio.
- Si falta un calendario, la línea dice el nombre del día («Navidad») y qué calendario marcar.

# 0.22.0 — Plantillas de todo el año

Petición del owner (26-dic-2026): las fechas de campaña que faltaban, con el fin de curso como idea suya. Publicada en GitHub; no va a WordPress.org mientras siga en revisión la 0.20.1.

## Fechas nuevas en «Comercio y días señalados»

- Blue Monday (tercer lunes de enero).
- Carnaval: del Jueves Lardero al Martes de Carnaval, según la Pascua.
- Día de la Tierra (22 de abril), Día Mundial del Libro (23 de abril), Día Mundial del Medio Ambiente (5 de junio) y Día Mundial de los Animales (4 de octubre).
- Día de los Abuelos:
  - España, 26 de julio;
  - México, 28 de agosto;
  - Estados Unidos, el domingo después del primer lunes de septiembre.
- Fin de curso. Es aproximado, y el título lo dice para que se mueva a la fecha de cada zona:
  - hacia el 20 de junio;
  - en México, hacia el 15 de julio;
  - en el hemisferio sur, hacia el 15 de diciembre.

## Plantillas nuevas

- **Fiestas:**
  - Carnaval;
  - Semana Santa como campaña (escapadas, dulces, pétalos el Domingo de Pascua);
  - Día de los Abuelos, solo donde tiene fecha.
- **A lo largo del año** (grupo nuevo):
  - año nuevo, planes nuevos (1–15 de enero);
  - Blue Monday, con humor y cosas ciertas: lo inventó una campaña de publicidad, no la ciencia;
  - primavera en el jardín;
  - cambio de armario (primavera y otoño);
  - preparar el verano;
  - preparar el frío;
  - temporada de nieve, con fechas que se cambian;
  - Tierra, medio ambiente y animales;
  - un gran acontecimiento deportivo, con fechas propias: avisa de que nombres y logotipos oficiales suelen estar protegidos.
- **Curso escolar** (grupo nuevo):
  - fin de curso: regalos para profesores (marcado solo en tiendas), graduaciones (desmarcado), campamentos y cursos de verano, confeti, matrícula del curso siguiente, repaso en verano (desmarcado), cupón y página;
  - fin de cada trimestre: Navidad, Semana Santa y final; solo en el hemisferio norte.
- **Fiestas locales y turismo** (grupo nuevo):
  - Sant Jordi y Día del Libro: en España con rosas y pétalos; en otros países, Día Mundial del Libro;
  - noche de Sant Joan, solo en España;
  - fiestas del pueblo y festival o feria cerca, con fechas propias;
  - inicio y cierre de la temporada turística, con fechas de partida que se cambian y oferta para residentes desmarcada;
  - en España, además:
    - felicitar las fiestas de las comunidades, todas desmarcadas para que cada uno marque la suya;
    - escapadas en los festivos: 1 de mayo, 15 de agosto, 12 de octubre, 1 de noviembre y del 6 al 8 de diciembre.
- **Restaurantes y bares:** dulces de Todos los Santos.
- **Servicios y citas:**
  - primeras comuniones y temporada de bodas, con fechas de partida;
  - declaración de la renta, solo en España. Sin fechas puestas, porque Hacienda las fija cada año.

## Reglas que se mantienen

- Nada se aplica solo.
- Descuentos, cupones y etiquetas vienen desmarcados.
- Los huecos «[…]» no salen hasta que se escriben.
- Las fechas de partida (nieve, temporada, comuniones, bodas) son la temporada en curso o la siguiente, y se repiten cada año si se deja marcado.

## Comprobado

- Todas las plantillas dan líneas válidas con fecha en los 7 países y en los dos hemisferios.
- Una prueba nueva fija los días de 2027: Blue Monday el 18 de enero, Carnaval del 4 al 9 de febrero, fin de curso, abuelos, escapadas de diciembre, nieve y cierre de temporada.
- Textos en inglés, traducidos al español en todos los catálogos.
- Probado el 26 de diciembre de 2026 en WordPress 6.7 con WooCommerce: asistente en España, Francia y el hemisferio sur, 18 líneas añadidas a la agenda, aviso escrito en la web, huecos sin salir y móvil a 390 px. Sin errores de JavaScript ni avisos de PHP.
