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

/** Las fuentes no detienen el primer dibujo de la página; el texto sale con la de respaldo. */
add_filter('style_loader_tag', function ($tag, $nombre) {
    if ($nombre !== 'refugios-fonts' || is_admin()) {
        return $tag;
    }
    $rapida = preg_replace('/media=([\'"])all\1/', 'media="print" onload="this.media=\'all\'"', $tag);
    return $rapida . '<noscript>' . trim($tag) . "</noscript>\n";
}, 10, 2);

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
