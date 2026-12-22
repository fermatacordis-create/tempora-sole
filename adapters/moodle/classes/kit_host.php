<?php
// This file is part of Tempora for Moodle.
//
// Tempora is free software: you can redistribute it and/or modify it under the terms of the
// GNU General Public License as published by the Free Software Foundation, either version 3
// of the License, or (at your option) any later version.

namespace local_tempora;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../engine/boot.php');

use Tempora\Web\Host;
use Tempora\Web\Kit;

/**
 * Lo que la agenda de Tempora necesita de Moodle: la misma que en los demás sistemas.
 *
 * @package   local_tempora
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class kit_host implements Host {
    /**
     * Arranca la agenda, para el panel o para el campus.
     *
     * @param bool $admin
     */
    public static function start(bool $admin): void {
        Kit::start(new self(), $admin);
    }

    /**
     * Un valor guardado, o null.
     *
     * @param string $key
     * @return mixed
     */
    public function get(string $key): mixed {
        $value = get_config('local_tempora', 'kit_' . $key);
        return $value === false || $value === null ? null : json_decode((string) $value, true);
    }

    /**
     * Guarda un valor; null lo borra.
     *
     * @param string $key
     * @param mixed $value
     */
    public function set(string $key, mixed $value): void {
        if ($value === null) {
            unset_config('kit_' . $key, 'local_tempora');
            return;
        }
        set_config('kit_' . $key, json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'local_tempora');
    }

    /**
     * Idioma de la pantalla.
     *
     * @return string
     */
    public function locale(): string {
        return current_language();
    }

    /**
     * Zona horaria del campus.
     *
     * @return string
     */
    public function timezone(): string {
        return \core_date::get_server_timezone();
    }

    /**
     * Portada del campus.
     *
     * @return string
     */
    public function homeUrl(): string {
        global $CFG;
        return rtrim($CFG->wwwroot, '/') . '/';
    }

    /**
     * Pantalla de la agenda, con estos parámetros.
     *
     * @param array $args
     * @return string
     */
    public function adminUrl(array $args): string {
        return (new \moodle_url('/local/tempora/agenda.php', $args))->out(false);
    }

    /**
     * Dirección de un archivo del motor.
     *
     * @param string $file
     * @return string
     */
    public function assetUrl(string $file): string {
        return (new \moodle_url('/local/tempora/engine/assets/' . $file))->out(false);
    }

    /**
     * Campo contra envíos falsos.
     *
     * @return string
     */
    public function tokenField(): string {
        return '<input type="hidden" name="sesskey" value="' . s(sesskey()) . '" />';
    }

    /**
     * ¿Es bueno el campo enviado?
     *
     * @return bool
     */
    public function tokenIsValid(): bool {
        return confirm_sesskey();
    }

    /**
     * Quién está en el panel.
     *
     * @return string
     */
    public function userId(): string {
        global $USER;
        return (string) ($USER->id ?? 0);
    }

    /**
     * Clave propia de Tempora en este campus: firma los enlaces para ver una campaña antes de tiempo.
     *
     * @return string
     */
    public function secret(): string {
        $secret = (string) get_config('local_tempora', 'kit_secret');
        if ($secret === '') {
            $secret = random_string(48);
            set_config('kit_secret', $secret, 'local_tempora');
        }
        return $secret;
    }

    /**
     * Moodle no guarda páginas enteras: no hay nada que vaciar.
     */
    public function purge(): void {
    }

    /**
     * Moodle no exige permiso para el código de la página.
     *
     * @return string
     */
    public function nonce(): string {
        return '';
    }
}
