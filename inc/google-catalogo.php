<?php
/**
 * Catálogo para Google Merchant Center: https://refugios.co/?feed=google-productos
 * Merchant Center lo lee cada día. Los identificadores son el SKU en minúsculas,
 * los mismos que Google asignó al rastrear la tienda, para no duplicar productos.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action('init', function () {
    add_feed('google-productos', 'refugios_google_catalogo');
});

add_filter('feed_content_type', function ($tipo, $feed) {
    return $feed === 'google-productos' ? 'application/xml' : $tipo;
}, 10, 2);

/** Texto plano válido en XML, con un largo máximo. */
function refugios_google_texto($texto, $max)
{
    $texto = html_entity_decode(wp_strip_all_tags(preg_replace('#<(?=/?(?:p|div|br|li|ul|ol|h[1-6])\b)#i', ' <', strip_shortcodes((string) $texto))), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $texto = preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $texto);
    return mb_substr(trim(preg_replace('/\s+/u', ' ', (string) $texto)), 0, $max);
}

/** Los campos de un producto, o null si no se puede anunciar. */
function refugios_google_producto($producto)
{
    $sku = strtolower(trim((string) $producto->get_sku()));
    $imagen = wp_get_attachment_image_url($producto->get_image_id(), 'full');
    if ($sku === '' || !$imagen || (float) $producto->get_price() <= 0) {
        return null;
    }

    $autor = refugios_seo_autor(refugios_get_product_author($producto));
    $autor = $autor === 'Autor desconocido' ? '' : $autor;
    $gtin = refugios_gtin13($producto->get_sku());
    $es_libro = $autor !== '' || preg_match('/^97[89]/', (string) $gtin);
    $marca = $producto->get_attribute('Sello') ?: $producto->get_attribute('Editorial');
    $cats = get_the_terms($producto->get_id(), 'product_cat');
    $nombre = refugios_google_texto($producto->get_name(), 150);
    // Misma regla que el título de la ficha (refugios_seo_titulo_producto).
    $con_autor = $autor !== '' && strpos($autor, ',') === false
        && mb_stripos($nombre, $autor) === false && mb_strlen($nombre . $autor) < 140;
    $titulo = $con_autor ? $nombre . ', de ' . $autor : $nombre;

    $campos = [
        'g:id'           => $sku,
        'g:title'        => $titulo,
        'g:description'  => refugios_google_texto($producto->get_description() ?: $producto->get_short_description(), 5000)
            ?: $titulo . ', disponible en Refugios, librería y café en Itagüí.',
        'g:link'         => $producto->get_permalink(),
        'g:image_link'   => $imagen,
        'g:availability' => $producto->is_in_stock() ? 'in_stock' : 'out_of_stock',
        'g:condition'    => 'new',
        'g:price'        => round((float) ($producto->get_regular_price() ?: $producto->get_price())) . ' COP',
    ];
    if ($producto->is_on_sale()) {
        $campos['g:sale_price'] = round((float) $producto->get_price()) . ' COP';
    }
    if ($gtin) {
        $campos['g:gtin'] = $gtin;
    } else {
        $campos['g:identifier_exists'] = 'no';
    }
    if ($marca) {
        $campos['g:brand'] = refugios_google_texto($marca, 70);
    }
    if ($es_libro) {
        $campos['g:google_product_category'] = '784'; // Medios > Libros
    }
    if ($cats && !is_wp_error($cats)) {
        $campos['g:product_type'] = refugios_seo_genero($cats[0]->slug) ?: refugios_google_texto($cats[0]->name, 150);
    }
    return $campos;
}

function refugios_google_catalogo()
{
    if (!function_exists('wc_get_products')) {
        status_header(503);
        return;
    }
    // Precio y existencias siempre al día.
    do_action('litespeed_control_set_nocache', 'catálogo de Google');
    header('X-Robots-Tag: noindex');

    $productos = wc_get_products([
        'status'     => 'publish',
        'visibility' => 'catalog',
        'stock_status' => 'instock',
        'type'       => 'simple',
        'limit'      => -1,
        'orderby'    => 'ID',
        'order'      => 'ASC',
    ]);

    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    echo '<rss version="2.0" xmlns:g="http://base.google.com/ns/1.0"><channel>' . "\n";
    echo '<title>Refugios</title><link>' . esc_url(home_url('/')) . '</link>';
    echo '<description>Catálogo de Refugios, librería y café en Itagüí</description>' . "\n";
    foreach ($productos as $producto) {
        $campos = refugios_google_producto($producto);
        if (!$campos) {
            continue;
        }
        echo '<item>';
        foreach ($campos as $campo => $valor) {
            echo "<$campo>" . htmlspecialchars((string) $valor, ENT_XML1 | ENT_QUOTES, 'UTF-8') . "</$campo>";
        }
        echo "</item>\n";
    }
    echo '</channel></rss>';
}
