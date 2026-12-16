# Moodle — Avisos de exámenes y entregas

Extensión local para Moodle (`local_tempora`, en `adapters/moodle/`). Es independiente del plugin de WordPress y usa el mismo motor, sin cambios en el núcleo ni en el contrato del Action Bus.

Moodle 4.5 a 5.3, con PHP 8.2 o posterior. El ZIP se crea con `bin/build-moodle-zip.sh`.

## Qué hace

- **El profesor** activa los avisos en el propio cuestionario («Avisos del examen») o en la tarea («Avisos de la entrega»). Elige los recordatorios (14, 7, 3 y 1 días; 2 y 1 horas antes) y si se ve la cuenta atrás. De serie, todo apagado; al activar, vienen marcados 7 días, 1 día y 2 horas.
- **El alumno** recibe una notificación de Moodle (campana, correo y aplicación, según sus preferencias) y ve una cuenta atrás en el campus, que puede ocultar. La oculta vuelve a salir el último día.
- **El administrador** decide dónde se ve la cuenta atrás y su color.

## Reglas

- La fecha se lee siempre de la actividad y no se guarda en otro sitio. En un cuestionario, la de apertura o, si no tiene, la de cierre. En una tarea, la de entrega.
- Las fechas propias de un alumno o de un grupo se respetan, y también las prórrogas de las tareas. Cada uno lee la hora en su zona horaria y, si la extensión lo tiene, en su idioma (español o inglés).
- Solo se avisa a quien puede hacer la actividad, la ve en el curso y aún no ha empezado el examen o entregado la tarea. Un borrador o una entrega reabierta siguen pendientes. En grupo, basta la entrega del grupo.
- Un plazo que acaba a las 00:00 se escribe «a las 23:59» del día anterior.
- Si se mueve la fecha, los recordatorios empiezan de nuevo con la fecha nueva.
- Si varios recordatorios han vencido, se envía solo el último. Nunca se repite uno.
- La cuenta atrás usa la hora del campus, no la del dispositivo, y no sale mientras se hace un examen.
- Al copiar una actividad o un curso, sus avisos van con la copia.

## Cómo encaja

`classes/schedule.php` pasa la fecha al motor (regla `once`) y le pide las fases `offset_days` y `offset_hours`. Cuando toca, el motor emite `notify.exam` con `context` vacío. `classes/reminders.php` es el consumidor: sabe quiénes son los alumnos y envía. El núcleo no conoce usuarios.

Lo propio de cada actividad (fecha, excepciones y cuándo está hecha) está en `classes/activity_quiz.php` y `classes/activity_assign.php`. Para añadir otra, basta una clase igual y sus textos.

## Límites

- Solo cuestionarios y tareas. Los exámenes presenciales, los foros y los talleres, no.
- En las tareas que se entregan en clase, Moodle no sabe quién ha entregado: se avisa a todos.
- Una tarea programada lo revisa cada 5 minutos: depende de que el cron de Moodle funcione.
- Moodle tiene avisos propios: uno unas 48 horas antes y otro con las entregas de los 7 días siguientes. Si no se apagan, el alumno recibe también esos.
- La cuenta atrás no sale en la aplicación móvil de Moodle; las notificaciones, sí, si el campus las tiene configuradas.
- Los cambios de fecha tardan hasta 5 minutos en verse en la cuenta atrás.

## Versiones

- **0.1.0:** exámenes (cuestionarios).
- **0.2.1:** entregas de tareas.

## Cierre

Comprobado el 16 de diciembre de 2026 en Moodle 5.3.2 (PHP 8.4, PostgreSQL 17) y 4.5.17 (PHP 8.3, MariaDB 11), con Chromium: fechas propias y de grupo, otra zona horaria, inglés, bajas, examen empezado, oculto o movido, solo fecha de cierre, grupo restringido, prórrogas, borradores, entregas en grupo y reabiertas, entrega real desde el navegador, actualización de 0.1.0 a 0.2.1, copia y borrado de cursos, datos personales, móvil y reloj del equipo mal puesto. Sin probar en la aplicación móvil ni con temas distintos del de serie.
