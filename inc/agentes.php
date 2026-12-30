<?php
/**
 * Sitio legible para agentes de IA: señales de uso del contenido, datos del
 * negocio completos y versión Markdown de la portada y de los libros.
 */

if (!defined('ABSPATH')) {
    exit;
}

/* ---------- robots.txt: buscar sí, entrenar no ---------- */

add_filter('robots_txt', function ($robots) {
    if (stripos($robots, 'content-signal:') !== false) {
        return $robots;
    }
    // Va dentro del grupo "User-agent: *" para que aplique a todos.
    return preg_replace(
        '/^(User-agent:\s*\*[^\S\r\n]*)\r?$/mi',
        "$1\nContent-Signal: search=yes, ai-train=no",
        $robots,
        1
    );
}, 9999);

/* ---------- Teléfono y dirección en la ficha de Rank Math ---------- */

add_filter('rank_math/json_ld', function ($data) {
    if (!is_array($data)) {
        return $data;
    }
    $direccion = [
        '@type'           => 'PostalAddress',
        'streetAddress'   => 'Calle 51 # 48-53, Local 5, Centro Comercial La Gran Manzana',
        'addressLocality' => 'Itagüí',
        'addressRegion'   => 'Antioquia',
        'addressCountry'  => 'CO',
    ];
    foreach ($data as $clave => $nodo) {
        $id = is_array($nodo) ? (string) ($nodo['@id'] ?? '') : '';
        if (str_ends_with($id, '#organization')) {
            $data[$clave]['telephone'] = '+573238113985';
            $data[$clave]['address'] = $direccion;
        } elseif (str_ends_with($id, '#place')) {
            $data[$clave]['address'] = $direccion;
        }
    }
    return $data;
}, 100);

/* ---------- Markdown para quien lo pide (Accept: text/markdown) ---------- */

function refugios_md_texto($html)
{
    $texto = preg_replace('/<(br|\/p|\/div|\/li|\/h[1-6])\b[^>]*>/i', "$0\n", strip_shortcodes((string) $html));
    $texto = html_entity_decode(wp_strip_all_tags($texto), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    return trim(preg_replace(['/[^\S\n]+/u', '/ ?\n ?/', '/\n{2,}/'], [' ', "\n", "\n\n"], $texto));
}

/** Una libreta o un llavero no tienen autor. */
function refugios_md_autor($producto)
{
    $autor = refugios_seo_autor(refugios_get_product_author($producto));
    return $autor === 'Autor desconocido' ? '' : $autor;
}

function refugios_md_libro($producto)
{
    $autor = refugios_md_autor($producto);
    return sprintf(
        '- [%s](%s)%s: $%s COP',
        str_replace(['[', ']'], ['\[', '\]'], refugios_md_texto($producto->get_name())),
        $producto->get_permalink(),
        $autor ? ', de ' . $autor : '',
        number_format((float) wc_get_price_to_display($producto), 0, ',', '.')
    );
}

function refugios_md_portada()
{
    $lineas = [
        '# Refugios',
        '',
        '> Librería independiente y café de especialidad en Itagüí, Colombia.',
        '',
        '## Visítanos',
        '',
        '- Dirección: Calle 51 # 48-53, Local 5, Centro Comercial La Gran Manzana, Itagüí, Antioquia',
        '- Horario: lunes a sábado, 10 am a 7 pm',
        '- Teléfono y WhatsApp: +57 323 811 3985',
        '- Correo: administracion@refugios.co',
        '',
        '## Páginas',
        '',
        '- [Todos los libros](' . wc_get_page_permalink('shop') . ')',
        '- [Libros leídos](' . home_url('/libros-leidos/') . '): usados, a precios más bajos',
        '- [Pedidos especiales](' . home_url('/pedidos-especiales/') . ')',
        '- [Envíos y devoluciones](' . home_url('/politicas-de-envio-y-devolucion/') . ')',
        '- [Preguntas frecuentes](' . home_url('/preguntas-frecuentes/') . ')',
        '- Buscar: ' . home_url('/?s=') . '{texto}',
        '',
        '## Libros recientes disponibles',
        '',
    ];
    $libros = wc_get_products([
        'status'       => 'publish',
        'stock_status' => 'instock',
        'visibility'   => 'catalog',
        'limit'        => 12,
        'orderby'      => 'date',
        'order'        => 'DESC',
    ]);
    return implode("\n", array_merge($lineas, array_map('refugios_md_libro', $libros))) . "\n";
}

function refugios_md_producto($producto)
{
    $autor = refugios_md_autor($producto);
    $gtin = refugios_gtin13($producto->get_sku());
    $datos = array_filter([
        $autor ? '- Autor: ' . $autor : '',
        '- Precio: $' . number_format((float) wc_get_price_to_display($producto), 0, ',', '.') . ' COP',
        '- Disponible: ' . ($producto->is_in_stock() ? 'sí' : 'no'),
        $gtin ? '- Código (ISBN o EAN): ' . $gtin : '',
        '- Comprar: ' . $producto->get_permalink(),
    ]);
    return '# ' . refugios_md_texto($producto->get_name()) . "\n\n"
        . implode("\n", $datos) . "\n\n"
        . refugios_md_texto($producto->get_description() ?: $producto->get_short_description()) . "\n";
}

add_action('template_redirect', function () {
    if (!function_exists('wc_get_products') || is_search() || is_feed()) {
        return;
    }
    if (!is_front_page() && !is_singular('product')) {
        return;
    }
    // La respuesta depende de lo que pida quien visita.
    header('Vary: Accept', false);
    if (stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'text/markdown') === false) {
        return;
    }

    if (is_front_page()) {
        $md = refugios_md_portada();
    } else {
        $producto = wc_get_product(get_queried_object_id());
        if (!$producto || post_password_required($producto->get_id())) {
            return;
        }
        $md = refugios_md_producto($producto);
    }

    // Nunca a la caché: se la mostraría en vez de la página a los clientes.
    defined('DONOTCACHEPAGE') || define('DONOTCACHEPAGE', true);
    do_action('litespeed_control_set_nocache', 'markdown para agentes');
    nocache_headers();
    header('Content-Type: text/markdown; charset=utf-8');
    echo $md; // Texto plano: no pasa por HTML.
    exit;
}, 0);
