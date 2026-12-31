<?php
/**
 * Google Analytics 4 en la tienda: visitas y embudo de compra.
 *
 * Mide view_item, add_to_cart, begin_checkout, purchase y los clics a
 * WhatsApp. No envía nombre, correo, teléfono ni dirección.
 *
 * Si algún día un plugin (Site Kit, Google for WooCommerce…) pone la misma
 * etiqueta, hay que quitar una de las dos: si no, todo se cuenta doble.
 */

if (!defined('ABSPATH')) {
    exit;
}

const REFUGIOS_GA4_ID = 'G-SH1N2VZN7P'; // propiedad "Son Refugios", la misma de bio.refugios.co

/** No se mide a quien administra la tienda ni las vistas previas. */
function refugios_ga4_activo()
{
    return !is_admin() && !is_preview() && !current_user_can('edit_posts');
}

/** Un producto en el formato de GA4. */
function refugios_ga4_item($product, $cantidad = 1, $precio = null)
{
    $autor = refugios_get_product_author($product);
    $padre = $product->get_parent_id() ?: $product->get_id();
    $cats = get_the_terms($padre, 'product_cat');
    return array_filter([
        'item_id' => (string) $product->get_id(),
        'item_name' => $product->get_name(),
        'item_brand' => $autor !== 'Autor desconocido' ? $autor : '',
        'item_category' => $cats && !is_wp_error($cats) ? $cats[0]->name : '',
        'price' => round((float) ($precio ?? $product->get_price()), 2),
        'quantity' => (int) $cantidad,
    ], fn($v) => $v !== '');
}

function refugios_ga4_json($datos)
{
    // JSON_HEX_TAG: un título con "</script>" no puede cerrar la etiqueta
    return wp_json_encode($datos, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE);
}

/**
 * La cola de eventos se crea de inmediato, pero gtag.js (pesado) se descarga
 * cuando la página ya cargó o en la primera interacción, lo que pase antes.
 * Los eventos esperan en la cola. En el pago se carga de una vez para no
 * perder una compra. Quien se va antes de que cargue la página no se cuenta.
 * Nada de esto se descarga sin permiso: ver inc/cookies.php.
 *
 * data-no-*: que LiteSpeed no retrase estos scripts por su cuenta.
 */
