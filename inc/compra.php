<?php
/**
 * Compra: contador del carrito, campos del pago, búsqueda y tienda en celular.
 * Complementa el mu-plugin refugios-ventas.php del servidor.
 */

if (!defined('ABSPATH')) {
    exit;
}

/* ---------- Contador del carrito ---------- */

/** Se imprime siempre: con el carrito vacío va oculto, para poder mostrarlo al agregar. */
function refugios_contador_carrito()
{
    $n = function_exists('WC') && WC()->cart ? (int) WC()->cart->get_cart_contents_count() : 0;
    return sprintf(
        '<span class="nav-cart-count" aria-label="%s"%s>%d</span>',
        esc_attr($n . ' ' . ($n === 1 ? 'artículo' : 'artículos')),
        $n > 0 ? '' : ' style="display:none"',
        $n
    );
}

add_filter('woocommerce_add_to_cart_fragments', function ($partes) {
    $partes['.nav-cart-count'] = refugios_contador_carrito();
    return $partes;
});

/**
 * Las páginas salen de una copia guardada, igual para todos: el número real se
 * pide aparte, y solo si este cliente tiene algo en el carrito.
 */
add_action('wp_footer', function () {
    if (!function_exists('WC')) {
        return;
    }
    ?>
<script data-no-optimize="1" data-no-defer="1">
(function(){
  function pintar(){
    if(!/(^|; )woocommerce_items_in_cart=1/.test(document.cookie))return;
    fetch(<?php echo wp_json_encode(admin_url('admin-ajax.php?action=refugios_cart_count')); ?>,{credentials:'same-origin',cache:'no-store'})
      .then(function(r){return r.json();})
      .then(function(j){
        if(!j.success)return;
        document.querySelectorAll('.nav-cart-count').forEach(function(e){
          e.textContent=j.data.count;
          e.setAttribute('aria-label',j.data.count+(j.data.count===1?' artículo':' artículos'));
          e.style.display=j.data.count>0?'inline-flex':'none';
        });
      }).catch(function(){});
  }
  pintar();
  window.addEventListener('pageshow',function(e){if(e.persisted)pintar();});
})();
</script>
    <?php
}, 40);

/* ---------- Pago ---------- */

/** Reglas para Colombia. WooCommerce las aplica al cargar y otra vez al cambiar de país. */
function refugios_pago_reglas_co()
{
    return [
        'address_1' => ['label' => 'Dirección', 'placeholder' => 'Ej.: Calle 51 # 48-53'],
        'address_2' => ['label' => 'Apartamento, torre o barrio', 'placeholder' => 'Apartamento, torre o barrio (opcional)', 'required' => false],
        'state' => ['label' => 'Departamento', 'required' => true],
        'city' => ['label' => 'Ciudad o municipio', 'required' => true],
        'postcode' => ['required' => false, 'hidden' => true],
    ];
}

add_filter('woocommerce_get_country_locale', function ($locale) {
    $co = isset($locale['CO']) && is_array($locale['CO']) ? $locale['CO'] : [];
    foreach (refugios_pago_reglas_co() as $campo => $reglas) {
        $co[$campo] = array_merge($co[$campo] ?? [], $reglas);
    }
    $locale['CO'] = $co;
    return $locale;
}, PHP_INT_MAX);

add_filter('woocommerce_checkout_fields', function ($campos) {
    foreach (['billing', 'shipping'] as $grupo) {
        unset($campos[$grupo][$grupo . '_company'], $campos[$grupo][$grupo . '_postcode']);
        foreach (refugios_pago_reglas_co() as $campo => $reglas) {
            $id = $grupo . '_' . $campo;
            if (isset($campos[$grupo][$id])) {
                $campos[$grupo][$id] = array_merge($campos[$grupo][$id], $reglas);
            }
        }
        // Con estas clases el editor de campos reescribe el letrero como "(opcional)".
        $ciudad = $grupo . '_city';
        if (isset($campos[$grupo][$ciudad]['class'])) {
            $campos[$grupo][$ciudad]['class'] = array_values(array_diff((array) $campos[$grupo][$ciudad]['class'], ['thwcfd-optional', 'thwcfd-required']));
        }
    }
    return $campos;
}, PHP_INT_MAX);

/* ---------- Búsqueda ---------- */

// Con un solo resultado WooCommerce abría el libro sin preguntar, aunque no fuera el buscado.
add_filter('woocommerce_redirect_single_search_result', '__return_false');

/* ---------- Tienda en celular: dos libros por fila ---------- */

// Clase repetida a propósito: LiteSpeed carga style.css después y, a igual peso, ganaría.
add_action('wp_head', function () {
    ?>
<style id="refugios-compra" data-no-optimize="1">
#billing_city_field label .required~.required,#shipping_city_field label .required~.required{display:none!important}
@media(max-width:600px){
html .woocommerce ul.products.products.products.products{display:grid!important;grid-template-columns:repeat(2,minmax(0,1fr))!important;gap:.75rem!important;padding:0!important}
html .woocommerce ul.products.products.products.products li.product.refugios-product-card{width:100%!important;min-width:0;margin:0!important;min-height:0}
html .woocommerce ul.products.products.products.products .refugios-product-card__media{padding:.5rem!important}
html .woocommerce ul.products.products.products.products .refugios-product-card__content{padding:.6rem!important}
html .woocommerce ul.products.products.products.products .refugios-product-card__title a{font-size:.95rem!important;line-height:1.2!important}
html .woocommerce ul.products.products.products.products .refugios-product-card__desc,html .woocommerce ul.products.products.products.products .refugios-product-card__hover-quote{display:none!important}
html .woocommerce ul.products.products.products.products .refugios-product-card__price{font-size:1rem!important}
html .woocommerce ul.products.products.products.products .refugios-product-card__actions{gap:.35rem}
html .woocommerce ul.products.products.products.products .refugios-product-card__actions .refugios-card-wa{flex:0 0 2.75rem!important;width:2.75rem;min-width:2.75rem}
html .woocommerce ul.products.products.products.products .refugios-product-card__actions .refugios-card-buy{min-height:2.75rem}
}
@media(max-width:380px){html .woocommerce ul.products.products.products.products .refugios-product-card__actions .refugios-card-buy{padding:.6rem .2rem!important;font-size:.68rem!important;letter-spacing:.02em!important}}
@media(max-width:340px){html .woocommerce ul.products.products.products.products .refugios-product-card__actions .refugios-card-buy,html .woocommerce ul.products.products.products.products .refugios-product-card__actions .refugios-card-wa{flex:1 0 100%!important;width:100%}}
</style>
    <?php
}, 100);
