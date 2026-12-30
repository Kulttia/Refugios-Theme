<?php
/**
 * Velocidad: no cargar en cada página lo que esa página no usa.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * La portada y las plantillas page-{slug}.php las dibuja el tema, pero su página
 * en WordPress sigue marcada como de Elementor y este cargaba todos sus archivos
 * (y un error de JavaScript: "elementorFrontendConfig is not defined").
 */
function refugios_plantilla_propia()
{
    global $template;
    $archivo = basename((string) $template);
    return $archivo === 'front-page.php' || strpos($archivo, 'page-') === 0;
}

function refugios_quitar_elementor()
{
    if (is_admin() || !refugios_plantilla_propia() || isset($_GET['elementor-preview'])) {
        return;
    }
    foreach ([wp_styles(), wp_scripts()] as $lista) {
        foreach ($lista->queue as $nombre) {
            if (strpos($nombre, 'elementor') === 0 || in_array($nombre, ['widget-heading', 'widget-image'], true)) {
                $lista->dequeue($nombre);
            }
        }
    }
}
add_action('wp_print_styles', 'refugios_quitar_elementor', 100);

/** Sin los estilos de Elementor aparecía una segunda barra de desplazamiento. */
add_action('wp_enqueue_scripts', function () {
    if (refugios_plantilla_propia()) {
        wp_add_inline_style('refugios-style-v5', 'body{overflow-y:hidden!important}');
    }
}, 100);
add_action('wp_print_footer_scripts', 'refugios_quitar_elementor', 1);

/** Contact Form 7 solo hace falta donde hay un formulario suyo, y esos están en páginas. */
add_action('wp_enqueue_scripts', function () {
    if (is_front_page() || !is_page()) {
        wp_dequeue_style('contact-form-7');
        wp_dequeue_script('contact-form-7');
    }
}, 100);

/**
 * Las fuentes salen del propio tema: sus reglas van dentro de la página, sin una
 * hoja que esperar. El texto sale con la letra de respaldo si alguna tarda.
 */
add_filter('style_loader_tag', function ($tag, $nombre) {
    if ($nombre !== 'refugios-fonts' || is_admin()) {
        return $tag;
    }
    $css = @file_get_contents(get_template_directory() . '/assets/css/fuentes.css');
    if (!$css) {
        return $tag;
    }
    $css = str_replace('../fonts/', get_template_directory_uri() . '/assets/fonts/', $css);
    return '<style id="refugios-fonts-css" data-no-optimize="1">' . $css . "</style>\n";
}, 10, 2);

/** Las tres letras que se ven al abrir cualquier página se piden de primeras. */
add_action('wp_head', function () {
    foreach (['playfair-display-v40-latin', 'montserrat-v31-latin', 'lato-v25-400-latin'] as $fuente) {
        printf(
            '<link rel="preload" as="font" type="font/woff2" href="%s" crossorigin>' . "\n",
            esc_url(get_template_directory_uri() . '/assets/fonts/' . $fuente . '.woff2')
        );
    }
}, 1);

/**
 * Íconos de Font Awesome 6 sin detener el primer dibujo. scripts/iconos.py deja en
 * assets/ solo los que usa el sitio; cualquier otro lo pide el navegador a cdnjs.
 */
function refugios_iconos()
{
    $hoja = glob(get_template_directory() . '/assets/css/iconos-*.css');
    $url = $hoja
        ? get_template_directory_uri() . '/assets/css/' . basename($hoja[0])
        : 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css';
    printf(
        '<link rel="stylesheet" href="%1$s" media="print" onload="this.media=\'all\'" data-no-optimize="1" data-optimized="0">' . "\n"
        . '    <noscript><link rel="stylesheet" href="%1$s" data-no-optimize="1" data-optimized="0"></noscript>' . "\n",
        esc_url($url)
    );
}

/**
 * Los simuladores de cuotas (Addi y Sistecrédito) pesan más de 3 MB y frenaban la
 * portada del libro. Cargan con el primer gesto del visitante o a los 6 segundos.
 */
