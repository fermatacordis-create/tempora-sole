# Moodle 0.1.0 — Avisos de examen

Extensión local para Moodle (`local_tempora`, en `adapters/moodle/`). Es independiente del plugin de WordPress y usa el mismo motor, sin cambios en el núcleo ni en el contrato del Action Bus.

Moodle 4.5 a 5.3, con PHP 8.2 o posterior. El ZIP se crea con `bin/build-moodle-zip.sh`.

## Qué hace

- **El profesor** activa los avisos en el propio cuestionario, en «Avisos del examen». Elige los recordatorios (14, 7, 3 y 1 días; 2 y 1 horas antes) y si se ve la cuenta atrás. De serie, todo apagado; al activar, vienen marcados 7 días, 1 día y 2 horas.
- **El alumno** recibe una notificación de Moodle (campana, correo y aplicación, según sus preferencias) y ve una cuenta atrás en el campus, que puede ocultar. La oculta vuelve a salir el último día.
- **El administrador** decide dónde se ve la cuenta atrás y su color.

## Reglas

- La fecha se lee siempre del cuestionario: la de apertura o, si no tiene, la de cierre. No se guarda en otro sitio.
- Las fechas propias de un alumno o de un grupo se respetan. Cada uno lee la hora en su zona horaria y, si la extensión lo tiene, en su idioma (español o inglés).
- Solo se avisa a quien puede hacer el examen, lo ve en el curso y aún no lo ha empezado.
- Si se mueve la fecha, los recordatorios empiezan de nuevo con la fecha nueva.
- Si varios recordatorios han vencido, se envía solo el último. Nunca se repite uno.
- La cuenta atrás usa la hora del campus, no la del dispositivo, y no sale mientras se hace un examen.
- Al copiar una actividad o un curso, sus avisos van con la copia.

## Cómo encaja

`classes/schedule.php` pasa la fecha al motor (regla `once`) y le pide las fases `offset_days` y `offset_hours`. Cuando toca, el motor emite `notify.exam` con `context` vacío. `classes/reminders.php` es el consumidor: sabe quiénes son los alumnos y envía. El núcleo no conoce usuarios.

## Límites

- Solo cuestionarios. Las tareas y los exámenes presenciales no.
- Una tarea programada lo revisa cada 5 minutos: depende de que el cron de Moodle funcione.
- Moodle tiene un aviso propio, uno solo, unas 48 horas antes. Si no se apaga, el alumno recibe también ese.
- La cuenta atrás no sale en la aplicación móvil de Moodle; las notificaciones, sí, si el campus las tiene configuradas.
- Los cambios de fecha tardan hasta 5 minutos en verse en la cuenta atrás.

## Cierre

Comprobado el 16 de diciembre de 2026 en Moodle 5.3.2 (PHP 8.4, PostgreSQL 17) y 4.5.17 (PHP 8.3, MariaDB 11), con Chromium: fechas propias y de grupo, otra zona horaria, inglés, bajas, examen empezado, oculto o movido, solo fecha de cierre, grupo restringido, copia y borrado de cursos, datos personales, móvil y reloj del equipo mal puesto. Sin probar en la aplicación móvil ni con temas distintos del de serie.
