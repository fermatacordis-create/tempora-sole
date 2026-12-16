# Tempora — Roadmap

## Estado de este corte

- **M0:** implementado. `vendor/bin/phpunit` el 16 de diciembre de 2026: PHPUnit 10.5.67, PHP 8.5.4, 15 tests, 33 assertions, OK.
- **M1:** implementado. La misma suite incluye `WordPressSnowConsumerTest`. `php -l adapters/wordpress/tempora.php`: sin errores de sintaxis.
- **M2:** datos en `packs/`. El plugin los lee cuando el administrador marca el paquete.

## Futuro (no implementado)

- **Tempora Context.** No se implementa en este corte. No crea una v2 ni toca Resolver, Scheduler ni Action Bus. Solo rellenará `context`; las ampliaciones futuras solo podrán añadir claves opcionales, y ninguna clave existente cambiará de significado.
- **M3:** Pascua occidental, Pascua ortodoxa, lunar, islámico, chino, astronómico, Matariki, Feria de Abril.
- **M4:** `content.banner`, `theme.class`, `automation.webhook`, y WooCommerce después.
- **Otros CMS, GraphQL, móvil y SOLΞ.**

Nada de esta sección está implementado.
