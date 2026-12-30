<?php
/**
 * SEO: títulos y descripciones que Rank Math arma con la plantilla genérica
 * ("Inicio - Refugios", "Satanás - Refugios"), y datos de producto sin duplicar.
 */

if (!defined('ABSPATH')) {
    exit;
}

/** "Satanás, de Mario Mendoza | Refugios". Sin autor claro, solo el título. */
function refugios_seo_titulo_producto($product)
{
    $nombre = wp_strip_all_tags($product->get_name());
    $autor = trim((string) refugios_get_product_author($product));
    // Con coma no se sabe si es "Apellido, Nombre" o son dos autores: mejor omitirlo.
    if ($autor === '' || $autor === 'Autor desconocido' || strpos($autor, ',') !== false || mb_stripos($nombre, $autor) !== false) {
        return $nombre . ' | Refugios';
    }
    return $nombre . ', de ' . $autor . ' | Refugios';
}

function refugios_seo_titulo($titulo)
{
    if (is_front_page()) {
        return 'Refugios | Librería y café en Itagüí, Antioquia';
    }
    if (function_exists('is_shop') && is_shop() && !is_search() && !is_paged()) {
        return 'Comprar libros en línea en Colombia | Refugios';
    }
    if (is_singular('product')) {
        // Un título escrito a mano en Rank Math manda.
        if (get_post_meta(get_queried_object_id(), 'rank_math_title', true)) {
            return $titulo;
        }
        $product = wc_get_product(get_queried_object_id());
        return $product ? refugios_seo_titulo_producto($product) : $titulo;
    }
    return $titulo;
}
add_filter('rank_math/frontend/title', 'refugios_seo_titulo', 20);

function refugios_seo_descripcion($descripcion)
{
    if (is_front_page()) {
        return 'Librería independiente y café en Itagüí. Compra libros en línea con envío a toda Colombia, o ven a leer con un café al C.C. La Gran Manzana.';
    }
    if (function_exists('is_shop') && is_shop() && !is_search()) {
        return 'Libros elegidos por libreros: novela, ensayo, infantil, bienestar y más. Envío a toda Colombia, gratis desde $150.000, o recógelos en Itagüí.';
    }
    return $descripcion;
}
add_filter('rank_math/frontend/description', 'refugios_seo_descripcion', 20);

/**
 * El tema ya publica los datos del libro (autor, ISBN, envío, devoluciones).
 * Rank Math agregaba otro Product más pobre y Google veía dos por página.
 */
function refugios_seo_sin_producto_doble($data)
{
    if (!is_array($data) || !is_singular('product')) {
        return $data;
    }
    return array_filter($data, function ($nodo) {
        $tipo = is_array($nodo) ? (array) ($nodo['@type'] ?? []) : [];
        return !array_intersect($tipo, ['Product', 'ProductGroup']);
    });
}
add_filter('rank_math/json_ld', 'refugios_seo_sin_producto_doble', 99);

/**
 * Código de barras de 13 dígitos a partir del SKU, o null si no es válido.
 * Tolera guiones, puntos y prefijos ("978-628-7844-46-9", "PJ9789585653757").
 */
function refugios_gtin13($sku)
{
    $digitos = preg_replace('/\D/', '', (string) $sku);
    if (strlen($digitos) !== 13) {
        return null;
    }
    $suma = 0;
    foreach (str_split($digitos) as $i => $d) {
        $suma += (int) $d * ($i % 2 ? 3 : 1);
    }
    return $suma % 10 === 0 ? $digitos : null;
}

// El encabezado de woocommerce.php ya trae el H1; el de WooCommerce estaba oculto por CSS.
add_filter('woocommerce_show_page_title', '__return_false');