function refugios_simulador_tarde($etiqueta, $nombre)
{
    if (is_admin() || !in_array($nombre, ['widget-addi', 'script-simulator'], true)) {
        return $etiqueta;
    }
    if (!is_singular('product')) {
        return $etiqueta;
    }
    return preg_replace('/<script\b(?=[^>]*\bsrc=)([^>]*?)\ssrc=/', '<script type="text/plain" data-no-optimize="1"$1 data-simulador=', $etiqueta);
}
add_filter('script_loader_tag', 'refugios_simulador_tarde', 20, 2);

add_action('wp_footer', function () {
    if (!is_singular('product')) {
        return;
    }
    ?>
    <script data-no-optimize="1" data-no-defer="1">
    (function () {
        var gestos = ['scroll', 'pointerdown', 'pointermove', 'touchstart', 'keydown'], listo = false;
        function cargar() {
            if (listo) { return; }
            listo = true;
            gestos.forEach(function (g) { window.removeEventListener(g, cargar); });
            document.querySelectorAll('script[data-simulador]').forEach(function (s) {
                var n = document.createElement('script');
                n.id = s.id;
                n.src = s.getAttribute('data-simulador');
                n.async = false;
                s.replaceWith(n);
            });
        }
        gestos.forEach(function (g) { window.addEventListener(g, cargar, { passive: true }); });
        window.addEventListener('load', function () { setTimeout(cargar, 6000); });
    })();
    </script>
    <?php
}, 100);

/** Portada, tienda y categorías: páginas que solo muestran libros y el botón "Comprar". */
function refugios_es_vitrina()
{
    return is_front_page() || (function_exists('is_shop') && (is_shop() || is_product_taxonomy()));
}

/**
 * Estilos y programas de plugins que no pintan nada en esas páginas (descuentos,
 * lista de deseos, Addi, buscador de AWS y una segunda copia de Font Awesome).
 */
function refugios_aligerar_vitrina()
{
    if (is_admin() || !refugios_es_vitrina()) {
        return;
    }
    $estilos = [
        'wdp_cart-summary', 'wdp_pricing-table', 'wdp_deals-table', 'jquery-selectBox',
        'woocommerce_prettyPhoto_css', 'yith-wcwl-main', 'widget-addi-style', 'aws-style',
        'font-awesome', 'wp-block-library',
    ];
    if (is_front_page()) {
        array_push($estilos, 'woocommerce-layout', 'woocommerce-smallscreen', 'woocommerce-general');
    }
    array_map('wp_dequeue_style', $estilos);
    array_map('wp_dequeue_script', [
        'jquery-selectBox', 'wc-prettyPhoto', 'jquery-yith-wcwl', 'widget-addi', 'aws-script', 'wdp_deals',
    ]);
}
add_action('wp_print_styles', 'refugios_aligerar_vitrina', 100);
add_action('wp_print_footer_scripts', 'refugios_aligerar_vitrina', 1);

/** Los textos para lectores de pantalla se ocultaban con los estilos que acabamos de quitar. */
add_action('wp_enqueue_scripts', function () {
    if (refugios_es_vitrina()) {
        wp_add_inline_style('refugios-style-v5', '.screen-reader-text{border:0;clip-path:inset(50%);height:1px;width:1px;margin:-1px;overflow:hidden;padding:0;position:absolute!important;word-wrap:normal!important}');
    }
}, 100);

/**
 * jQuery tampoco detiene el dibujo: en estas páginas nada lo usa antes de tiempo.
 * LiteSpeed pregunta antes de que WordPress sepa qué página es, por eso se mira la dirección.
 */
add_filter('litespeed_optm_js_defer_exc', function ($excluidos) {
    $ruta = trailingslashit((string) wp_parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH));
    $vitrinas = [];
    if (function_exists('wc_get_page_permalink')) {
        $vitrinas[] = trailingslashit((string) wp_parse_url(wc_get_page_permalink('shop'), PHP_URL_PATH));
        $vitrinas[] = '/' . trim(wc_get_permalink_structure()['category_rewrite_slug'], '/') . '/';
    }
    $es_vitrina = $ruta === '/';
    foreach ($vitrinas as $vitrina) {
        $es_vitrina = $es_vitrina || ($vitrina !== '/' && strpos($ruta, $vitrina) === 0);
    }
    if (!$es_vitrina) {
        return $excluidos;
    }
    return array_values(array_diff((array) $excluidos, ['jquery.js', 'jquery.min.js']));
}, 20);

