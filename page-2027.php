<?php
/**
 * Refugios — page-2027.php
 * Plantilla de /2027/ (Sueño 2027): la remodelación del local contada
 * con sus etapas, el render inicial, las formas de ayudar, el QR Bre-B
 * y el formulario de quien dona. El contador de café y libros se llena
 * con los aportes verificados (ver inc/sueno-2027.php).
 */

get_header();

$s27_cfg   = refugios_s27_config();
$s27_stats = refugios_s27_stats();
$s27_etapa = $s27_cfg['etapa_actual'];
$s27_dir   = get_template_directory_uri() . '/assets/2027';
$s27_url   = home_url('/2027/');
$s27_shop  = home_url('/tienda-refugios/');
$s27_llave = $s27_cfg['llave_breb'];

$s27_etapas = [
    1 => [
        'icon'  => 'fa-file-signature',
        'title' => __('Permisos', 'refugios'),
        'text'  => __('Pedimos permiso a la inmobiliaria y a la administración del centro comercial. Sin su sí no movemos un tornillo.', 'refugios'),
    ],
    2 => [
        'icon'  => 'fa-ruler-combined',
        'title' => __('Cotizaciones', 'refugios'),
        'text'  => __('Medimos bien y pedimos precios a talleres y proveedores: barra, mesón de trabajo, electricidad, agua y el toldo de la terraza.', 'refugios'),
    ],
    3 => [
        'icon'  => 'fa-mug-hot',
        'title' => __('Reunir la platica', 'refugios'),
        'text'  => __('Aquí entras tú (jaja). Entre compras, recomendaciones, reseñas y aportes vamos juntando lo que hace falta.', 'refugios'),
    ],
    4 => [
        'icon'  => 'fa-screwdriver-wrench',
        'title' => __('Manos a la obra', 'refugios'),
        'text'  => __('Los módulos se fabrican en taller y se montan en pocos días. Todo va atornillado, así que cerraremos muy poquito.', 'refugios'),
    ],
    5 => [
        'icon'  => 'fa-couch',
        'title' => __('Restauración de muebles', 'refugios'),
        'text'  => __('Lijamos, pintamos y le damos nueva vida a las repisas, el mesón de ventana y los muebles que ya tenemos. Lo bueno se queda.', 'refugios'),
    ],
    6 => [
        'icon'  => 'fa-champagne-glasses',
        'title' => __('Inauguración', 'refugios'),
        'text'  => __('Enero de 2027. ¿Lo logramos? Si donaste, tienes invitación con tu nombre.', 'refugios'),
    ],
];

$s27_galeria = [
    ['img' => 'local.webp', 'title' => __('15 m² que fluyen', 'refugios'), 'text' => __('Pides y pagas en la caja, recoges en la bandeja y sales a la terraza sin cruzarte con la fila.', 'refugios')],
    ['img' => 'barra.webp', 'title' => __('Una barra modular', 'refugios'), 'text' => __('Tres módulos de pino: vitrina y caja, la máquina de café al centro y la entrega al final. Los libros infantiles, de frente.', 'refugios')],
    ['img' => 'toldo.webp', 'title' => __('Terraza con toldo', 'refugios'), 'text' => __('Un toldo terracota para que la lluvia no nos espante la lectura. Es una propuesta: depende del centro comercial.', 'refugios')],
];

$s27_msgs = [
    'ok'       => ['ok', __('¡Recibido! Gracias por sumarte. Revisamos tu comprobante y te escribimos para invitarte a la inauguración.', 'refugios')],
    'nombre'   => ['err', __('Cuéntanos tu nombre, porfa.', 'refugios')],
    'correo'   => ['err', __('Ese correo no parece válido. ¿Lo revisas?', 'refugios')],
    'celular'  => ['err', __('Revisa el número de celular (solo números).', 'refugios')],
    'autoriza' => ['err', __('Necesitamos tu autorización para guardar tus datos y escribirte.', 'refugios')],
    'archivo'  => ['err', __('Falta el comprobante del pago. Adjunta la captura o el PDF.', 'refugios')],
    'peso'     => ['err', __('El comprobante pesa más de 8 MB. Prueba con una captura de pantalla.', 'refugios')],
    'tipo'     => ['err', __('El comprobante debe ser imagen (JPG, PNG, WEBP, HEIC) o PDF.', 'refugios')],
    'limite'   => ['err', __('Recibimos varios envíos seguidos desde tu conexión. Inténtalo en un rato o escríbenos por WhatsApp.', 'refugios')],
    'error'    => ['err', __('Algo falló de nuestro lado. Inténtalo de nuevo o mándanos el comprobante por WhatsApp.', 'refugios')],
];
$s27_code = isset($_GET['aporte']) ? sanitize_key(wp_unslash($_GET['aporte'])) : '';
$s27_msg  = $s27_msgs[$s27_code] ?? null;

$s27_wa_text = rawurlencode(sprintf(
    __('Refugios Libros y Café está soñando con remodelar su local para 2027. Mira el proyecto y cómo ayudar: %s', 'refugios'),
    $s27_url
));
$s27_reviews = 'https://g.page/r/CWMW660smZldEBM/review';
$s27_spines  = 40;
?>

