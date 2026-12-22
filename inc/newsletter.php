<?php
/**
 * Newsletter "La Pausa Semanal": guarda el correo en MailPoet.
 *
 * Un solo manejador para el formulario del inicio y el del blog. main.js lo
 * envía con ajax=1 y recibe JSON; si el JS aún no cargó (LiteSpeed lo
 * retrasa), el navegador envía el formulario normal y vuelve al inicio con
 * ?suscripcion=...
 *
 * Sin nonce a propósito: las páginas van en caché y un nonce vencido
 * rechazaría a lectores reales. Protegen el campo trampa, el límite por IP
 * y la confirmación por correo de MailPoet.
 */

if (!defined('ABSPATH')) {
    exit;
}

const REFUGIOS_NEWSLETTER_LISTA = 3; // "Lista de correos del boletín" en MailPoet
const REFUGIOS_NEWSLETTER_LIMITE = 20; // intentos por IP y hora (amplio: hay redes que comparten IP)

/** Mensajes por código de resultado. */
function refugios_newsletter_mensaje($code)
{
    $mensajes = [
        'ok' => __('¡Ya casi! Si aún no estabas en la lista, te enviamos un correo: ábrelo y confirma tu suscripción. Revisa también el spam.', 'refugios'),
        'correo' => __('Ese correo no parece válido. Revísalo e intenta de nuevo.', 'refugios'),
        'limite' => __('Demasiados intentos. Prueba más tarde.', 'refugios'),
        'error' => __('No pudimos completar tu suscripción ahora. Intenta de nuevo más tarde.', 'refugios'),
    ];
    return $mensajes[$code] ?? '';
}

/** Inscribe el correo en MailPoet. Devuelve 'ok' o 'error'. */
function refugios_newsletter_inscribir($correo)
{
    if (!class_exists('\MailPoet\API\API')) {
        return 'error';
    }

    $opciones = ['send_confirmation_email' => true, 'schedule_welcome_email' => true];
    try {
        $mp = \MailPoet\API\API::MP('v1');
        try {
            $mp->addSubscriber(['email' => $correo], [REFUGIOS_NEWSLETTER_LISTA], $opciones);
        } catch (\Exception $e) {
            if ((int) $e->getCode() !== 12) { // 12 = SUBSCRIBER_EXISTS
                throw $e;
            }
            // Ya existe (cliente, por ejemplo): solo falta sumarlo a la lista.
            $mp->subscribeToLists($correo, [REFUGIOS_NEWSLETTER_LISTA], $opciones);
        }
    } catch (\Throwable $e) {
        if ((int) $e->getCode() === 17) { // 17 = inscrito; solo falló la bienvenida
            return 'ok';
        }
        error_log('Refugios newsletter: MailPoet falló, código ' . $e->getCode());
        return 'error';
    }
    return 'ok';
}

/** Valida el envío y devuelve el código de resultado. */
function refugios_newsletter_procesar()
{
    // Campo trampa: las personas no lo ven; los bots lo llenan.
    if (!empty($_POST['sitio'])) {
        return 'ok';
    }

    $correo = $_POST['email'] ?? '';
    $correo = is_string($correo) ? sanitize_email(wp_unslash($correo)) : '';
    if (!is_email($correo)) {
        return 'correo';
    }

    $clave = 'refugios_nl_' . md5(sanitize_text_field($_SERVER['REMOTE_ADDR'] ?? ''));
    $usos = (int) get_transient($clave);
    if ($usos >= REFUGIOS_NEWSLETTER_LIMITE) {
        return 'limite';
    }
    set_transient($clave, $usos + 1, HOUR_IN_SECONDS);

    return refugios_newsletter_inscribir($correo);
}

function refugios_newsletter_handle()
{
    $code = refugios_newsletter_procesar();

    if (!empty($_POST['ajax'])) {
        wp_send_json(['ok' => $code === 'ok', 'mensaje' => refugios_newsletter_mensaje($code)]);
    }
    wp_safe_redirect(add_query_arg('suscripcion', $code, home_url('/')) . '#newsletter-cta', 303);
    exit;
}
add_action('admin_post_refugios_newsletter', 'refugios_newsletter_handle');
add_action('admin_post_nopriv_refugios_newsletter', 'refugios_newsletter_handle');

/** Campos ocultos comunes a los dos formularios. */
function refugios_newsletter_campos()
{
    ?>
    <input type="hidden" name="action" value="refugios_newsletter">
    <input type="text" name="sitio" value="" tabindex="-1" autocomplete="off" aria-hidden="true" style="position:absolute;left:-9999px;width:1px;height:1px;">
    <?php
}

/** Autorización de datos y, si se envió sin JS, el resultado. */
function refugios_newsletter_nota()
{
    $legal = defined('REFUGIOS_LEGAL_PAGE_ID') ? get_permalink(REFUGIOS_LEGAL_PAGE_ID) : '';
    ?>
    <p style="font-family:var(--font-body); font-size:0.75rem; color:rgba(245,233,226,0.7); margin-top:0.75rem;">
        <?php
        printf(
            /* translators: %s: enlace a la política de tratamiento de datos */
            esc_html__('Al suscribirte autorizas a Refugios a escribirte, según la %s.', 'refugios'),
            '<a href="' . esc_url($legal ?: home_url('/terminos-y-condiciones/')) . '" style="color:inherit; text-decoration:underline;">' . esc_html__('política de tratamiento de datos', 'refugios') . '</a>'
        );
        ?>
    </p>
    <?php
    $code = isset($_GET['suscripcion']) && is_string($_GET['suscripcion']) ? sanitize_key($_GET['suscripcion']) : '';
    $mensaje = refugios_newsletter_mensaje($code);
    if ($mensaje !== '') {
        echo '<p role="status" style="font-family:var(--font-sans); font-size:0.875rem; color:var(--color-amber); margin-top:0.75rem; padding:0.75rem; border:2px solid var(--color-amber);">' . esc_html($mensaje) . '</p>';
    }
}
