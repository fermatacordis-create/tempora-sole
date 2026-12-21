<?php

declare(strict_types=1);

namespace Tempora\Web;

/** Lo único que Tempora necesita de cada sistema. Quien lo implementa ya ha comprobado que el usuario puede entrar al panel. */
interface Host
{
    /** Un valor guardado, o null. */
    public function get(string $key): mixed;

    /** Guarda un valor que se puede escribir en JSON; null lo borra. */
    public function set(string $key, mixed $value): void;

    /** Idioma de la pantalla que se está mostrando: «es_ES» o «es». */
    public function locale(): string;

    /** Zona horaria del sitio: «Europe/Madrid». */
    public function timezone(): string;

    /** Portada de la web, acabada en «/». */
    public function homeUrl(): string;

    /**
     * Pantalla de Tempora en el panel, con estos parámetros en la dirección.
     *
     * @param array<string, scalar> $args
     */
    public function adminUrl(array $args): string;

    /** Dirección pública de un archivo de assets/. */
    public function assetUrl(string $file): string;

    /** Campo oculto, ya escapado, contra envíos falsos. */
    public function tokenField(): string;

    /** ¿Trae el envío actual ese campo, y es bueno? */
    public function tokenIsValid(): bool;

    public function userId(): string;

    /** Clave secreta del sitio: firma los enlaces para ver una campaña antes de su fecha. */
    public function secret(): string;

    /** Vacía las páginas guardadas en caché. */
    public function purge(): void;

    /** Permiso (nonce) para escribir código en la página, si el sitio lo exige; si no, vacío. */
    public function nonce(): string;
}