<?php // Estilos en línea: style.css se sirve sin versión y el CDN/navegador lo guarda viejo. ?>
<style data-no-optimize="1" data-optimized="0" id="refugios-s27-css">
.s27-page{--s27-coffee:#6f4e37;--s27-terra:#b5553a;--s27-green:#6b8f71;--s27-blue:#3f5f8a;--s27-yellow:#e2b84a;--s27-ink:rgba(78,52,46,0.86)}
.s27-page .section-label{margin-bottom:0.9rem}
.s27-hero{padding-bottom:clamp(2rem,5vw,3.5rem)}.s27-hero__grid{display:grid;grid-template-columns:1.05fr 1fr;gap:clamp(2rem,5vw,4rem);align-items:center}
.s27-year{display:inline-block;font-family:var(--font-serif);font-weight:800;font-size:clamp(3.5rem,10vw,7.5rem);line-height:0.9;color:var(--color-amber);-webkit-text-stroke:2px var(--color-brown);text-shadow:5px 5px 0 var(--color-brown);margin-bottom:0.75rem}
.s27-title{font-family:var(--font-serif);font-size:clamp(2rem,4.6vw,3.6rem);font-weight:700;line-height:1.05;letter-spacing:-0.02em;color:var(--color-brown);max-width:17ch;margin-bottom:1.25rem}
.s27-lead{font-family:var(--font-body);font-size:clamp(1.05rem,1.5vw,1.2rem);line-height:1.7;color:var(--s27-ink);max-width:56ch;margin:0 0 1rem}.s27-lead strong{color:var(--color-brown)}
.s27-ctas{display:flex;flex-wrap:wrap;gap:0.9rem;margin-top:1.75rem}.s27-ctas .btn{text-decoration:none}
.s27-hero__art{position:relative;margin:0;border:var(--border-md);background:#ece3d8;box-shadow:8px 8px 0 var(--color-brown)}.s27-hero__art img{display:block;width:100%;height:auto}
.s27-sticker{position:absolute;top:-1rem;right:-0.75rem;transform:rotate(4deg);background:var(--color-amber);border:var(--border-sm);box-shadow:3px 3px 0 var(--color-brown);padding:0.45rem 0.8rem;font-family:var(--font-sans);font-size:0.68rem;font-weight:800;letter-spacing:0.12em;text-transform:uppercase;color:var(--color-brown)}
/* Contador */
.s27-meter-sec{background:var(--color-brown);color:var(--color-cream);padding:clamp(3rem,7vw,5rem) 0}
.s27-meter-sec .section-label{color:var(--color-amber)}
.s27-meter-head{display:flex;flex-wrap:wrap;justify-content:space-between;align-items:end;gap:1rem 2rem;margin-bottom:clamp(1.75rem,4vw,2.75rem)}
.s27-meter-title{font-family:var(--font-serif);font-size:clamp(1.8rem,4vw,3rem);font-weight:700;line-height:1.08;color:var(--color-cream);max-width:20ch;margin:0}
.s27-meter-note{font-family:var(--font-body);font-size:1rem;line-height:1.6;color:rgba(245,233,226,0.8);max-width:40ch;margin:0}
.s27-meter{display:grid;grid-template-columns:minmax(220px,320px) 1fr;gap:clamp(1.5rem,5vw,4rem);align-items:center;background:var(--color-cream);color:var(--color-brown);border:3px solid var(--color-cream);box-shadow:8px 8px 0 var(--color-amber);padding:clamp(1.25rem,4vw,2.5rem)}
.s27-cup{position:relative;cursor:pointer;background:none;border:0;padding:0;width:100%;-webkit-tap-highlight-color:transparent}.s27-cup svg{display:block;width:100%;height:auto;overflow:visible}
.s27-cup:focus-visible{outline:3px solid var(--color-amber);outline-offset:6px}
.s27-wave{animation:s27wave 3.2s linear infinite}@keyframes s27wave{to{transform:translateX(-120px)}}
.s27-steam path{opacity:0;animation:s27steam 3.6s ease-in-out infinite}.s27-steam path:nth-child(2){animation-delay:1.1s}.s27-steam path:nth-child(3){animation-delay:2.2s}
@keyframes s27steam{0%{opacity:0;transform:translateY(10px)}35%{opacity:0.8}100%{opacity:0;transform:translateY(-22px)}}
.s27-meter.is-empty .s27-steam{display:none}.s27-cup.is-puff .s27-steam path{animation-duration:1.2s}
.s27-cup__pct{position:absolute;left:0;width:83.3%;top:40%;text-align:center;font-family:var(--font-serif);font-weight:800;font-size:clamp(1.6rem,4vw,2.25rem);color:var(--color-brown);text-shadow:0 0 6px var(--color-cream),0 0 12px var(--color-cream);pointer-events:none}
.s27-cup__hint{display:block;margin-top:0.35rem;text-align:center;font-family:var(--font-sans);font-size:0.65rem;font-weight:700;letter-spacing:0.14em;text-transform:uppercase;color:rgba(78,52,46,0.6)}
.s27-shelf{display:flex;align-items:flex-end;gap:3px;height:150px;padding:0 6px;border-bottom:10px solid var(--color-amber);box-shadow:0 3px 0 var(--color-brown)}
.s27-spine{flex:1 1 0;min-width:0;height:var(--h,80%);border:2px dashed rgba(78,52,46,0.25);border-bottom:0;background:transparent;position:relative;transition:transform 0.2s ease}
.s27-spine.is-on{border:2px solid var(--color-brown);border-bottom:0;background:var(--c,var(--color-amber));animation:s27pop 0.45s cubic-bezier(.3,1.6,.5,1) both;animation-delay:var(--d,0s)}
.s27-spine.is-on::after{content:"";position:absolute;left:18%;right:18%;top:14%;height:3px;background:rgba(245,233,226,0.65)}
.s27-spine.is-on:hover{transform:translateY(-8px)}.s27-spine.is-ghost{border:2px dashed var(--color-brown);background:repeating-linear-gradient(45deg,rgba(217,160,102,0.5) 0 4px,transparent 4px 8px);animation:s27pop 0.45s both}
.s27-meter:not(.is-live) .s27-spine.is-on{animation:none;transform:scaleY(0);transform-origin:bottom}
@keyframes s27pop{from{transform:scaleY(0);transform-origin:bottom}to{transform:scaleY(1);transform-origin:bottom}}
.s27-stats{display:flex;flex-wrap:wrap;align-items:baseline;gap:0.5rem 1.5rem;margin:1.5rem 0 0.5rem}.s27-big{font-family:var(--font-serif);font-weight:800;font-size:clamp(2.75rem,6vw,4rem);line-height:1;color:var(--color-brown)}
.s27-stats p{margin:0;font-family:var(--font-body);font-size:1.05rem;line-height:1.5;color:var(--s27-ink);max-width:36ch}
.s27-soon{display:inline-flex;align-items:center;gap:0.5rem;margin:0.75rem 0 0;padding:0.55rem 0.9rem;background:var(--color-amber);border:var(--border-sm);font-family:var(--font-sans);font-size:0.72rem;font-weight:800;letter-spacing:0.1em;text-transform:uppercase}
.s27-meter .btn{margin-top:1.25rem;text-decoration:none}
/* Etapas */
.s27-steps{list-style:none;margin:0;padding:0;display:grid;grid-template-columns:repeat(3,1fr);border-top:var(--border-md);border-left:var(--border-md);background:var(--color-white)}
.s27-step{position:relative;padding:1.4rem 1.2rem 1.5rem;font-family:var(--font-body);color:var(--color-brown);border-right:var(--border-md);border-bottom:var(--border-md)}
.s27-step__top{display:flex;align-items:center;justify-content:space-between;gap:0.5rem;margin-bottom:0.9rem}
.s27-step__num{display:inline-flex;align-items:center;justify-content:center;width:2.4rem;height:2.4rem;border:var(--border-sm);font-family:var(--font-sans);font-weight:800;font-size:0.9rem;background:var(--color-cream)}
.s27-step__state{font-family:var(--font-sans);font-size:0.6rem;font-weight:800;letter-spacing:0.12em;text-transform:uppercase;padding:0.3rem 0.5rem;border:2px solid var(--color-brown)}
.s27-step h3{font-family:var(--font-serif);font-size:1.3rem;font-weight:700;margin:0 0 0.5rem;display:flex;gap:0.5rem;align-items:center}.s27-step h3 i{color:var(--color-amber);font-size:1rem}
.s27-step p{margin:0;font-size:0.95rem;line-height:1.55;color:var(--s27-ink)}
.s27-step.is-done{background:#f3ece6}.s27-step.is-done .s27-step__num{background:var(--color-brown);color:var(--color-cream)}.s27-step.is-done .s27-step__state{background:var(--color-brown);color:var(--color-cream)}
.s27-step.is-now{background:var(--color-amber)}.s27-step.is-now .s27-step__num{background:var(--color-brown);color:var(--color-amber)}.s27-step.is-now .s27-step__state{background:var(--color-cream)}.s27-step.is-now p{color:var(--color-brown)}
.s27-step.is-now .s27-step__num{animation:s27pulse 2s ease-in-out infinite}@keyframes s27pulse{50%{box-shadow:0 0 0 6px rgba(78,52,46,0.18)}}
.s27-step.is-next{opacity:0.78}
/* Proyecto */
.s27-gallery{display:grid;grid-template-columns:1.4fr 1fr;grid-template-rows:auto auto;gap:clamp(1rem,2.5vw,1.75rem)}
.s27-shot{margin:0;border:var(--border-md);background:var(--color-white);box-shadow:var(--shadow-brutal);display:flex;flex-direction:column}.s27-shot:first-child{grid-row:span 2}
.s27-shot button{display:block;padding:0;border:0;border-bottom:var(--border-md);background:#ece3d8;cursor:zoom-in;flex:1 1 auto}.s27-shot img{display:block;width:100%;height:100%;object-fit:cover;aspect-ratio:1400/1188}
.s27-shot figcaption{padding:1rem 1.15rem 1.15rem;font-family:var(--font-body);font-size:0.97rem;line-height:1.55;color:var(--s27-ink)}.s27-shot figcaption b{display:block;font-family:var(--font-serif);font-size:1.2rem;color:var(--color-brown);margin-bottom:0.25rem}
.s27-disclaimer{display:flex;gap:0.75rem;align-items:flex-start;margin:clamp(1.25rem,3vw,2rem) 0 0;padding:1rem 1.2rem;border:var(--border-md);border-style:dashed;font-family:var(--font-body);font-size:0.98rem;line-height:1.55;color:var(--color-brown);background:var(--color-white)}.s27-disclaimer i{color:var(--color-amber);margin-top:0.2rem}
.s27-lightbox{border:var(--border-md);padding:0;background:var(--color-cream);max-width:min(94vw,1100px);box-shadow:8px 8px 0 var(--color-amber)}.s27-lightbox::backdrop{background:rgba(30,20,17,0.75)}.s27-lightbox img{display:block;width:100%;height:auto;max-height:85vh;object-fit:contain}
.s27-lightbox__close{position:absolute;top:0.5rem;right:0.5rem;width:2.6rem;height:2.6rem;border:var(--border-sm);background:var(--color-cream);color:var(--color-brown);font-size:1.1rem;cursor:pointer}
/* Cómo ayudar */
.s27-help{list-style:none;margin:0;padding:0;display:grid;grid-template-columns:repeat(5,1fr);gap:clamp(0.75rem,1.6vw,1.25rem)}
.s27-help a{display:flex;flex-direction:column;gap:0.6rem;height:100%;padding:1.35rem 1.15rem;border:var(--border-md);background:var(--color-white);color:var(--color-brown);text-decoration:none;transition:transform 0.15s ease,box-shadow 0.15s ease}
.s27-help a:hover,.s27-help a:focus-visible{transform:translate(-3px,-3px);box-shadow:6px 6px 0 var(--color-brown)}
.s27-help i{font-size:1.6rem;color:var(--color-amber)}.s27-help b{font-family:var(--font-serif);font-size:1.2rem;line-height:1.2}.s27-help span{font-family:var(--font-body);font-size:0.93rem;line-height:1.5;color:var(--s27-ink)}
.s27-help em{margin-top:auto;font-style:normal;font-family:var(--font-sans);font-size:0.68rem;font-weight:800;letter-spacing:0.12em;text-transform:uppercase}
.s27-help li:last-child a{background:var(--color-amber)}.s27-help li:last-child i{color:var(--color-brown)}
/* Aporta */
.s27-give{display:grid;grid-template-columns:minmax(0,0.85fr) minmax(0,1.15fr);gap:clamp(1.5rem,4vw,3rem);align-items:start}
.s27-qr{border:var(--border-md);background:#2b2a29;color:#fff;padding:clamp(1.25rem,3vw,1.75rem);box-shadow:8px 8px 0 var(--color-amber);text-align:center}
.s27-qr h3{font-family:var(--font-serif);font-size:clamp(1.6rem,3vw,2.1rem);margin:0 0 0.25rem;color:#fff}.s27-qr p{margin:0 0 1rem;font-family:var(--font-body);color:rgba(255,255,255,0.82);font-size:0.98rem;line-height:1.5}
.s27-qr img{display:block;width:100%;max-width:340px;margin:0 auto;background:#fff;border-radius:10px}
.s27-key{display:flex;align-items:center;justify-content:space-between;gap:0.75rem;max-width:340px;margin:1rem auto 0;padding:0.7rem 0.8rem 0.7rem 1rem;background:#fff;color:#2b2a29;border-radius:8px;font-family:var(--font-sans);font-size:1rem}
.s27-key strong{letter-spacing:0.04em}.s27-key button{border:2px solid #2b2a29;background:var(--color-amber);color:#2b2a29;font-family:var(--font-sans);font-size:0.68rem;font-weight:800;letter-spacing:0.1em;text-transform:uppercase;padding:0.45rem 0.7rem;cursor:pointer}
.s27-qr__links{display:flex;justify-content:center;flex-wrap:wrap;gap:0.5rem 1.25rem;margin-top:1rem;font-family:var(--font-sans);font-size:0.72rem;font-weight:700;letter-spacing:0.08em;text-transform:uppercase}.s27-qr__links a{color:var(--color-amber)}
.s27-qr small{display:block;margin-top:1rem;font-family:var(--font-body);font-size:0.82rem;color:rgba(255,255,255,0.62);line-height:1.45}
.s27-form{border:var(--border-md);background:var(--color-white);padding:clamp(1.25rem,3.5vw,2.25rem);box-shadow:var(--shadow-brutal)}
.s27-form h3{font-family:var(--font-serif);font-size:clamp(1.6rem,3vw,2.1rem);line-height:1.15;color:var(--color-brown);margin:0 0 0.5rem}.s27-form>p{font-family:var(--font-body);font-size:1rem;line-height:1.6;color:var(--s27-ink);margin:0 0 1.25rem}
.s27-fields{display:grid;grid-template-columns:1fr 1fr;gap:1rem}.s27-field{display:flex;flex-direction:column;gap:0.4rem}.s27-field--full{grid-column:1/-1}
.s27-field label{font-family:var(--font-sans);font-size:0.72rem;font-weight:800;letter-spacing:0.1em;text-transform:uppercase;color:var(--color-brown)}
.s27-field input[type=text],.s27-field input[type=email],.s27-field input[type=tel]{width:100%;padding:0.8rem 0.9rem;border:var(--border-sm);background:var(--color-cream);font-family:var(--font-body);font-size:1rem;color:var(--color-brown);border-radius:0}
.s27-field input:focus{outline:3px solid var(--color-amber);outline-offset:1px}
.s27-file{position:relative;display:flex;align-items:center;gap:0.9rem;padding:1rem;border:2px dashed var(--color-brown);background:var(--color-cream);cursor:pointer;font-family:var(--font-body);color:var(--color-brown)}
.s27-field label.s27-file{text-transform:none;letter-spacing:0;font-family:var(--font-body);font-size:0.95rem;font-weight:400}.s27-file i{font-size:1.5rem;color:var(--color-amber)}.s27-file input{position:absolute;inset:0;opacity:0;cursor:pointer}.s27-file.has-file{border-style:solid;background:#f7efe3}
.s27-file:focus-within{outline:3px solid var(--color-amber);outline-offset:1px}
.s27-check{display:flex;gap:0.65rem;align-items:flex-start;font-family:var(--font-body);font-size:0.88rem;line-height:1.5;color:var(--s27-ink)}.s27-check input{margin-top:0.25rem;width:1.1rem;height:1.1rem;accent-color:var(--color-brown);flex:0 0 auto}
.s27-hp{position:absolute !important;left:-9999px !important;width:1px;height:1px;overflow:hidden}
.s27-form .btn{margin-top:1.25rem;width:100%;justify-content:center}.s27-form .btn[disabled]{opacity:0.6;cursor:wait}
.s27-alert{display:flex;gap:0.7rem;align-items:flex-start;padding:0.9rem 1rem;margin-bottom:1.25rem;border:var(--border-sm);font-family:var(--font-body);font-size:0.98rem;line-height:1.5;color:var(--color-brown)}.s27-alert.is-ok{background:#e4efe0}.s27-alert.is-err{background:#f8e1da}
/* Cierre */
.s27-end{text-align:center;padding-bottom:clamp(3.5rem,8vw,6rem)}.s27-end h2{font-family:var(--font-serif);font-size:clamp(2rem,5vw,3.5rem);line-height:1.08;color:var(--color-brown);max-width:20ch;margin:0 auto 1rem}.s27-end p{font-family:var(--font-body);font-size:1.1rem;line-height:1.6;color:var(--s27-ink);max-width:50ch;margin:0 auto 1.5rem}
.s27-sec-title{font-family:var(--font-serif);font-size:clamp(1.8rem,4vw,2.8rem);font-weight:700;line-height:1.1;color:var(--color-brown);margin:0 0 clamp(1.5rem,3vw,2.25rem);max-width:24ch}
@media (max-width:1023px){.s27-steps{grid-template-columns:repeat(2,1fr)}.s27-help{grid-template-columns:repeat(2,1fr)}.s27-help li:last-child{grid-column:1/-1}}
@media (max-width:767px){.s27-steps{grid-template-columns:1fr}.s27-hero__grid,.s27-meter,.s27-give,.s27-gallery{grid-template-columns:1fr}.s27-shot:first-child{grid-row:auto}.s27-title{max-width:none}.s27-cup{max-width:260px;margin:0 auto}.s27-shelf{height:110px;gap:2px;padding:0 3px}.s27-fields{grid-template-columns:1fr}.s27-ctas .btn{flex:1 1 100%;justify-content:center}.s27-sticker{right:0.5rem}.s27-hero__art{box-shadow:5px 5px 0 var(--color-brown)}.s27-meter{box-shadow:5px 5px 0 var(--color-amber)}}
@media (max-width:420px){.s27-help{grid-template-columns:1fr}}
@media (prefers-reduced-motion:reduce){.s27-wave,.s27-steam path,.s27-step.is-now .s27-step__num{animation:none}.s27-spine.is-on{animation:none !important;transform:none !important}}
</style>

<main id="main-content" role="main" class="s27-page">

    <header class="page-header">
        <div class="container">
            <nav class="page-header__breadcrumb" aria-label="<?php esc_attr_e('Ruta de navegación', 'refugios'); ?>">
                <a href="<?php echo esc_url(home_url('/')); ?>"><?php esc_html_e('Inicio', 'refugios'); ?></a>
                <span class="sep" aria-hidden="true">›</span>
                <span><?php esc_html_e('Sueño 2027', 'refugios'); ?></span>
            </nav>
            <h1 class="page-header__title"><?php esc_html_e('Sueño 2027', 'refugios'); ?></h1>
        </div>
    </header>

    <!-- 01 · El sueño -->
    <section class="section-pad s27-hero" id="s27-sueno">
        <div class="container s27-hero__grid">
            <div>
                <span class="s27-year" aria-hidden="true">2027</span>
                <p class="section-label"><?php esc_html_e('Un sueño que comienza hoy', 'refugios'); ?></p>
                <h2 class="s27-title"><?php esc_html_e('Vamos a remodelar Refugios. Y queremos hacerlo contigo.', 'refugios'); ?></h2>
                <p class="s27-lead"><?php esc_html_e('Soñamos con un espacio más estético y más funcional: una barra donde el café salga más rápido, los libros se vean mejor y tú encuentres tu rincón para la pausa sin hacer malabares entre la fila y las mesas.', 'refugios'); ?></p>
                <p class="s27-lead"><?php echo wp_kses(__('La idea es tenerlo listo en <strong>enero</strong>. ¿Será que lo logramos? Solos, difícil. Contigo, seguro (y si no, por lo menos nos reímos en el intento).', 'refugios'), ['strong' => []]); ?></p>
                <div class="s27-ctas">
                    <a class="btn btn-dark" href="#s27-ayuda"><i class="fa-solid fa-hand-holding-heart" aria-hidden="true"></i><?php esc_html_e('Quiero ayudar', 'refugios'); ?></a>
                    <a class="btn btn-secondary" href="#s27-proyecto"><?php esc_html_e('Ver el proyecto', 'refugios'); ?></a>
                </div>
            </div>
            <figure class="s27-hero__art">
                <img src="<?php echo esc_url($s27_dir . '/barra.webp'); ?>" width="1400" height="1188" alt="<?php esc_attr_e('Ilustración de la nueva barra modular de Refugios en madera de pino, con vitrina, máquina de café y libros infantiles de frente.', 'refugios'); ?>" fetchpriority="high">
                <span class="s27-sticker"><?php esc_html_e('Render inicial', 'refugios'); ?></span>
            </figure>
        </div>
    </section>

    <!-- 02 · Contador de café y libros -->
    <section class="s27-meter-sec" id="s27-contador" aria-labelledby="s27-meter-title">
        <div class="container">
            <div class="s27-meter-head">
                <div>
                    <p class="section-label"><?php esc_html_e('El contador', 'refugios'); ?></p>
                    <h2 class="s27-meter-title" id="s27-meter-title"><?php $s27_stats['has_meta'] ? esc_html_e('La taza es la obra. La repisa, las personas.', 'refugios') : esc_html_e('Cada aporte llena la taza y pone un libro en la repisa.', 'refugios'); ?></h2>
                </div>
                <p class="s27-meter-note"><?php $s27_stats['has_meta'] ? esc_html_e('La taza se llena con lo que vamos juntando para la remodelación: cada café, cada libro y cada aporte suman. La repisa cuenta personas: cada aporte pone un libro. Cuando la taza se llene, abrimos.', 'refugios') : esc_html_e('Aquí no contamos plata: contamos personas. Cuando la taza se llene y la repisa esté completa, abrimos.', 'refugios'); ?></p>
            </div>

            <div class="s27-meter<?php echo ($s27_stats['aportes'] || $s27_stats['pct'] > 0) ? '' : ' is-empty'; ?>" id="s27-meter"
                 data-pct="<?php echo esc_attr($s27_stats['pct']); ?>"
                 data-shelf="<?php echo esc_attr($s27_stats['shelf']); ?>"
                 data-aportes="<?php echo esc_attr($s27_stats['aportes']); ?>"
                 data-spines="<?php echo (int) $s27_spines; ?>">
                <div>
                    <button type="button" class="s27-cup" id="s27-cup" aria-label="<?php echo esc_attr(sprintf($s27_stats['has_meta'] ? __('Meta de la remodelación al %s por ciento', 'refugios') : __('Taza llena al %s por ciento', 'refugios'), $s27_stats['pct'])); ?>">
                        <svg viewBox="0 0 240 210" aria-hidden="true" focusable="false">
                            <defs>
                                <clipPath id="s27-cup-clip"><path d="M34 46 H166 L156 158 Q154 170 142 170 H58 Q46 170 44 158 Z"/></clipPath>
                            </defs>
                            <g class="s27-steam" fill="none" stroke="#4e342e" stroke-width="5" stroke-linecap="round">
                                <path d="M70 32 q-10 -12 0 -24"/>
                                <path d="M100 32 q-10 -12 0 -24"/>
                                <path d="M130 32 q-10 -12 0 -24"/>
                            </g>
                            <ellipse cx="100" cy="186" rx="96" ry="12" fill="#d9a066" stroke="#4e342e" stroke-width="5"/>
                            <path d="M164 72 Q214 70 208 110 Q202 146 156 144" fill="none" stroke="#4e342e" stroke-width="12" stroke-linecap="round"/>
                            <path d="M30 42 H170 L160 160 Q157 176 142 176 H58 Q43 176 40 160 Z" fill="#fff"/>
                            <g clip-path="url(#s27-cup-clip)">
                                <g id="s27-liquid" transform="translate(0 132)">
                                    <g class="s27-wave">
                                        <path d="M0 44 q15 -9 30 0 t30 0 t30 0 t30 0 t30 0 t30 0 t30 0 t30 0 t30 0 t30 0 V200 H0 Z" fill="#8b6449"/>
                                    </g>
                                    <rect x="0" y="50" width="240" height="160" fill="#6f4e37"/>
                                </g>
                            </g>
                            <path d="M30 42 H170 L160 160 Q157 176 142 176 H58 Q43 176 40 160 Z" fill="none" stroke="#4e342e" stroke-width="6" stroke-linejoin="round"/>
                        </svg>
                        <span class="s27-cup__pct"><span id="s27-pct">0</span>%</span>
                    </button>
                    <span class="s27-cup__hint"><?php esc_html_e('Toca la taza', 'refugios'); ?></span>
                </div>

                <div>
                    <div class="s27-shelf" id="s27-shelf" role="img" aria-label="<?php echo esc_attr(sprintf(_n('%d aporte en la repisa', '%d aportes en la repisa', $s27_stats['aportes'], 'refugios'), $s27_stats['aportes'])); ?>">
                        <?php
                        $s27_colors = ['var(--color-amber)', 'var(--s27-terra)', 'var(--s27-green)', 'var(--s27-blue)', 'var(--s27-yellow)', 'var(--color-brown)', 'var(--s27-coffee)'];
                        $s27_heights = [78, 92, 70, 86, 100, 74, 88, 66, 95, 80, 72, 90];
                        for ($i = 0; $i < $s27_spines; $i++) {
                            printf(
                                '<span class="s27-spine" style="--h:%d%%;--c:%s"></span>',
                                $s27_heights[$i % count($s27_heights)],
                                $s27_colors[($i * 3) % count($s27_colors)]
                            );
                        }
                        ?>
                    </div>
                    <div class="s27-stats">
                        <span class="s27-big" id="s27-count">0</span>
                        <p>
                            <?php
                            echo esc_html(_n('persona ya se sumó al sueño. ¿Te pones la camiseta?', 'personas ya se sumaron al sueño. ¿Te pones la camiseta?', $s27_stats['aportes'], 'refugios'));
                            ?>
                        </p>
                    </div>
                    <?php if (!$s27_stats['started']): ?>
                        <p class="s27-soon"><i class="fa-regular fa-calendar" aria-hidden="true"></i><?php esc_html_e('La taza empieza a llenarse el 1 de diciembre', 'refugios'); ?></p>
                    <?php endif; ?>
                    <a class="btn btn-dark" id="s27-add" href="#s27-aporta"><i class="fa-solid fa-plus" aria-hidden="true"></i><?php esc_html_e('Poner mi libro en la repisa', 'refugios'); ?></a>
                </div>
            </div>
        </div>
    </section>

    <!-- 03 · Etapas -->
    <section class="section-pad" id="s27-etapas">
        <div class="container">
            <p class="section-label"><?php esc_html_e('Paso a paso', 'refugios'); ?></p>
            <h2 class="s27-sec-title"><?php esc_html_e('Las etapas del proyecto', 'refugios'); ?></h2>
            <ol class="s27-steps">
                <?php foreach ($s27_etapas as $n => $e):
                    $state = $n < $s27_etapa ? 'done' : ($n === $s27_etapa ? 'now' : 'next');
                    $label = ['done' => __('Listo', 'refugios'), 'now' => __('En curso', 'refugios'), 'next' => __('Por venir', 'refugios')][$state];
                    ?>
                    <li class="s27-step is-<?php echo esc_attr($state); ?>"<?php echo $state === 'now' ? ' aria-current="step"' : ''; ?>>
                        <div class="s27-step__top">
                            <span class="s27-step__num"><?php echo $state === 'done' ? '<i class="fa-solid fa-check" aria-hidden="true"></i>' : (int) $n; ?></span>
                            <span class="s27-step__state"><?php echo esc_html($label); ?></span>
                        </div>
                        <h3><i class="fa-solid <?php echo esc_attr($e['icon']); ?>" aria-hidden="true"></i><?php echo esc_html($e['title']); ?></h3>
                        <p><?php echo esc_html($e['text']); ?></p>
                    </li>
                <?php endforeach; ?>
            </ol>
        </div>
    </section>

    <!-- 04 · El proyecto -->
    <section class="section-pad" id="s27-proyecto" style="padding-top:0">
        <div class="container">
            <p class="section-label"><?php esc_html_e('Así lo imaginamos', 'refugios'); ?></p>
            <h2 class="s27-sec-title"><?php esc_html_e('Más estético, más funcional, igual de Refugio', 'refugios'); ?></h2>
            <div class="s27-gallery">
                <?php foreach ($s27_galeria as $g): ?>
                    <figure class="s27-shot">
                        <button type="button" data-s27-zoom="<?php echo esc_url($s27_dir . '/' . $g['img']); ?>" aria-label="<?php echo esc_attr(sprintf(__('Ampliar: %s', 'refugios'), $g['title'])); ?>">
                            <img src="<?php echo esc_url($s27_dir . '/' . $g['img']); ?>" width="1400" height="1188" loading="lazy" decoding="async" alt="<?php echo esc_attr($g['title'] . '. ' . $g['text']); ?>">
                        </button>
                        <figcaption><b><?php echo esc_html($g['title']); ?></b><?php echo esc_html($g['text']); ?></figcaption>
                    </figure>
                <?php endforeach; ?>
            </div>
            <p class="s27-disclaimer"><i class="fa-solid fa-pencil" aria-hidden="true"></i>
                <span><?php esc_html_e('Ojo: este es el render inicial, no el diseño definitivo. Puede cambiar según los permisos, las medidas reales y las cotizaciones. Estaremos subiendo aquí el diseño real apenas lo aprobemos y tengamos los permisos. Lo que no cambia es la intención: que te sientas en casa.', 'refugios'); ?></span>
            </p>
        </div>
    </section>

    <dialog class="s27-lightbox" id="s27-lightbox" aria-label="<?php esc_attr_e('Imagen ampliada', 'refugios'); ?>">
        <img src="" alt="">
        <button type="button" class="s27-lightbox__close" aria-label="<?php esc_attr_e('Cerrar', 'refugios'); ?>"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
    </dialog>

    <!-- 05 · Cómo ayudar -->
    <section class="section-pad" id="s27-ayuda" style="padding-top:0">
        <div class="container">
            <p class="section-label"><?php esc_html_e('¿Cómo puedes ayudar?', 'refugios'); ?></p>
            <h2 class="s27-sec-title"><?php esc_html_e('Hay muchas formas de sumarte, y casi todas son gratis', 'refugios'); ?></h2>
            <ul class="s27-help" role="list">
                <li><a href="<?php echo esc_url($s27_shop); ?>">
                    <i class="fa-solid fa-book-open-reader" aria-hidden="true"></i>
                    <b><?php esc_html_e('Comprando en Refugios', 'refugios'); ?></b>
                    <span><?php esc_html_e('Un libro, un café, un regalo. Cada compra en la librería o en la web empuja el sueño.', 'refugios'); ?></span>
                    <em><?php esc_html_e('Ir a la tienda →', 'refugios'); ?></em>
                </a></li>
                <li><a href="https://wa.me/?text=<?php echo esc_attr($s27_wa_text); ?>" target="_blank" rel="noopener">
                    <i class="fa-solid fa-comments" aria-hidden="true"></i>
                    <b><?php esc_html_e('Recomendando Refugios', 'refugios'); ?></b>
                    <span><?php esc_html_e('Cuéntale a esa persona que ama leer (o que debería). El voz a voz es nuestro mejor aliado.', 'refugios'); ?></span>
                    <em><?php esc_html_e('Enviar por WhatsApp →', 'refugios'); ?></em>
                </a></li>
                <li><a href="<?php echo esc_url($s27_cfg['instagram_post']); ?>" target="_blank" rel="noopener">
                    <i class="fa-brands fa-instagram" aria-hidden="true"></i>
                    <b><?php esc_html_e('Compartiendo nuestros post', 'refugios'); ?></b>
                    <span><?php esc_html_e('Dale like, guárdalo y compártelo en tus historias. El algoritmo también lee.', 'refugios'); ?></span>
                    <em><?php esc_html_e('Ver la publicación →', 'refugios'); ?></em>
                </a></li>
                <li><a href="<?php echo esc_url($s27_reviews); ?>" target="_blank" rel="noopener">
                    <i class="fa-solid fa-star" aria-hidden="true"></i>
                    <b><?php esc_html_e('Dejando buenas reseñas', 'refugios'); ?></b>
                    <span><?php esc_html_e('Unas palabras en Google ayudan a que más lectores nos encuentren.', 'refugios'); ?></span>
                    <em><?php esc_html_e('Escribir reseña →', 'refugios'); ?></em>
                </a></li>
                <li><a href="#s27-aporta">
                    <i class="fa-solid fa-qrcode" aria-hidden="true"></i>
                    <b><?php esc_html_e('Donando', 'refugios'); ?></b>
                    <span><?php esc_html_e('Con el QR de Bancolombia o la llave Bre-B, desde la app de tu banco. Cualquier monto suma.', 'refugios'); ?></span>
                    <em><?php esc_html_e('Ver el QR →', 'refugios'); ?></em>
                </a></li>
            </ul>
        </div>
    </section>

    <!-- 06 · Aporta -->
    <section class="section-pad" id="s27-aporta" style="padding-top:0">
        <div class="container">
            <p class="section-label"><?php esc_html_e('Donaciones', 'refugios'); ?></p>
            <h2 class="s27-sec-title"><?php esc_html_e('Dona y te invitamos a la inauguración', 'refugios'); ?></h2>
            <div class="s27-give">
                <div class="s27-qr">
                    <h3><?php esc_html_e('Paga aquí', 'refugios'); ?></h3>
                    <p><?php esc_html_e('Fácil y al instante desde la app de tu banco.', 'refugios'); ?></p>
                    <img src="<?php echo esc_url($s27_dir . '/qr-breb.png'); ?>" width="666" height="666" loading="lazy" alt="<?php echo esc_attr(sprintf(__('Código QR Bre-B de Bancolombia para donar a Refugios. Llave %s.', 'refugios'), $s27_llave)); ?>">
                    <div class="s27-key">
                        <span><?php esc_html_e('Llave:', 'refugios'); ?> <strong id="s27-llave"><?php echo esc_html($s27_llave); ?></strong></span>
                        <button type="button" id="s27-copy" data-copy="<?php echo esc_attr($s27_llave); ?>"><?php esc_html_e('Copiar', 'refugios'); ?></button>
                    </div>
                    <div class="s27-qr__links">
                        <a href="<?php echo esc_url($s27_dir . '/qr-breb.png'); ?>" download="refugios-qr-breb.png"><i class="fa-solid fa-download" aria-hidden="true"></i> <?php esc_html_e('Descargar QR', 'refugios'); ?></a>
                    </div>
                    <small><?php esc_html_e('¿Estás en el celular? Descarga el QR y súbelo en la app de tu banco, o copia la llave Bre-B. Bre-B · Bancolombia.', 'refugios'); ?></small>
                </div>

                <form class="s27-form" id="s27-form" method="post" enctype="multipart/form-data" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                    <h3><?php esc_html_e('¿Ya donaste? Cuéntanos', 'refugios'); ?></h3>
                    <p><?php esc_html_e('Sube el comprobante y déjanos tu correo y celular. Así te contamos cómo va todo y te enviamos la invitación el día de la inauguración.', 'refugios'); ?></p>

                    <?php if ($s27_msg): ?>
                        <div class="s27-alert is-<?php echo esc_attr($s27_msg[0]); ?>" role="<?php echo $s27_msg[0] === 'ok' ? 'status' : 'alert'; ?>">
                            <i class="fa-solid <?php echo $s27_msg[0] === 'ok' ? 'fa-circle-check' : 'fa-circle-exclamation'; ?>" aria-hidden="true"></i>
                            <span><?php echo esc_html($s27_msg[1]); ?></span>
                        </div>
                    <?php endif; ?>

                    <input type="hidden" name="action" value="refugios_s27_aporte">
                    <input type="hidden" name="s27_t" id="s27-t" value="<?php echo (int) time(); ?>">
                    <div class="s27-hp" aria-hidden="true"><label>Web <input type="text" name="s27_web" tabindex="-1" autocomplete="off"></label></div>

                    <div class="s27-fields">
                        <div class="s27-field s27-field--full">
                            <label for="s27-nombre"><?php esc_html_e('Nombre', 'refugios'); ?></label>
                            <input type="text" id="s27-nombre" name="s27_nombre" maxlength="80" autocomplete="name" required>
                        </div>
                        <div class="s27-field">
                            <label for="s27-correo"><?php esc_html_e('Correo', 'refugios'); ?></label>
                            <input type="email" id="s27-correo" name="s27_correo" autocomplete="email" required>
                        </div>
                        <div class="s27-field">
                            <label for="s27-celular"><?php esc_html_e('Celular', 'refugios'); ?></label>
                            <input type="tel" id="s27-celular" name="s27_celular" inputmode="tel" autocomplete="tel" pattern="[0-9+ ]{7,20}" placeholder="300 123 4567" required>
                        </div>
                        <div class="s27-field s27-field--full">
                            <span class="s27-field__label" style="font-family:var(--font-sans);font-size:0.72rem;font-weight:800;letter-spacing:0.1em;text-transform:uppercase;color:var(--color-brown)"><?php esc_html_e('Comprobante de pago', 'refugios'); ?></span>
                            <label class="s27-file" id="s27-file">
                                <i class="fa-solid fa-receipt" aria-hidden="true"></i>
                                <span id="s27-file-name"><?php esc_html_e('Toca para subir la captura o el PDF (máx. 8 MB)', 'refugios'); ?></span>
                                <input type="file" name="s27_comprobante" accept="image/jpeg,image/png,image/webp,image/heic,.heic,application/pdf" required>
                            </label>
                        </div>
                        <div class="s27-field s27-field--full">
                            <label class="s27-check" style="text-transform:none;letter-spacing:0;font-weight:400;font-family:var(--font-body);font-size:0.88rem">
                                <input type="checkbox" name="s27_autoriza" value="1" required>
                                <span><?php
                                printf(
                                    /* translators: %s: enlace a la política de privacidad */
                                    esc_html__('Autorizo a Refugios a guardar mis datos para verificar el aporte y escribirme sobre el proyecto y la inauguración, según la %s.', 'refugios'),
                                    '<a href="' . esc_url(get_permalink(REFUGIOS_LEGAL_PAGE_ID) ?: home_url('/terminos-y-condiciones/')) . '" target="_blank" rel="noopener">' . esc_html__('política de tratamiento de datos', 'refugios') . '</a>'
                                );
                                ?></span>
                            </label>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary" id="s27-submit"><i class="fa-solid fa-paper-plane" aria-hidden="true"></i><?php esc_html_e('Enviar comprobante', 'refugios'); ?></button>
                </form>
            </div>
        </div>
    </section>

    <!-- 07 · Cierre -->
    <section class="section-pad s27-end" style="padding-top:0">
        <div class="container">
            <h2><?php esc_html_e('Nos vemos en enero, con café nuevo y libros de frente.', 'refugios'); ?></h2>
            <p><?php esc_html_e('Gracias por hacer parte de esta historia. Iremos contando cada avance en Instagram.', 'refugios'); ?></p>
            <a class="btn btn-secondary" href="https://www.instagram.com/refugios.co/" target="_blank" rel="noopener"><i class="fa-brands fa-instagram" aria-hidden="true"></i>@refugios.co</a>
        </div>
    </section>

</main>

<script data-no-optimize="1">
(function () {
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    /* Contador: taza + repisa se llenan al entrar en pantalla. */
    var meter = document.getElementById('s27-meter');
    if (meter) {
        var pct = parseFloat(meter.dataset.pct) || 0;
        var total = parseInt(meter.dataset.aportes, 10) || 0;
        var spines = meter.querySelectorAll('.s27-spine');
        var shelf = parseFloat(meter.dataset.shelf);
        if (isNaN(shelf)) shelf = pct;
        var on = Math.min(spines.length, Math.round(shelf / 100 * spines.length));
        if (total > 0 && on === 0) on = 1;
        var liquid = document.getElementById('s27-liquid');
        var pctEl = document.getElementById('s27-pct');
        var countEl = document.getElementById('s27-count');
        var EMPTY = 132, FULL = 2; // traslado del café: vacío → lleno

        var setLevel = function (p) {
            liquid.setAttribute('transform', 'translate(0 ' + (EMPTY - (EMPTY - FULL) * p / 100).toFixed(1) + ')');
        };
        var run = function () {
            meter.classList.add('is-live');
            for (var i = 0; i < on; i++) {
                spines[i].style.setProperty('--d', (reduce ? 0 : i * 0.06) + 's');
                spines[i].classList.add('is-on');
            }
            if (reduce) {
                setLevel(pct); pctEl.textContent = Math.round(pct); countEl.textContent = total;
                return;
            }
            var t0 = null, dur = 1800;
            var step = function (ts) {
                if (!t0) t0 = ts;
                var k = Math.min(1, (ts - t0) / dur), e = 1 - Math.pow(1 - k, 3);
                setLevel(pct * e);
                pctEl.textContent = Math.round(pct * e);
                countEl.textContent = Math.round(total * e);
                if (k < 1) requestAnimationFrame(step);
            };
            requestAnimationFrame(step);
        };
        for (var i = 0; i < on; i++) spines[i].classList.add('is-on');
        if ('IntersectionObserver' in window) {
            var io = new IntersectionObserver(function (entries) {
                if (entries[0].isIntersecting) { io.disconnect(); run(); }
            }, { threshold: 0.35 });
            io.observe(meter);
        } else { run(); }

        /* Tocar la taza: vapor rápido y un sorbo de ánimo. */
        var cup = document.getElementById('s27-cup');
        var hint = meter.querySelector('.s27-cup__hint');
        var lines = <?php echo wp_json_encode([
            __('¡Huele a café recién hecho!', 'refugios'),
            __('Falta poquito… o bastante. Pero vamos.', 'refugios'),
            __('Un sorbo más y llegamos a enero.', 'refugios'),
            __('Esta taza la llenamos entre todos.', 'refugios'),
        ]); ?>;
        var n = 0;
        cup.addEventListener('click', function () {
            cup.classList.add('is-puff');
            hint.textContent = lines[n++ % lines.length];
            setTimeout(function () { cup.classList.remove('is-puff'); }, 1600);
        });

        /* "Poner mi libro": muestra dónde iría el tuyo y baja al QR. */
        var add = document.getElementById('s27-add');
        add.addEventListener('click', function () {
            var next = spines[on];
            if (next && !next.classList.contains('is-ghost')) next.classList.add('is-ghost');
        });
    }

    /* Galería ampliada. */
    var dlg = document.getElementById('s27-lightbox');
    if (dlg && typeof dlg.showModal === 'function') {
        var img = dlg.querySelector('img');
        document.querySelectorAll('[data-s27-zoom]').forEach(function (b) {
            b.addEventListener('click', function () {
                img.src = b.dataset.s27Zoom;
                img.alt = b.querySelector('img').alt;
                dlg.showModal();
            });
        });
        dlg.querySelector('.s27-lightbox__close').addEventListener('click', function () { dlg.close(); });
        dlg.addEventListener('click', function (e) { if (e.target === dlg) dlg.close(); });
    } else {
        document.querySelectorAll('[data-s27-zoom]').forEach(function (b) {
            b.addEventListener('click', function () { window.open(b.dataset.s27Zoom, '_blank'); });
        });
    }

    /* Copiar llave Bre-B. */
    var copy = document.getElementById('s27-copy');
    if (copy) {
        copy.addEventListener('click', function () {
            var txt = copy.dataset.copy, done = function () {
                copy.textContent = '¡Copiada!';
                setTimeout(function () { copy.textContent = 'Copiar'; }, 1800);
            };
            if (navigator.clipboard) { navigator.clipboard.writeText(txt).then(done, done); }
            else {
                var r = document.createRange(); r.selectNodeContents(document.getElementById('s27-llave'));
                var s = getSelection(); s.removeAllRanges(); s.addRange(r); document.execCommand('copy'); done();
            }
        });
    }

    /* Formulario: nombre del archivo y un solo envío. */
    var form = document.getElementById('s27-form');
    if (form) {
        var file = form.querySelector('input[type=file]');
        var box = document.getElementById('s27-file');
        file.addEventListener('change', function () {
            var f = file.files[0];
            document.getElementById('s27-file-name').textContent = f ? f.name : 'Toca para subir la captura o el PDF (máx. 8 MB)';
            box.classList.toggle('has-file', !!f);
            if (f && f.size > 8 * 1024 * 1024) {
                alert('El comprobante pesa más de 8 MB. Prueba con una captura de pantalla.');
                file.value = ''; box.classList.remove('has-file');
            }
        });
        form.addEventListener('submit', function () {
            var b = document.getElementById('s27-submit');
            b.disabled = true; b.lastChild.textContent = 'Enviando…';
        });
    }
})();
</script>

<?php get_footer(); ?>
