<?php
/**
 * Libros agotados: su ficha sigue abierta (Google y los enlaces compartidos llegan a
 * ella) y ofrece conseguirlos, pero no ocupan lugar en la tienda ni en las categorías.
 * La sincronización con Alegra (Nodux, web-sync) decide cuáles son.
 */

if (!defined('ABSPATH')) {
    exit;
}

/** Fuera de los listados de WooCommerce: tienda, categorías y relacionados. */
add_filter('pre_option_woocommerce_hide_out_of_stock_items', fn() => 'yes');

function refugios_agotado_caja()
{
    global $product;
    if (!$product instanceof WC_Product || $product->is_in_stock()) {
        return;
    }
    $nombre = wp_strip_all_tags($product->get_name());
    $wa = 'https://wa.me/573238113985?text='
        . rawurlencode(sprintf('Hola, busco "%s", que está agotado en la web. ¿Me ayudan a conseguirlo?', $nombre));
    ?>
    <div class="refugios-agotado">
        <p class="refugios-agotado__titulo"><?php esc_html_e('¿Lo estás buscando?', 'refugios'); ?></p>
        <p><?php esc_html_e('Se nos agotó, pero hacemos lo posible por conseguírtelo. Escríbenos y te contamos si se puede y cuánto tarda.', 'refugios'); ?></p>
        <a class="btn btn-primary" href="<?php echo esc_url($wa); ?>" target="_blank" rel="noopener">
            <i class="fa-brands fa-whatsapp" aria-hidden="true"></i>
            <?php esc_html_e('Pedirlo por WhatsApp', 'refugios'); ?>
        </a>
        <a class="refugios-agotado__otro" href="<?php echo esc_url(home_url('/pedidos-especiales/')); ?>">
            <?php esc_html_e('o llena el formulario de pedidos especiales', 'refugios'); ?>
        </a>
    </div>
    <?php
}
add_action('woocommerce_single_product_summary', 'refugios_agotado_caja', 31);

/**
 * llms.txt (Rank Math): las IA reciben solo libros que se pueden comprar.
 */
add_filter('rank_math/llms_txt/posts_query_args', function ($args) {
    if (in_array('product', (array) ($args['post_type'] ?? []), true)) {
        $args['meta_query'][] = ['key' => '_stock_status', 'value' => 'outofstock', 'compare' => '!='];
    }
    return $args;
});