/**
 * CSS mínimo de la portada y de la tienda (assets/css/*.min.css, los genera scripts/css-minimo.js).
 * Cada uno empieza con la huella de las hojas de las que salió: si no coincide con las
 * actuales, devuelve vacío y la página las carga como siempre, sin arriesgar el diseño.
 */
function refugios_css_minimo()
{
    static $css = null;
    if ($css !== null) {
        return $css;
    }
    $css = '';
    if (!refugios_es_vitrina()) {
        return $css;
    }
    $hojas = [get_template_directory() . '/style.css'];
    if (!is_front_page()) {
        $woo = WC()->plugin_path() . '/assets/css/';
        array_unshift($hojas, $woo . 'woocommerce-layout.css', $woo . 'woocommerce-smallscreen.css', $woo . 'woocommerce.css');
    }
    $completo = '';
    foreach ($hojas as $hoja) {
        $completo .= str_replace("\r\n", "\n", (string) @file_get_contents($hoja));
    }
    $minimo = @file_get_contents(get_template_directory() . '/assets/css/' . (is_front_page() ? 'portada' : 'tienda') . '.min.css');
    if ($minimo && strpos($minimo, '/*' . md5($completo) . '*/') === 0) {
        $css = substr($minimo, 36);
    }
    return $css;
}

/**
 * En esas páginas el CSS mínimo va dentro de la página y las hojas completas llegan
 * después sin frenar el dibujo. Cuando están todas, el mínimo se va: el diseño final
 * es siempre el de ellas.
 */
add_filter('style_loader_tag', function ($tag, $nombre) {
    $tardias = ['refugios-style-v5', 'woocommerce-layout', 'woocommerce-smallscreen', 'woocommerce-general'];
    if (is_admin() || !in_array($nombre, array_merge($tardias, ['refugios-tailwind']), true) || refugios_css_minimo() === '') {
        return $tag;
    }
    if ($nombre === 'refugios-tailwind') {
        $tailwind = @file_get_contents(get_template_directory() . '/assets/css/tailwind.min.css');
        return $tailwind ? '<style id="refugios-tailwind-css" data-no-optimize="1">' . $tailwind . "</style>\n" : $tag;
    }
    if (strpos($tag, 'data-no-optimize') === false) {
        $tag = str_replace('<link ', '<link data-no-optimize="1" data-optimized="0" ', $tag);
    }
    $al_llegar = "this.onload=null;this.media=this.dataset.media;this.dataset.lista=1;"
        . "var d=document,m=d.getElementById('refugios-minimo-css');"
        . "m&&d.querySelector('#refugios-style-v5-css[data-lista]')&&!d.querySelector('link[data-media]:not([data-lista])')&&m.remove()";
    $tarde = preg_replace('/media=([\'"])(.*?)\1/', 'media="print" data-media="$2" onload="' . $al_llegar . '"', $tag, 1, $cambios);
    if (!$cambios) {
        return $tag;
    }
    $minimo = $nombre === 'refugios-style-v5'
        ? '<style id="refugios-minimo-css" data-no-optimize="1">' . refugios_css_minimo() . "</style>\n"
        : '';
    return $minimo . $tarde . '<noscript>' . trim($tag) . "</noscript>\n";
}, 30, 2);

/**
 * La dirección de cada hoja de estilos lleva una huella de su contenido. El navegador
 * guarda estos archivos un año y LiteSpeed les quita el "?ver=" (prioridad 999): sin la
 * huella, quien ya visitó el sitio seguía viendo los estilos anteriores.
 */
function refugios_huella_en_url($url)
{
    $base = content_url('/');
    if (is_admin() || !is_string($url) || strpos($url, $base) !== 0) {
        return $url;
    }
    $archivo = WP_CONTENT_DIR . '/' . substr(strtok($url, '?'), strlen($base));
    $huella = is_file($archivo) ? md5_file($archivo) : false;
    return $huella ? add_query_arg('ver', substr($huella, 0, 10), $url) : $url;
}
add_filter('style_loader_src', 'refugios_huella_en_url', 1000);
add_filter('script_loader_src', function ($url, $nombre) {
    return $nombre === 'refugios-main-v5' ? refugios_huella_en_url($url) : $url;
}, 1000, 2);
