<?php
// This file is part of Tempora for Moodle.
//
// Tempora is free software: you can redistribute it and/or modify it under the terms of the
// GNU General Public License as published by the Free Software Foundation, either version 3
// of the License, or (at your option) any later version.

/**
 * Tempora.
 *
 * @package   local_tempora
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['agenda'] = 'Tempora: avisos, campañas y efectos';
$string['banner_label'] = 'Tus próximos exámenes y entregas';
$string['cachedef_banner'] = 'Próximas fechas que ve cada persona';
$string['closes_day'] = 'Termina el {$a->day} a las {$a->time}';
$string['closes_today'] = 'Termina hoy a las {$a->time}';
$string['closes_tomorrow'] = 'Termina mañana a las {$a->time}';
$string['date_day'] = '{$a->weekday} {$a->day} de {$a->month}';
$string['date_months'] = 'enero,febrero,marzo,abril,mayo,junio,julio,agosto,septiembre,octubre,noviembre,diciembre';
$string['date_weekdays'] = 'lunes,martes,miércoles,jueves,viernes,sábado,domingo';
$string['due_day'] = 'Entrega hasta el {$a->day} a las {$a->time}';
$string['due_today'] = 'Entrega hasta hoy a las {$a->time}';
$string['due_tomorrow'] = 'Entrega hasta mañana a las {$a->time}';
$string['error_nodate_assign'] = 'Activa la «Fecha de entrega», en «Disponibilidad». Esa es la fecha de la que se avisa.';
$string['error_nodate_quiz'] = 'Pon cuándo se abre o se cierra el cuestionario, en «Temporalización». Esa es la fecha de la que se avisa.';
$string['error_nothing'] = 'Marca al menos un recordatorio o activa la cuenta atrás.';
$string['form_banner'] = 'Cuenta atrás';
$string['form_banner_label_assign'] = 'Que la vean los alumnos desde el primer recordatorio hasta la fecha de entrega';
$string['form_banner_label_quiz'] = 'Que la vean los alumnos desde el primer recordatorio hasta que empiece';
$string['form_header_assign'] = 'Avisos de la entrega';
$string['form_header_quiz'] = 'Avisos del examen';
$string['form_on_assign'] = 'Avisar a los alumnos';
$string['form_on_assign_help'] = 'Tempora toma la fecha de entrega de esta tarea. Si la cambias, los avisos se mueven con ella. Quien tenga una prórroga o una fecha propia recibe la suya. Quien ya haya entregado no recibe más avisos; un borrador sin enviar no cuenta como entregado. En las entregas en grupo, basta con que el grupo haya entregado. Si al activarlo ya ha pasado la hora de algún recordatorio, solo se envía el más reciente, en unos minutos.';
$string['form_on_label_assign'] = 'Avisar de la fecha de entrega a los alumnos del curso que no hayan entregado';
$string['form_on_label_quiz'] = 'Este cuestionario es un examen: avisar a los alumnos del curso';
$string['form_on_quiz'] = 'Avisar a los alumnos';
$string['form_on_quiz_help'] = 'Tempora toma la fecha de este cuestionario: la de apertura o, si no tiene, la de cierre. Si la cambias, los avisos se mueven con ella. Quien tenga una fecha propia recibe la suya. Quien ya haya empezado el examen no recibe más avisos. Si al activarlo ya ha pasado la hora de algún recordatorio, solo se envía el más reciente, en unos minutos.';
$string['form_reminders'] = 'Enviar un recordatorio';
$string['form_status'] = 'Avisos guardados';
$string['hide'] = 'Ocultar';
$string['left'] = 'Faltan';
$string['left_days'] = '{$a->d} d {$a->h} h';
$string['left_hours'] = '{$a->h} h {$a->m} min';
$string['left_minutes'] = '{$a->m} min';
$string['message_body_assign'] = 'Aún no has entregado la tarea «{$a->exam}», del curso {$a->course}. {$a->whenfull}.';
$string['message_body_offline'] = 'Tarea «{$a->exam}», del curso {$a->course}. {$a->whenfull}.';
$string['message_body_quiz'] = 'El examen «{$a->exam}», del curso {$a->course}, {$a->when}.';
$string['message_hello'] = 'Hola, {$a->firstname}:';
$string['message_subject'] = '{$a->exam}: {$a->when}';
$string['messageprovider:exam'] = 'Recordatorios de exámenes y entregas';
$string['more_many'] = '{$a} fechas más';
$string['more_one'] = '1 fecha más';
$string['open_now'] = 'Ya está abierto';
$string['opens_day'] = 'Empieza el {$a->day} a las {$a->time}';
$string['opens_today'] = 'Empieza hoy a las {$a->time}';
$string['opens_tomorrow'] = 'Empieza mañana a las {$a->time}';
$string['pluginname'] = 'Tempora SOLΞ';
$string['privacy:cmid'] = 'El examen o la tarea';
$string['privacy:examtime'] = 'Su fecha';
$string['privacy:message'] = 'Los recordatorios se envían como notificaciones de Moodle.';
$string['privacy:reminder'] = 'Qué recordatorio era';
$string['privacy:sent'] = 'Recordatorios ya enviados. Se guardan hasta 90 días después de la fecha para no repetirlos.';
$string['privacy:timesent'] = 'Cuándo se envió';
$string['privacy:userid'] = 'Quién lo recibió';
$string['reminder_14d'] = '14 días antes';
$string['reminder_1d'] = '1 día antes';
$string['reminder_1h'] = '1 hora antes';
$string['reminder_2h'] = '2 horas antes';
$string['reminder_3d'] = '3 días antes';
$string['reminder_7d'] = '7 días antes';
$string['see_assign'] = 'Ver tarea';
$string['see_quiz'] = 'Ver examen';
$string['settings_about'] = 'No se envía nada hasta que un profesor activa los avisos en un cuestionario («Avisos del examen») o en una tarea («Avisos de la entrega»). Moodle tiene además sus propios avisos: uno unas 48 horas antes de que se abra un cuestionario o acabe una entrega, y otro con las entregas de los 7 días siguientes. Si no quieres que se junten, apágalos en Administración del sitio > Mensajería > Ajustes de notificación.';
$string['settings_colour'] = 'Color de la cuenta atrás';
$string['settings_licence'] = 'Código abierto (GPL)';
$string['settings_where'] = 'Dónde se ve la cuenta atrás';
$string['settings_where_all'] = 'En todo el campus';
$string['settings_where_course'] = 'Solo dentro del curso';
$string['settings_where_desc'] = 'Nunca se ve mientras un alumno está haciendo un examen.';
$string['settings_where_none'] = 'En ningún sitio';
$string['status_late'] = 'No se envía: su hora ya había pasado';
$string['status_line'] = '{$a->day}, {$a->time}';
$string['status_now'] = 'Sale en unos minutos';
$string['status_sent'] = 'Enviado a {$a}';
$string['status_students_assign'] = 'Alumnos que pueden entregar esta tarea: {$a}. Alguno puede tener una fecha propia.';
$string['status_students_quiz'] = 'Alumnos que pueden hacer este examen: {$a}. Alguno puede tener una fecha propia.';
$string['status_waiting'] = 'Pendiente';
$string['task'] = 'Enviar recordatorios de exámenes y entregas';