function refugios_ga4_head()
{
    if (!refugios_ga4_activo()) {
        return;
    }
    $config = [];
    // Estas URL llevan la clave del pedido o el correo del suscriptor: no van a Google.
    if (function_exists('is_wc_endpoint_url') && is_wc_endpoint_url('order-received')) {
        $config['page_location'] = home_url('/checkout/pedido-recibido/');
    } elseif (function_exists('is_wc_endpoint_url') && is_wc_endpoint_url('order-pay')) {
        $config['page_location'] = home_url('/checkout/pagar-pedido/');
    } elseif (is_singular('mailpoet_page')) {
        $config['page_location'] = home_url('/suscripcion/');
    }
    $de_una = function_exists('is_checkout') && is_checkout();
    ?>
<script data-no-optimize="1" data-no-defer="1">window.dataLayer=window.dataLayer||[];function gtag(a,b,c){dataLayer.push(arguments);if(a==='event'&&window.refugiosMeta)refugiosMeta(b,c);}gtag('js',new Date());gtag('config','<?php echo esc_js(REFUGIOS_GA4_ID); ?>',Object.assign({page_referrer:document.referrer.split('?')[0]},<?php echo refugios_ga4_json((object) $config); // phpcs:ignore ?>));
(function(w,d){
  var hecho=0,ev=['pointerdown','touchstart','keydown','scroll'];
  function cargar(){
    if(hecho)return;hecho=1;
    ev.forEach(function(e){w.removeEventListener(e,cargar);});
    var s=d.createElement('script');s.async=true;s.src='https://www.googletagmanager.com/gtag/js?id=<?php echo esc_js(REFUGIOS_GA4_ID); ?>';d.head.appendChild(s);
  }
  w.refugiosCookies.alAceptar(function(){
    if(<?php echo $de_una ? 'true' : 'false'; ?>)return cargar();
    ev.forEach(function(e){w.addEventListener(e,cargar,{passive:true});});
    function luego(){setTimeout(cargar,1500);}
    if(d.readyState==='complete')luego();else w.addEventListener('load',luego);
  });
})(window,document);</script>
    <?php
}
add_action('wp_head', 'refugios_ga4_head', 2);

function refugios_ga4_evento($nombre, $datos)
{
    echo '<script data-no-optimize="1" data-no-defer="1">window.gtag&&gtag("event",' . refugios_ga4_json($nombre) . ',' . refugios_ga4_json($datos) . ');</script>' . "\n"; // phpcs:ignore
}

/** Ver un libro, iniciar el pago y los clics de compra y WhatsApp. */
function refugios_ga4_footer()
{
    if (!refugios_ga4_activo() || !function_exists('WC')) {
        return;
    }
    $actual = null;
    if (is_product() && ($product = wc_get_product(get_queried_object_id()))) {
        $actual = refugios_ga4_item($product);
        refugios_ga4_evento('view_item', ['currency' => 'COP', 'value' => $actual['price'], 'items' => [$actual]]);
    }
    if (is_checkout() && !is_wc_endpoint_url() && WC()->cart && !WC()->cart->is_empty()) {
        $items = [];
        $valor = 0;
        foreach (WC()->cart->get_cart() as $linea) {
            $precio = $linea['quantity'] ? $linea['line_total'] / $linea['quantity'] : 0;
            $items[] = refugios_ga4_item($linea['data'], $linea['quantity'], $precio);
            $valor += $linea['line_total'];
        }
        refugios_ga4_evento('begin_checkout', ['currency' => 'COP', 'value' => round($valor, 2), 'items' => $items]);
    }
    ?>
<script data-no-optimize="1" data-no-defer="1">
(function(){
  var actual=<?php echo refugios_ga4_json($actual); // phpcs:ignore ?>;
  function enviar(n,d){if(window.gtag)gtag('event',n,d);}
  function soloGoogle(){(window.dataLayer=window.dataLayer||[]).push(arguments);} // Meta ya lo recibió
  // Si tocan "Comprar" antes de que cargue Analytics, la página cambia y el
  // evento se perdería: se guarda y se envía desde la página siguiente.
  var clave='refugios_ga_pendiente',pendientes=[];
  try{JSON.parse(sessionStorage.getItem(clave)||'[]').forEach(function(d){soloGoogle('event','add_to_cart',d);pendientes.push(d);});sessionStorage.removeItem(clave);}catch(x){}
  window.addEventListener('pagehide',function(){
    if(window.google_tag_manager||!pendientes.length||window.refugiosCookies.estado()==='no')return;
    try{sessionStorage.setItem(clave,JSON.stringify(pendientes.slice(-5)));}catch(x){}
  });
  function agregar(i){var d={currency:'COP',value:(i.price||0)*i.quantity,items:[i]};pendientes.push(d);enviar('add_to_cart',d);}
  document.addEventListener('submit',function(e){
    var item=e.target.matches('form.cart')?actual:null;
    if(e.target.dataset.gaItem){try{item=JSON.parse(e.target.dataset.gaItem);}catch(x){}}
    if(!item)return;
    var q=e.target.querySelector('[name="quantity"]'),i=Object.assign({},item);
    i.quantity=Math.max(1,parseInt(q&&q.value,10)||1);agregar(i);
  });
  document.addEventListener('click',function(e){
    var b=e.target.closest('a.ajax_add_to_cart[data-ga-item]');
    if(b){try{agregar(JSON.parse(b.dataset.gaItem));}catch(x){}return;}
    if(e.target.closest('a[href*="wa.me/"],a[href*="api.whatsapp.com"]'))enviar('contacto_whatsapp',{pagina:location.pathname});
  });
})();
</script>
    <?php
}
add_action('wp_footer', 'refugios_ga4_footer', 30);

/**
 * Compra, una sola vez por pedido. Un pago pendiente o fallido no cuenta; si
 * se aprueba después y el cliente vuelve a abrir la página, ahí se registra.
 */
function refugios_ga4_compra($order_id)
{
    $order = $order_id ? wc_get_order($order_id) : null;
    if (
        !$order || !refugios_ga4_activo()
        || !$order->has_status(['processing', 'completed', 'on-hold'])
        || $order->get_meta('_refugios_ga4')
    ) {
        return;
    }
    $items = [];
    $valor = 0;
    foreach ($order->get_items() as $linea) {
        $valor += (float) $linea->get_total();
        if ($product = $linea->get_product()) {
            $items[] = refugios_ga4_item($product, $linea->get_quantity(), $order->get_item_total($linea, false));
        }
    }
    refugios_ga4_evento('purchase', [
        'transaction_id' => (string) $order->get_order_number(),
        'currency' => $order->get_currency(),
        'value' => round($valor, 2),
        'shipping' => round((float) $order->get_shipping_total(), 2),
        'tax' => round((float) $order->get_total_tax(), 2),
        'payment_type' => $order->get_payment_method(),
        'items' => $items,
    ]);
    $order->update_meta_data('_refugios_ga4', 1);
    $order->save_meta_data();
}
add_action('woocommerce_thankyou', 'refugios_ga4_compra', 20);
