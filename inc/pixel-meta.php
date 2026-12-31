<?php
/**
 * Píxel de Meta. Repite para Meta los mismos eventos que inc/medicion.php
 * envía a Google Analytics; no hay que añadir eventos aquí por separado.
 *
 * No se carga fbevents.js: ese programa trae de la cuenta de Meta reglas viejas
 * que duplicaban "añadir al carrito" y módulos que buscan correos y teléfonos
 * en la página. Cada evento se envía directo, con la dirección sin
 * parámetros. No envía nombre, correo, teléfono, dirección ni clave del pedido.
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
    ?>
<script data-no-optimize="1" data-no-defer="1">
(function(w,d,id){
  var nombres={view_item:'ViewContent',add_to_cart:'AddToCart',begin_checkout:'InitiateCheckout',purchase:'Purchase',contacto_whatsapp:'Contact'};
  // Las dos cookies propias que documenta Meta: visitante (_fbp) y clic en un anuncio (_fbc). Duran 90 días.
  function leer(n){var m=d.cookie.match('(?:^|; )'+n+'=([^;]*)');return m?m[1]:'';}
  function guardar(n,v){d.cookie=n+'='+v+';path=/;max-age=7776000;SameSite=Lax;domain=.'+location.hostname.replace(/^www\./,'')+(location.protocol==='https:'?';Secure':'');}
  var clic=(location.search.match(/[?&]fbclid=([\w.-]+)/)||[])[1],fbc=leer('_fbc'),fbp=leer('_fbp');
  if(clic&&fbc.split('.').slice(3).join('.')!==clic)fbc='fb.1.'+Date.now()+'.'+clic;
  if(!fbp)fbp='fb.1.'+Date.now()+'.'+Math.floor(1e9+Math.random()*9e9);
  // Sin permiso (inc/cookies.php) los eventos de esta página esperan aquí.
  var listo=false,cola=[];
  function enviar(ev,datos){
    if(!listo){cola.push([ev,datos]);return;}
    var ruta=location.pathname.replace(/(order-received|order-pay)\/.*/,'$1/');
    var q=['id='+id,'ev='+ev,'dl='+encodeURIComponent(location.origin+ruta),'if=false','ts='+Date.now(),'fbp='+fbp];
    if(fbc)q.push('fbc='+fbc);
    Object.keys(datos||{}).forEach(function(k){var v=datos[k];q.push('cd['+k+']='+encodeURIComponent(typeof v==='object'?JSON.stringify(v):v));});
    var u='https://www.facebook.com/tr/?'+q.join('&');
    // keepalive: el envío termina aunque la página cambie (botón "Comprar").
    try{fetch(u,{mode:'no-cors',credentials:'include',keepalive:true,referrerPolicy:'origin'}).catch(function(){});}
    catch(x){new Image().src=u;}
  }
  w.refugiosMeta=function(n,p){
    if(!nombres[n])return;
    var c=(p&&p.items)||[],datos={};
    if(c.length)datos={currency:p.currency,value:p.value,content_type:'product',content_ids:c.map(function(x){return x.item_id;}),contents:c.map(function(x){return {id:x.item_id,quantity:x.quantity};})};
    if(c.length===1)datos.content_name=c[0].item_name;
    enviar(nombres[n],datos);
  };
  enviar('PageView');
  w.refugiosCookies.alAceptar(function(){
    listo=true;
    guardar('_fbp',fbp);if(fbc)guardar('_fbc',fbc);
    cola.splice(0).forEach(function(e){enviar(e[0],e[1]);});
  });
})(window,document,'<?php echo esc_js(REFUGIOS_META_PIXEL_ID); ?>');
</script>
    <?php
}
add_action('wp_head', 'refugios_meta_head', 1);
