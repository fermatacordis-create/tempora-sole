<?php

declare(strict_types=1);

use Tempora\Adapters\WordPress\Discounts;

if (!defined('ABSPATH')) {
    exit;
}

/* Lo que se ve en la tienda: etiquetas como «Novedad», cuántas compras quedan de una oferta y la preventa. */

/** ¿Hay algo que enseñar ahora en los productos? */
function tempora_marks_products(): bool
{
    $now = tempora_commerce_now();

    return $now['label'] !== [] || $now['presale'] !== [] || array_filter($now['discount'], static fn (array $row): bool => $row['launch'] || ($row['show'] && $row['max'] !== '')) !== [];
}

/** Etiqueta de un producto. Si le tocan varias, la primera de la agenda. */
function tempora_label_html(\WC_Product $product): string
{
    foreach (tempora_commerce_now()['label'] as $row) {
        if (Discounts::covers($row, $product->get_parent_id() ?: $product->get_id(), tempora_product_categories($product))) {
            return '<span class="tempora-tag" style="--tp-bg:' . esc_attr($row['tagcolor']) . ';--tp-ink:' . esc_attr(tempora_text_color($row['tagcolor'])) . '">' . esc_html($row['tag']) . '</span>';
        }
    }

    return '';
}

function tempora_left_html(\WC_Product $product): string
{
    // En un producto con variantes, la primera que tenga la oferta.
    $candidates = $product->is_type('variable') ? array_filter(array_map('wc_get_product', $product->get_visible_children())) : [$product];
    foreach ($candidates as $candidate) {
        $row = tempora_offer($candidate, (string) $candidate->get_price('edit'))['row'] ?? null;
        if ($row !== null && $row['show'] && $row['max'] !== '') {
            /* translators: %s: number of purchases */
            return '<p class="tempora-left">' . esc_html(sprintf(_n('Price for the first %s purchase.', 'Price for the first %s purchases.', (int) $row['max'], 'tempora'), number_format_i18n((int) $row['max'])))
                . ' <strong data-tempora-left="' . esc_attr($row['id']) . '"></strong></p>';
        }
    }

    return '';
}

/** Producto que está pintando un tema clásico. */
function tempora_classic_product(): ?\WC_Product
{
    global $product;

    // En los temas de bloques, WooCommerce llama también a estos ganchos: allí ya lo ponen los bloques.
    return $product instanceof \WC_Product && !doing_filter('render_block') ? $product : null;
}

// Temas clásicos. Lo que se imprime ya viene escapado.
add_action('woocommerce_before_shop_loop_item_title', static function (): void {
    $product = tempora_classic_product();
    echo $product === null ? '' : tempora_label_html($product); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is built.
}, 9);

// En la ficha, con nombre: Divi solo lleva a su sitio las funciones que lo tienen.
function tempora_print_label(): void
{
    $product = tempora_classic_product();
    echo $product === null ? '' : str_replace('tempora-tag', 'tempora-tag is-inline', tempora_label_html($product)); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is built.
}
function tempora_print_notes(): void
{
    $product = tempora_classic_product();
    echo $product === null ? '' : tempora_left_html($product) . tempora_presale_html($product); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is built.
}
add_action('woocommerce_single_product_summary', 'tempora_print_label', 4);
add_action('woocommerce_single_product_summary', 'tempora_print_notes', 11);

// En las fichas hechas con su constructor, Divi 5 solo admite añadidos junto al precio: la etiqueta va justo encima.
add_filter('et_builder_wc_relocate_single_product_summary_module_slug', static fn (mixed $slug, mixed $callback = ''): mixed =>
    $callback === 'tempora_print_label' && is_string($slug) ? str_replace('title', 'price', $slug) : $slug, 10, 2);

// Temas de bloques.
add_filter('render_block', static function (mixed $html, mixed $block, mixed $instance = null): mixed {
    $name = $block['blockName'] ?? '';
    if (!is_string($html) || $html === '' || !in_array($name, ['woocommerce/product-image', 'core/post-title', 'woocommerce/product-price'], true)
        || !tempora_has_shop() || !tempora_marks_products()) {
        return $html;
    }
    $id = (int) ($instance->context['postId'] ?? 0) ?: get_the_ID();
    $product = $id ? wc_get_product($id) : null;
    if (!$product instanceof \WC_Product) {
        return $html;
    }
    if ($name === 'woocommerce/product-image') {
        $at = strrpos($html, '</div>');

        return $at === false ? $html : substr($html, 0, $at) . tempora_label_html($product) . substr($html, $at);
    }
    // En la ficha, junto al nombre y al precio; no en los productos relacionados.
    if (!is_product() || get_queried_object_id() !== $product->get_id()) {
        return $html;
    }

    return $name === 'core/post-title'
        ? str_replace('tempora-tag', 'tempora-tag is-inline', tempora_label_html($product)) . $html
        : $html . tempora_left_html($product) . tempora_presale_html($product);
}, 10, 3);
