<?php
/**
 * Sitemap de Rank Math: entran las categorías de producto y salen las páginas
 * de servicio (carrito, checkout, mi cuenta, órdenes, lista de deseos).
 *
 * Mientras este archivo esté activo, manda sobre el interruptor "Categorías de
 * producto" de Rank Math > Sitemap. No cambia nada guardado en el panel.
 */

if (!defined('ABSPATH')) {
    exit;
}

/** Slugs de las páginas que no son contenido para buscar. */
const REFUGIOS_PAGINAS_SERVICIO = ['carrito', 'checkout', 'mi-cuenta', 'ordenes', 'lista-de-deseos'];

/** Solo en memoria y fuera del panel: así nunca se guarda en la base de datos. */
function refugios_sitemap_categorias()
{
    if (!is_admin() && function_exists('rank_math') && isset(rank_math()->settings)) {
        rank_math()->settings->set('sitemap', 'tax_product_cat_sitemap', true);
    }
}
add_action('wp_loaded', 'refugios_sitemap_categorias');

function refugios_sitemap_sin_servicio($url, $tipo, $objeto)
{
    if ($tipo === 'post' && in_array($objeto->post_name ?? '', REFUGIOS_PAGINAS_SERVICIO, true)
        && get_post_type((int) $objeto->ID) === 'page') {
        return false;
    }
    return $url;
}
add_filter('rank_math/sitemap/entry', 'refugios_sitemap_sin_servicio', 10, 3);

/** Carrito, checkout y mi cuenta ya traían noindex; órdenes y lista de deseos no. */
function refugios_robots_servicio($robots)
{
    return is_page(REFUGIOS_PAGINAS_SERVICIO) ? ['index' => 'noindex', 'follow' => 'follow'] : $robots;
}
add_filter('rank_math/frontend/robots', 'refugios_robots_servicio', 99);

/**
 * Rank Math guarda el sitemap de páginas hasta que se edite una. Al publicar
 * este cambio hay que pedirle, una sola vez, que lo genere de nuevo.
 */
function refugios_sitemap_regenerar()
{
    $version = '1';
    if (get_option('refugios_sitemap_version') === $version || !class_exists('\RankMath\Sitemap\Cache')) {
        return;
    }
    update_option('refugios_sitemap_version', $version);
    // '1' es el índice. Directo a Cache: la cola de Cache_Watcher solo se vacía en el panel.
    foreach (['1', 'page', 'product_cat'] as $tipo) {
        \RankMath\Sitemap\Cache::invalidate_storage($tipo);
    }
}
add_action('wp_loaded', 'refugios_sitemap_regenerar');
