<?php
/**
 * MailPoet con la marca de Refugios: el correo de confirmación, los textos
 * que MailPoet aún no trae en español y su página (single-mailpoet_page.php).
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Correo "Confirma tu suscripción". Solo el de confirmación lleva
 * [activation_link]; MailPoet cambia ese texto por el enlace después de este
 * filtro. Los boletines pasan sin tocarse.
 *
 * Ojo: el cuerpo que se edita en MailPoet para este correo ya no se usa; se
 * edita aquí. El asunto sí se sigue tomando de MailPoet.
 */
function refugios_mp_correo_confirmacion($html)
{
    if (!is_string($html) || strpos($html, '[activation_link]') === false) {
        return $html;
    }
    ob_start();
    ?>
<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Confirma tu suscripción</title></head>
<body style="margin:0;padding:0;background:#f5e9e2">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f5e9e2">
<tr><td align="center" style="padding:24px 12px">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#fffaf6;border:3px solid #4e342e">
    <tr><td style="background:#4e342e;padding:20px 28px">
      <a href="https://refugios.co/" style="font:700 26px/1 Georgia,'Times New Roman',serif;color:#f5e9e2;text-decoration:none">Refugios</a>
      <div style="padding-top:8px;font:700 11px/1.3 Arial,sans-serif;letter-spacing:2px;text-transform:uppercase;color:#d9a066">Libros y café</div>
    </td></tr>
    <tr><td style="padding:32px 28px 8px">
      <h1 style="margin:0 0 18px;font:700 28px/1.2 Georgia,'Times New Roman',serif;color:#4e342e">Falta un paso: confirma tu suscripción</h1>
      <div style="font:16px/1.65 Arial,Helvetica,sans-serif;color:#4e342e">
        <p style="margin:0 0 16px">Hola:</p>
        <p style="margin:0">Dejaste tu correo en Refugios para recibir nuestras recomendaciones de libros y las historias detrás de cada taza. Confírmalo con este botón y te escribimos.</p>
      </div>
    </td></tr>
    <tr><td style="padding:24px 28px 28px">
      <table role="presentation" cellpadding="0" cellspacing="0"><tr><td style="background:#d9a066;border:2px solid #4e342e">
        <a href="[activation_link]" target="_blank" style="display:inline-block;padding:16px 24px;font:700 13px/1.2 Arial,sans-serif;letter-spacing:1.5px;text-transform:uppercase;color:#4e342e;text-decoration:none">Confirmar mi suscripción</a>
      </td></tr></table>
      <p style="margin:24px 0 0;font:14px/1.6 Arial,sans-serif;color:#6d4c41">¿No fuiste tú? Ignora este mensaje y no te suscribiremos.</p>
    </td></tr>
    <tr><td style="background:#f5e9e2;border-top:2px solid #4e342e;padding:18px 28px;font:12px/1.6 Arial,sans-serif;color:#6d4c41">
      Refugios Libros y Café · Itagüí<br>
      <a href="https://refugios.co/" style="color:#4e342e">refugios.co</a> · <a href="https://www.instagram.com/refugios.co/" style="color:#4e342e">@refugios.co</a>
    </td></tr>
  </table>
</td></tr>
</table>
</body></html>
    <?php
    return trim((string) ob_get_clean());
}
add_filter('mailpoet_rendering_post_process', 'refugios_mp_correo_confirmacion', 20);

/**
 * Textos públicos de MailPoet que siguen en inglés. Solo se usan si MailPoet
 * no trae traducción: cuando la agregue, gana la suya.
 */
function refugios_mp_traducir($traduccion, $texto)
{
    static $es = [
        'You have subscribed to %s' => '¡Listo! Tu suscripción a %s quedó confirmada',
        'You are now subscribed!' => '¡Listo! Tu suscripción quedó confirmada',
        "Hmmm... we don't have a record of you." => 'No encontramos tu correo en la lista',
        "Your email address doesn't appear in our lists anymore. Sign up again or contact us if this appears to be a mistake." => 'Tu correo ya no está en nuestra lista. Suscríbete de nuevo o escríbenos si crees que es un error.',
        'You are about to unsubscribe this email address:' => 'Vas a cancelar la suscripción de este correo:',
        'Simply click on this link to stop receiving emails from us.' => 'Usa este enlace para dejar de recibir nuestros correos.',
        'Yes, unsubscribe me' => 'Sí, cancelar mi suscripción',
        'Need to change your email address? Unsubscribe using the form below, then simply sign up again.' => '¿Quieres cambiar tu correo? Cancela la suscripción en este formulario y suscríbete de nuevo con el otro.',
        '[link]Edit your profile[/link] to update your email.' => '[link]Edita tu perfil[/link] para cambiar tu correo.',
        '[link]Log in to your account[/link] to update your email.' => '[link]Entra a tu cuenta[/link] para cambiar tu correo.',
        'Your preferences have been saved.' => 'Guardamos tus preferencias.',
        'We could not save your subscription settings. Please review the form and try again.' => 'No pudimos guardar los cambios. Revisa el formulario e intenta de nuevo.',
        'Thank you for letting us know!' => '¡Gracias por avisarnos!',
        'We appreciate your continued interest in our updates. Expect to hear from us again soon!' => 'Nos alegra que sigas con nosotros. Pronto te volvemos a escribir.',
        'Opt out of email activity tracking' => 'Desactivar el seguimiento de los correos',
        'You have opted out of email activity tracking.' => 'Desactivaste el seguimiento de los correos',
        'If you confirm, tracking of email opens and link clicks will stop. This is separate from unsubscribing: you will keep receiving emails.' => 'Si confirmas, dejaremos de registrar si abres los correos y qué enlaces usas. Tu suscripción no cambia: seguirás recibiéndolos.',
        'Tracking of email opens and link clicks is now off. You will keep receiving emails as usual.' => 'Ya no registramos si abres los correos ni qué enlaces usas. Los seguirás recibiendo como siempre.',
        'Stop tracking my activity' => 'Desactivar el seguimiento',
    ];
    return $traduccion === $texto ? ($es[$texto] ?? $traduccion) : $traduccion;
}
add_filter('gettext_mailpoet', 'refugios_mp_traducir', 10, 2);
add_filter('gettext_with_context_mailpoet', 'refugios_mp_traducir', 10, 2);

/** Título de pestaña de la página de MailPoet (antes "Página de MailPoet"). */
function refugios_mp_titulo($titulo)
{
    return is_singular('mailpoet_page') ? __('Tu suscripción', 'refugios') . ' - Refugios' : $titulo;
}
add_filter('rank_math/frontend/title', 'refugios_mp_titulo', 99);

/** Es una página personal: que Google no la indexe. */
function refugios_mp_robots($robots)
{
    return is_singular('mailpoet_page') ? ['index' => 'noindex', 'follow' => 'nofollow'] : $robots;
}
add_filter('rank_math/frontend/robots', 'refugios_mp_robots', 99);
