<?php
/**
 * SEO: títulos y descripciones que Rank Math arma con la plantilla genérica
 * ("Inicio - Refugios", "Satanás - Refugios"), y datos de producto sin duplicar.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Autor legible: "Quintana, Pilar" pasa a "Pilar Quintana". Con varios nombres
 * separados por ";" se usa el primero: los demás suelen ser traductor o ilustrador.
 * Si no se puede saber qué es apellido y qué es nombre, se deja como está.
 */
function refugios_seo_autor($autor)
{
    $autor = trim(explode(';', (string) $autor)[0]);
    $trozos = array_map('trim', explode(',', $autor));
    if (
        count($trozos) === 2 && $trozos[0] !== '' && $trozos[1] !== ''
        && min(count(explode(' ', $trozos[0])), count(explode(' ', $trozos[1]))) === 1
    ) {
        return $trozos[1] . ' ' . $trozos[0];
    }
    return $autor;
}

/** "Satanás, de Mario Mendoza | Refugios". Sin autor claro, solo el título. */
function refugios_seo_titulo_producto($product)
{
    $titulo = wp_strip_all_tags($product->get_name());
    $autor = refugios_seo_autor(refugios_get_product_author($product));
    if ($autor !== '' && $autor !== 'Autor desconocido' && strpos($autor, ',') === false && mb_stripos($titulo, $autor) === false) {
        $titulo .= ', de ' . $autor;
    }
    // Google corta cerca de los 65 caracteres y ya muestra el nombre del sitio aparte.
    return mb_strlen($titulo) > 54 ? $titulo : $titulo . ' | Refugios';
}

/** Muchas fichas tienen la descripción cortada a unos 45 caracteres, a media palabra. */
function refugios_seo_descripcion_cortada($texto)
{
    $texto = trim((string) $texto);
    return mb_strpos($texto, '¡Ah') === 0
        || mb_strlen($texto) < 60
        || (mb_strlen($texto) < 90 && !preg_match('/[.!?…»"”)]$/u', $texto));
}

/**
 * Quita el "¡Ah, …!" inicial, que en Google gasta espacio sin decir nada.
 * "¡Ah, la tristeza! Esa compañera…" pasa a "La tristeza: esa compañera…".
 */
function refugios_seo_sin_saludo($texto)
{
    if (!preg_match('/^¡Ah,?\s*([^!]{1,120})!\s*(.+)$/us', $texto, $m) || mb_strlen($m[2]) < 40) {
        return $texto;
    }
    if (preg_match('/^(Es[eao]s?|Un|Una|Su|Sus)\s/u', $m[2])) {
        return mb_strtoupper(mb_substr($m[1], 0, 1)) . mb_substr($m[1], 1) . ': '
            . mb_strtolower(mb_substr($m[2], 0, 1)) . mb_substr($m[2], 1);
    }
    return $m[2];
}

/**
 * Las categorías tienen nombre propio ("Soy mi propio proyecto"), pero la gente
 * busca el género. Solo cambia el título para Google; en la página sigue igual.
 */
function refugios_seo_genero($slug)
{
    $generos = [
        'soy-mi-propio-proyecto' => 'libros de desarrollo personal',
        'dosis-de-entendimiento' => 'libros de ensayo y biografía',
        'de-cero-a-siempre' => 'libros infantiles',
        'ciencias-sociales' => 'libros de sociología y psicología',
        'hacerse-preguntas' => 'libros de filosofía',
        'regalos-de-siempre' => 'regalos para lectores',
        'marcaron-nuestras-vidas' => 'libros imprescindibles',
        'historias-infaltables' => 'libros de literatura',
        'voces-de-ayer-y-hoy' => 'literatura contemporánea',
        'todos-los-tiempos' => 'libros clásicos',
        'realidades-alternas' => 'novela negra y thriller',
        'los-de-aqui' => 'literatura colombiana',
        'corazon-a-mil' => 'libros juveniles',
    ];
    return $generos[$slug] ?? '';
}

