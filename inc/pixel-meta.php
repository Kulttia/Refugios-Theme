<?php
/**
 * Píxel de Meta. Repite para Meta los mismos eventos que inc/medicion.php
 * envía a Google Analytics; no hay que añadir eventos aquí por separado.
 *
 * No envía nombre, correo, teléfono ni dirección:
 * - autoConfig en false: Meta no lee botones, formularios ni datos de la página.
 * - En el carrito, el pago, el pedido y las páginas de la carta no se carga el
 *   programa de Meta. El evento sale como una imagen, con la dirección sin
 *   parámetros, porque ahí hay datos del cliente o la clave del pedido.
 */

if (!defined('ABSPATH')) {
    exit;
}

const REFUGIOS_META_PIXEL_ID = '523418202496045'; // "Píxel de Librería Refugios"

function refugios_meta_head()
{
    if (!refugios_ga4_activo()) {
        return;
    }
    $privada = is_singular('mailpoet_page')
        || (function_exists('is_checkout') && (is_checkout() || is_cart() || is_account_page()));
    ?>
<script data-no-optimize="1" data-no-defer="1">
(function(w,d,id,privada){
  // También cuenta como privada si se llega desde un pedido o un correo: Meta enviaría esa dirección.
  if(/[?&](key|email|data|mailpoet_router)=|order-(received|pay)/.test(location.href+' '+d.referrer))privada=true;
  var nombres={view_item:'ViewContent',add_to_cart:'AddToCart',begin_checkout:'InitiateCheckout',purchase:'Purchase',contacto_whatsapp:'Contact'};
  function galleta(n){var m=d.cookie.match('(?:^|; )'+n+'=([^;]*)');return m?decodeURIComponent(m[1]):'';}
  function imagen(ev,datos){
    var q=['id='+id,'ev='+ev,'dl='+encodeURIComponent(location.origin+location.pathname.replace(/(order-received|order-pay)\/.*/,'$1/')),'if=false','ts='+Date.now()];
    ['_fbp','_fbc'].forEach(function(n){var v=galleta(n);if(v)q.push(n.slice(1)+'='+encodeURIComponent(v));});
    Object.keys(datos||{}).forEach(function(k){var v=datos[k];q.push('cd['+k+']='+encodeURIComponent(typeof v==='object'?JSON.stringify(v):v));});
    var i=new Image();i.referrerPolicy='origin';i.src='https://www.facebook.com/tr/?'+q.join('&');
  }
  if(!privada){
    var f=w.fbq=function(){f.callMethod?f.callMethod.apply(f,arguments):f.queue.push(arguments);};
    if(!w._fbq)w._fbq=f;f.push=f;f.loaded=true;f.version='2.0';f.queue=[];
    fbq('set','autoConfig',false,id);fbq('init',id);
  }
  function enviar(ev,datos){privada?imagen(ev,datos):fbq('track',ev,datos||{});}
  w.refugiosMeta={
    evento:function(n,p){
      if(!nombres[n])return;
      var c=(p&&p.items)||[],datos={};
      if(c.length)datos={currency:p.currency,value:p.value,content_type:'product',content_ids:c.map(function(x){return x.item_id;}),contents:c.map(function(x){return {id:x.item_id,quantity:x.quantity};})};
      if(c.length===1)datos.content_name=c[0].item_name;
      enviar(nombres[n],datos);
    },
    cargar:function(){
      if(privada)return;
      var s=d.createElement('script');s.async=true;s.src='https://connect.facebook.net/es_LA/fbevents.js';d.head.appendChild(s);
    }
  };
  enviar('PageView');
})(window,document,'<?php echo esc_js(REFUGIOS_META_PIXEL_ID); ?>',<?php echo $privada ? 'true' : 'false'; ?>);
</script>
    <?php
}
add_action('wp_head', 'refugios_meta_head', 1);
