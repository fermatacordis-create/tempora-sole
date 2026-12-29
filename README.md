# Tempora SOLΞ

![Tempora SOLΞ: un reloj con un sol en el centro, entre copos de nieve y hojas de otoño](docs/img/portada.jpg)

Cuando el tiempo activa la experiencia.

Tempora SOLΞ hace que una web cambie sola en sus fechas: avisos, efectos, campañas, descuentos, preventas, páginas que se abren y se cierran, y el horario del comercio. Es un producto independiente: no necesita ningún otro plugin.

## Qué hay

| Parte | Dónde | Estado |
|---|---|---|
| Núcleo: fechas, calendarios y Action Bus. No depende de ningún sistema | `src/`, `packs/`, `data/` | En uso |
| WordPress y WooCommerce | `adapters/wordpress/` | 0.22.0 en GitHub; en WordPress.org, revisión de la 0.13.1 contestada con la 0.20.1 como «Tempora SOLΞ», slug tempora-sole |
| Moodle: exámenes, entregas y la agenda del campus | `adapters/moodle/` | 0.3.0, con la agenda, publicada en GitHub; 0.4.0 en local |
| PrestaShop | `adapters/prestashop/` | 0.4.0, con descuentos, publicada en GitHub; 0.5.0 en local |
| OpenCart 3 y 4 | `adapters/opencart/` | 0.4.0, con descuentos, publicada en GitHub; 0.5.0 en local |
| Magento 2.4 | `adapters/magento/` | 0.4.0, con descuentos, publicada en GitHub; 0.5.0 en local |
| Drupal, Joomla y TYPO3 | `adapters/drupal/`, `joomla/`, `typo3/`; lo común a todos, en `adapters/web/` | 0.3.0, publicada en GitHub; 0.4.0 en local |

El núcleo dice qué está pasando; cada adaptador decide cómo se ve. El contrato entre los dos está en `docs/ACTION-BUS.md` y está congelado.

## Para empezar

Necesita PHP 8.2 o posterior.

```bash
composer install
composer test            # pruebas
bin/build-zip.sh         # dist/tempora-<versión>.zip, para WordPress
bin/build-moodle-zip.sh  # dist/tempora-moodle-<versión>.zip
bin/build-cms.sh         # un ZIP para cada uno de los demás sistemas
```

## Traducir

Cada sistema tiene su plantilla `.pot`. Cómo hacerlo, en `docs/MILESTONES/CMS.md`.

## Documentos

- `docs/PRD.md`: qué es y qué no es.
- `docs/ROADMAP.md`: hecho, siguiente y límites conocidos.
- `docs/MILESTONES/`: detalle y pruebas de cada versión.
- `docs/LICENCIA.md`: licencia y qué cambia en cada sistema.
- `docs/REVISION-ANUAL.md`: los calendarios se revisan cada año.

## Licencia

GPL 2.0 o posterior (`LICENSE`). La extensión de Moodle se distribuye como GPL 3.0 o posterior, la licencia de Moodle.

Notorius Vision · OPNV Systems. Made in Menorca.
