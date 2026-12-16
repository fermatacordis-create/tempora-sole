<?php
// This file is part of Tempora for Moodle.
//
// Tempora is free software: you can redistribute it and/or modify it under the terms of the
// GNU General Public License as published by the Free Software Foundation, either version 3
// of the License, or (at your option) any later version.

namespace local_tempora;

/**
 * Lo que cambia de un tipo de actividad a otro: de dónde sale la fecha y cuándo ya está hecha.
 *
 * @package   local_tempora
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class activity {
    /** Tipos de actividad con avisos. */
    private const TYPES = [
        'quiz' => activity_quiz::class,
        'assign' => activity_assign::class,
    ];

    /**
     * Todos los tipos.
     *
     * @return array<string, self>
     */
    public static function all(): array {
        return array_map(static fn(string $class): self => new $class(), self::TYPES);
    }

    /**
     * Un tipo, o null si no tiene avisos.
     *
     * @param string $type nombre del módulo de Moodle
     * @return self|null
     */
    public static function of(string $type): ?self {
        $class = self::TYPES[$type] ?? null;
        return $class === null ? null : new $class();
    }

    /**
     * Permiso que tiene quien la hace.
     *
     * @return string
     */
    abstract public function capability(): string;

    /**
     * Columnas de su tabla (alias a) que hacen falta.
     *
     * @return string[]
     */
    abstract public function columns(): array;

    /**
     * SQL: alguien tiene una fecha posterior a :t1, :t2, :t3 o :t4.
     *
     * @return string
     */
    abstract public function pending(): string;

    /**
     * La fecha general, sin excepciones.
     *
     * @param \stdClass $row fila de la actividad o datos de su formulario
     * @return array{time:int, kind:string, close:int}|null
     */
    abstract public function date(\stdClass $row): ?array;

    /**
     * Si esta persona ya no necesita avisos.
     *
     * @param \stdClass $row
     * @param int $userid
     * @return bool
     */
    abstract public function done(\stdClass $row, int $userid): bool;

    /**
     * Quién puede tener una fecha distinta de la general.
     *
     * @param \stdClass $row
     * @return array<int, mixed> por identificador de usuario
     */
    abstract protected function special(\stdClass $row): array;

    /**
     * La fila con las fechas de una persona con excepciones.
     *
     * @param \stdClass $row
     * @param int $userid
     * @return \stdClass
     */
    abstract protected function own(\stdClass $row, int $userid): \stdClass;

    /**
     * La fecha de cada persona. Quien no tiene fecha no sale.
     *
     * @param \stdClass $row
     * @param int[] $userids
     * @return array<int, array{time:int, kind:string, close:int}>
     */
    final public function dates(\stdClass $row, array $userids): array {
        $special = $this->special($row);
        $general = $this->date($row);
        $dates = [];
        foreach ($userids as $userid) {
            $date = isset($special[$userid]) ? $this->date($this->own($row, $userid)) : $general;
            if ($date !== null) {
                $dates[$userid] = $date;
            }
        }
        return $dates;
    }

    /**
     * Personas y miembros de grupos con excepciones.
     *
     * @param \stdClass[] $overrides con userid y groupid
     * @return array<int, mixed>
     */
    final protected static function people(array $overrides): array {
        global $DB;
        $people = [];
        foreach ($overrides as $override) {
            $people += $override->groupid
                ? $DB->get_records_menu('groups_members', ['groupid' => $override->groupid], '', 'userid, id')
                : [$override->userid => true];
        }
        return $people;
    }
}
