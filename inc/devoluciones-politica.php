<?php
/**
 * Política de devoluciones: el plazo vive aquí y lo usan la página de
 * políticas y los datos de producto (JSON-LD), para que siempre coincidan.
 * Merchant Center debe decir lo mismo.
 */

if (!defined('ABSPATH')) {
    exit;
}

const REFUGIOS_RETRACTO_DIAS = 10; // días calendario desde la entrega

function refugios_politica_devoluciones()
{
    ob_start();
    ?>
<div class="refugios-devoluciones" id="devoluciones">
<h2 class="h3">Devoluciones, garantía y reversión del pago</h2>
<h3 class="h4">1. Derecho de retracto (te arrepentiste de la compra)</h3>
<p>Tienes <strong><?php echo (int) REFUGIOS_RETRACTO_DIAS; ?> días calendario</strong> desde que recibes tu pedido para devolverlo, sin explicar el motivo. Este plazo nunca será menor a los 5 días hábiles que da la ley.</p>
<ul>
<li>El producto debe volver en las mismas condiciones en que lo recibiste.</li>
<li>El transporte de la devolución lo pagas tú.</li>
<li>Te devolvemos todo lo que pagaste, incluido el envío original, en máximo 15 días calendario desde que ejerces el retracto, entregas el producto y nos das los datos para el reembolso, por el mismo medio de pago o por transferencia si así lo acordamos.</li>
</ul>
<p>No aplica a productos perecederos, personalizados ni a los demás que exceptúa la ley.</p>
<h3 class="h4">2. Garantía (llegó defectuoso, dañado o equivocado)</h3>
<p>Escríbenos dentro de los <strong>30 días calendario</strong> siguientes a la entrega, con fotos y tu número de pedido. Reparamos el producto o, si no es posible, lo cambiamos o te devolvemos el dinero. Refugios paga el transporte.</p>
<p>Los <strong>libros usados</strong> se venden sin garantía.</p>
<h3 class="h4">3. Reversión del pago</h3>
<p>Si pagaste por medios electrónicos y hubo fraude, una operación que no solicitaste, un producto que no llegó, que no corresponde o que está defectuoso, puedes pedir la reversión. Tienes 5 días hábiles desde que conociste el hecho para presentar la queja a Refugios y avisar a tu banco o al emisor del medio de pago.</p>
<h3 class="h4">4. Contacto</h3>
<p><a href="mailto:administracion@refugios.co">administracion@refugios.co</a> · WhatsApp <a href="https://wa.me/573238113985" target="_blank" rel="noopener">+57 323 811 39 85</a></p>
<p><small>Responsable: Pedro Esteban Bedoya Castaño, propietario de Refugios Libros y Café. NIT 1036627949-8. Calle 51 # 48-53, local 5, Centro Comercial La Gran Manzana, Itagüí, Antioquia.</small></p>
</div>
    <?php
    return ob_get_clean();
}

/**
 * Cambia la parte de devoluciones del texto guardado en WordPress y deja los
 * envíos como están. Si allí ya no existe la parte vieja, agrega la nueva al final.
 */
function refugios_politica_en_contenido($html)
{
    $nueva = refugios_politica_devoluciones();
    // El texto guardado en WordPress trae un horario viejo; el oficial es uno solo.
    $html = preg_replace(
        '/de lunes a s[áa]bado de 9\s*am a 5\s*pm y domingos y festivos de 9\s*am a 4\s*pm/iu',
        'de lunes a sábado de 10 am a 7 pm',
        $html
    ) ?? $html;
    if (!preg_match('/<p[^>]*>\s*<(b|strong)>\s*Pol[ií]ticas de devoluci[oó]n o cambio/iu', $html, $m, PREG_OFFSET_CAPTURE)) {
        return $html . $nueva;
    }
    $desde = $m[0][1];
    $hasta = strrpos($html, '</p>') + 4;
    return substr($html, 0, $desde) . $nueva . substr($html, $hasta);
}

add_filter('the_content', function ($html) {
    if (is_page('politicas-de-envio-y-devolucion') && in_the_loop() && is_main_query()) {
        return refugios_politica_en_contenido($html);
    }
    return $html;
}, 99);

add_action('wp_head', function () {
    if (is_page('politicas-de-envio-y-devolucion')) {
        echo '<style data-no-optimize="1">.refugios-devoluciones{margin-top:2.5rem;padding-top:2rem;border-top:2px solid #4e342e}.refugios-devoluciones h3{margin:1.75rem 0 .5rem!important;font-size:1.15rem!important;letter-spacing:0!important;text-transform:none!important}.refugios-devoluciones ul{margin:.75rem 0 1rem 1.25rem;list-style:disc}.refugios-devoluciones li{margin-bottom:.4rem}</style>';
    }
}, 100);
