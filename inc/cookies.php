<?php
/**
 * Aviso de cookies. Analytics, el píxel de Meta, las estadísticas de Jetpack y
 * el origen de los pedidos esperan a que la persona acepte; si rechaza, no se
 * envían y se borran sus cookies. El carrito y la sesión no dependen de esto.
 *
 * Todo se decide en el navegador: las páginas salen de la caché, iguales para
 * todos. Quien necesite permiso usa refugiosCookies.alAceptar(funcion).
 */

if (!defined('ABSPATH')) {
    exit;
}

/** Va antes que el píxel de Meta (1) y Analytics (2). */
function refugios_cookies_head()
{
    if (!refugios_ga4_activo()) {
        return;
    }
    ?>
<script data-no-optimize="1" data-no-defer="1">
(function(w,d){
  var clave='refugios_cookies',espera=[],estado='';
  try{estado=localStorage.getItem(clave)||'';}catch(x){}
  function borrar(){
    var host=location.hostname,raiz='.'+host.replace(/^www\./,'');
    d.cookie.split('; ').forEach(function(c){
      var n=c.split('=')[0];
      if(!/^(_ga|_gid|_gcl|_fbp|_fbc|sbjs_|tk_)/.test(n))return;
      ['',';domain='+host,';domain='+raiz].forEach(function(dom){d.cookie=n+'=;path=/;max-age=0'+dom;});
    });
    try{sessionStorage.removeItem('refugios_ga_pendiente');localStorage.removeItem('_gcl_ls');}catch(x){}
  }
  if(estado==='no')borrar(); // Analytics reescribe su cookie al salir de la página
  w.refugiosCookies={
    estado:function(){return estado;},
    alAceptar:function(f){if(estado==='si')f();else espera.push(f);},
    decidir:function(si){
      var antes=estado;
      estado=si?'si':'no';
      try{localStorage.setItem(clave,estado);}catch(x){}
      if(si)espera.splice(0).forEach(function(f){try{f();}catch(x){}});
      else{borrar();if(antes==='si')location.reload();} // detiene lo que ya estaba cargado
    }
  };
})(window,document);
</script>
    <?php
}
add_action('wp_head', 'refugios_cookies_head', 0);

/** Jetpack: la etiqueta queda sin src hasta que haya permiso. */
function refugios_cookies_jetpack($tag, $handle)
{
    if (is_admin() || !in_array($handle, ['jetpack-stats', 'woocommerce-analytics', 'woocommerce-analytics-client'], true)) {
        return $tag;
    }
    return preg_replace('/\ssrc=/', ' data-cookies-src=', $tag, 1);
}
add_filter('script_loader_tag', 'refugios_cookies_jetpack', 99, 2);

/** Origen del pedido (WooCommerce): apagado hasta que haya permiso. */
add_filter('wc_order_attribution_allow_tracking', '__return_false');

function refugios_cookies_aviso()
{
    if (!refugios_ga4_activo()) {
        return;
    }
    ?>
<style>
.aviso-cookies{position:fixed;left:20px;bottom:20px;z-index:9998;width:400px;box-sizing:border-box;padding:18px 20px;background:#f5e9e2;color:#4e342e;border:3px solid #4e342e;box-shadow:4px 4px 0 #4e342e;font:400 15px/1.5 Lato,sans-serif}
.aviso-cookies[hidden]{display:none}
.aviso-cookies p{margin:0 0 14px;font:inherit;color:inherit}
.aviso-cookies a{color:inherit;text-decoration:underline}
.aviso-cookies div{display:flex;gap:10px}
.aviso-cookies button{flex:1;min-height:44px;margin:0;padding:8px 12px;border:2px solid #4e342e;border-radius:0;background:#fff;color:#4e342e;font:700 14px/1.2 Montserrat,Arial,sans-serif;text-transform:none;letter-spacing:0;cursor:pointer}
.aviso-cookies button:hover{background:#d9a066}
.aviso-cookies :focus-visible{outline:3px solid #4e342e;outline-offset:2px}
@media(max-width:768px){.aviso-cookies{left:12px;right:12px;bottom:12px;width:auto;padding:14px 16px;font-size:14px}.aviso-cookies-abierto .whatsapp-float{visibility:hidden}}
@media print{.aviso-cookies{display:none}}
</style>
<section class="aviso-cookies" id="aviso-cookies" aria-label="Aviso de cookies" hidden data-nosnippet>
    <p>¿Nos dejas usar cookies para saber qué libros interesan y mostrar publicidad de Refugios? Usamos Google, Meta y Jetpack. El carrito funciona igual si dices que no. <a href="<?php echo esc_url(home_url('/politica-de-tratamiento-de-datos/')); ?>">Más información</a></p>
    <div>
        <button type="button" data-cookies="no">Rechazar</button>
        <button type="button" data-cookies="si">Aceptar</button>
    </div>
</section>
<script data-no-optimize="1" data-no-defer="1">
(function(w,d){
  var c=w.refugiosCookies,caja=d.getElementById('aviso-cookies');
  if(!c||!caja)return;
  function ver(si){caja.hidden=!si;d.documentElement.classList.toggle('aviso-cookies-abierto',si);}
  d.addEventListener('click',function(e){
    var b=e.target.closest('[data-cookies]');
    if(!b)return;
    e.preventDefault();
    if(b.dataset.cookies==='ver'){ver(true);caja.querySelector('button').focus();return;}
    ver(false);c.decidir(b.dataset.cookies==='si');
  });
  if(!c.estado())ver(true);
  c.alAceptar(function(){
    d.querySelectorAll('script[data-cookies-src]').forEach(function(v){
      var s=d.createElement('script');s.src=v.getAttribute('data-cookies-src');s.async=false;
      v.removeAttribute('data-cookies-src');d.head.appendChild(s);
    });
    function origen(){try{w.wc_order_attribution.setOrderTracking(true);}catch(x){}}
    if(d.readyState==='complete')origen();else w.addEventListener('load',origen);
  });
})(window,document);
</script>
    <?php
}
add_action('wp_footer', 'refugios_cookies_aviso', 40);
