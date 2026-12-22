<?php
// This file is part of Tempora for Moodle.
//
// Tempora is free software: you can redistribute it and/or modify it under the terms of the
// GNU General Public License as published by the Free Software Foundation, either version 3
// of the License, or (at your option) any later version.

namespace local_tempora;

use core\hook\output\before_footer_html_generation;
use core\hook\output\before_standard_top_of_body_html_generation;

/**
 * Pinta la cuenta atrás y lo que toca hoy en la agenda: avisos, campañas y efectos.
 *
 * @package   local_tempora
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class hook_callbacks {
    /** Diseños de página sin sitio para avisos. */
    private const LAYOUTS = ['secure', 'embedded', 'popup', 'print', 'login', 'maintenance', 'redirect', 'frametop', 'frameset'];

    /** Lo que la agenda pone al final de la página, preparado arriba. */
    private static string $bottom = '';

    /**
     * ¿Va la agenda en esta página? No en el panel, ni donde se entra, ni durante un examen.
     *
     * @return bool
     */
    private static function agenda_here(): bool {
        global $PAGE;
        return !during_initial_install() && !in_array($PAGE->pagelayout, [...self::LAYOUTS, 'admin'], true)
            && !preg_match('/^(mod-quiz-(attempt|summary|startattempt|review)|login-|admin-|local-tempora-)/', $PAGE->pagetype);
    }

    /**
     * Avisos y efectos de la agenda, arriba del todo.
     *
     * @param before_standard_top_of_body_html_generation $hook
     */
    public static function top_of_body(before_standard_top_of_body_html_generation $hook): void {
        if (!self::agenda_here()) {
            return;
        }
        try {
            kit_host::start(false);
            $parts = \Tempora\Web\Kit::parts();
            $hook->add_html($parts['top']);
            self::$bottom = $parts['bottom'];
        } catch (\Throwable $e) {
            // Un adorno nunca deja a nadie sin la página.
            debugging('Tempora: ' . $e->getMessage(), DEBUG_DEVELOPER);
        }
    }

    /**
     * Añade la cuenta atrás a la página, y el final de la agenda.
     *
     * @param before_footer_html_generation $hook
     */
    public static function before_footer(before_footer_html_generation $hook): void {
        global $PAGE, $USER;

        if (self::$bottom !== '') {
            $hook->add_html(self::$bottom);
            self::$bottom = '';
        }

        $where = get_config('local_tempora', 'where') ?: 'all';
        if (
            $where === 'none' || !isloggedin() || isguestuser() || during_initial_install()
            || in_array($PAGE->pagelayout, self::LAYOUTS, true)
            // Nadie quiere un reloj de otro examen mientras hace este.
            || preg_match('/^mod-quiz-(attempt|summary|startattempt|review)/', $PAGE->pagetype)
        ) {
            return;
        }

        try {
            $now = time();
            $exams = banner::exams((int) $USER->id, $now);
            if ($where === 'course') {
                $exams = array_values(array_filter($exams, static fn(array $exam): bool => $exam['courseid'] === (int) $PAGE->course->id));
            }
            if ($exams === []) {
                return;
            }
            $context = banner::context($exams, $now, (int) ($PAGE->cm->id ?? 0));
            $hook->add_html($hook->renderer->render_from_template('local_tempora/banner', $context));
            $PAGE->requires->js(new \moodle_url('/local/tempora/banner.js'));
        } catch (\Throwable $e) {
            // Un aviso nunca deja a nadie sin la página.
            debugging('Tempora: ' . $e->getMessage(), DEBUG_DEVELOPER);
        }
    }
}