function refugios_seo_titulo($titulo)
{
    if (is_front_page()) {
        return 'Refugios | Librería y café en Itagüí, Antioquia';
    }
    if (function_exists('is_shop') && is_shop() && !is_search() && !is_paged()) {
        return 'Comprar libros en línea en Colombia | Refugios';
    }
    if (is_page('destacado')) {
        return 'Libro destacado y su historia | Refugios';
    }
    if (is_singular('product')) {
        // Un título escrito a mano en Rank Math manda.
        if (get_post_meta(get_queried_object_id(), 'rank_math_title', true)) {
            return $titulo;
        }
        $product = wc_get_product(get_queried_object_id());
        return $product ? refugios_seo_titulo_producto($product) : $titulo;
    }
    if (is_tax('product_cat') && !is_paged()) {
        $cat = get_queried_object();
        if ($cat && ($genero = refugios_seo_genero($cat->slug)) && !get_term_meta($cat->term_id, 'rank_math_title', true)) {
            return mb_strtoupper(mb_substr($genero, 0, 1)) . mb_substr($genero, 1) . ': ' . $cat->name . ' | Refugios';
        }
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
    if (is_page('destacado')) {
        return 'La historia detrás del libro destacado de Refugios. Conócela y llévate el libro a casa, con envío a toda Colombia.';
    }
    return $descripcion;
}
add_filter('rank_math/frontend/description', 'refugios_seo_descripcion', 20);

/** Textos escritos a mano (inc/seo-textos.php) para la página que se está viendo: [título, descripción]. */
function refugios_seo_textos_pagina()
{
    static $textos = null;
    if ($textos === null) {
        $textos = require get_template_directory() . '/inc/seo-textos.php';
    }
    if (is_search() || is_paged() || is_404()) {
        return [null, null];
    }
    $ruta = trailingslashit((string) wp_parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
    return $textos[$ruta] ?? [null, null];
}
add_filter('rank_math/frontend/title', function ($titulo) {
    return refugios_seo_textos_pagina()[0] ?? $titulo;
}, 40);
add_filter('rank_math/frontend/description', function ($descripcion) {
    return refugios_seo_textos_pagina()[1] ?? $descripcion;
}, 40);

/** ¿Empieza saludando en vez de decir de qué trata? ("En Refugios sabemos que…", "¡Oh, la magia…") */
function refugios_seo_es_relleno($texto)
{
    return mb_stripos(mb_substr($texto, 0, 100), 'Refugios') !== false
        || preg_match('/^(¡?(Oh|Ah|Ay|Hola|Qué alegría|Bienvenid|Amantes)\b'
            . '|(Queridos|Amigos) lectores|Prepárense|Adéntrense|Hay libros'
            . '|En el corazón de (la vida|la literatura|la cotidianidad|la experiencia|cada|nuestr)'
            . '|(Desde|En|Entre) (los|las|nuestros|nuestras) (estantes|estanterías|anaqueles|repisas)'
            . '|En el torbellino|Creo que hay|No conozco)/iu', $texto) === 1;
}

/** Fichas que abren con relleno: Google muestra título, autor y envío en vez del saludo. */
function refugios_seo_descripcion_ficha($descripcion)
{
    if (!is_singular('product') || !refugios_seo_es_relleno(trim((string) $descripcion))) {
        return $descripcion;
    }
    $product = wc_get_product(get_queried_object_id());
    if (!$product) {
        return $descripcion;
    }
    $nombre = trim(preg_replace('/ \| Refugios$/u', '', refugios_seo_titulo_producto($product)), ' .');
    if (!$product->is_in_stock()) {
        return $nombre . '. Agotado por ahora en Refugios, librería en Itagüí. Escríbenos por WhatsApp y te ayudamos a conseguirlo.';
    }
    $texto = $nombre . '. Cómpralo en Refugios, librería en Itagüí. Envío a toda Colombia, gratis desde $150.000';
    return $texto . (mb_strlen($texto) <= 125 ? ', o recógelo en la tienda.' : '.');
}
add_filter('rank_math/frontend/description', 'refugios_seo_descripcion_ficha', 30);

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

/* ---------- Mapa del sitio ---------- */

/**
 * Suma las categorías de productos. Se ajusta en memoria: la configuración
 * guardada de Rank Math no se toca.
 */
function refugios_seo_mapa_categorias()
{
    if (!function_exists('rank_math') || !isset(rank_math()->settings) || !method_exists(rank_math()->settings, 'set')) {
        return;
    }
    rank_math()->settings->all(); // carga las opciones antes de cambiar una
    rank_math()->settings->set('sitemap', 'tax_product_cat_sitemap', true);
}
add_action('init', 'refugios_seo_mapa_categorias', 0);

// La copia guardada del mapa conservaba libros que ya no existen.
add_filter('rank_math/sitemap/enable_caching', '__return_false');

/** Páginas de trámite: no le sirven a nadie que llegue desde Google. */
function refugios_seo_es_tramite($post_id)
{
    $post = get_post($post_id);
    if (!$post || $post->post_type !== 'page') {
        return false;
    }
    $woo = function_exists('wc_get_page_id')
        ? array_map('wc_get_page_id', ['cart', 'checkout', 'myaccount']) : [];
    return in_array((int) $post->ID, $woo, true)
        || in_array($post->post_name, ['ordenes', 'lista-de-deseos', 'carrito', 'checkout', 'mi-cuenta'], true);
}

function refugios_seo_mapa_entrada($url, $tipo, $objeto)
{
    return $tipo === 'post' && !empty($objeto->ID) && refugios_seo_es_tramite($objeto->ID) ? false : $url;
}
add_filter('rank_math/sitemap/entry', 'refugios_seo_mapa_entrada', 10, 3);

/** La página de Elementor /manifiestos/ ya está en el mapa de páginas. */
add_filter('rank_math/sitemap/exclude_post_type', function ($excluir, $tipo) {
    return $tipo === 'e-landing-page' ? true : $excluir;
}, 10, 2);

function refugios_seo_robots($robots)
{
    if (is_page() && refugios_seo_es_tramite(get_queried_object_id())) {
        $robots['index'] = 'noindex';
    }
    return $robots;
}
add_filter('rank_math/frontend/robots', 'refugios_seo_robots', 20);

/* ---------- Nombre del sitio e imagen al compartir ---------- */

add_filter('rank_math/opengraph/facebook/og_site_name', function () {
    return 'Refugios';
});

/** Google toma de aquí el nombre que muestra sobre cada resultado. */
add_filter('rank_math/json_ld', function ($data) {
    if (is_array($data) && isset($data['WebSite']['name'])) {
        $data['WebSite']['name'] = 'Refugios';
        $data['WebSite']['alternateName'] = 'Refugios, libros y café';
    }
    return $data;
}, 99);

/** Solo entra cuando la página no tiene imagen propia. */
function refugios_seo_imagen($imagen)
{
    if (empty($imagen['url'])) {
        return [
            'url' => get_template_directory_uri() . '/assets/compartir.jpg',
            'width' => 1200,
            'height' => 630,
            'type' => 'image/jpeg',
            'alt' => 'Refugios, librería y café en Itagüí',
        ];
    }
    return $imagen;
}
add_filter('rank_math/opengraph/facebook/image_array', 'refugios_seo_imagen');
add_filter('rank_math/opengraph/twitter/image_array', 'refugios_seo_imagen');
