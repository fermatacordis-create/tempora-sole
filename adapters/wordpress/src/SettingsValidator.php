<?php

declare(strict_types=1);

namespace Tempora\Adapters\WordPress;

use Tempora\Rules\RuleFactory;

/** Revisa lo que escribe el administrador antes de guardarlo. Devuelve códigos; los textos los pone el plugin. */
final class SettingsValidator
{
    /** @return list<array{code:string,item:string}> */
    public static function events(string $json): array
    {
        return self::check($json, static function (mixed $value, int|string $key): ?string {
            return is_string($key) && is_array($value) && RuleFactory::fromArray($value) !== null ? null : 'event_invalid';
        });
    }

    /** @return list<array{code:string,item:string}> */
    public static function bindings(string $json): array
    {
        return self::check($json, static function (mixed $value): ?string {
            return SiteRuntime::message($value) !== null ? null : 'binding_invalid';
        });
    }

    /**
     * Eventos enlazados que hoy no existen (paquete sin marcar o nombre mal escrito).
     *
     * @param list<string> $known
     * @return list<string>
     */
    public static function unknownEvents(string $bindingsJson, array $known): array
    {
        $unknown = [];

        foreach ((array) json_decode($bindingsJson, true) as $binding) {
            $message = SiteRuntime::message($binding);
            if ($message !== null && !in_array($message->eventId, $known, true)) {
                $unknown[] = $message->eventId;
            }
        }

        return array_values(array_unique($unknown));
    }

    /** @return list<array{code:string,item:string}> */
    private static function check(string $json, callable $rule): array
    {
        if (trim($json) === '') {
            return [];
        }

        $data = json_decode($json, true);
        if (!is_array($data)) {
            return [['code' => 'json_invalid', 'item' => '']];
        }

        $errors = [];

        foreach ($data as $key => $value) {
            $code = $rule($value, $key);
            if ($code !== null) {
                $errors[] = ['code' => $code, 'item' => is_int($key) ? (string) ($key + 1) : $key];
            }
        }

        return $errors;
    }
}
