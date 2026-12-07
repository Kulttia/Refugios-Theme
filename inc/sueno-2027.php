<?php
/**
 * Refugios — Sueño 2027 (/2027/)
 *
 * Página de la remodelación del local: historia, etapas, render inicial,
 * formas de ayudar y QR Bre-B. Quien dona deja nombre, correo, celular
 * y comprobante; queda como "aporte" por verificar en WP admin
 * (Sueño 2027) y llega un correo a Refugios. Al verificarlo, suma al
 * contador de café y libros de la página.
 *
 * Los comprobantes NO van a la mediateca (pública): se guardan en
 * uploads/refugios-2027-privado/ con acceso web denegado y solo se
 * descargan desde el admin.
 *
 * Ajustes en sueno-2027-config.json.
 */

if (!defined('ABSPATH')) {
    exit;
}

/* ---------- Configuración ---------- */

function refugios_s27_config()
{
    static $cfg = null;
    if ($cfg !== null) {
        return $cfg;
    }
    $cfg = [
        'etapa_actual'    => 1,
        'inicio_contador' => '2026-12-01',
        'meta_aportes'    => 200,
        'aportes_extra'   => 0,
        'correo_aviso'    => '',
        'correo_remitente' => 'administracion@refugios.co',
        'llave_breb'      => '0030520639',
        'instagram_post'  => 'https://www.instagram.com/refugios.co/',
        'meta_url'        => '',
    ];
    $file = get_template_directory() . '/sueno-2027-config.json';
    if (is_readable($file)) {
        $raw = json_decode((string) file_get_contents($file), true);
        if (is_array($raw)) {
            $cfg = array_merge($cfg, array_intersect_key($raw, $cfg));
        }
    }
    $cfg['etapa_actual'] = max(1, min(6, (int) $cfg['etapa_actual']));
    $cfg['meta_aportes'] = max(1, (int) $cfg['meta_aportes']);
    $cfg['aportes_extra'] = max(0, (int) $cfg['aportes_extra']);
    return $cfg;
}

/* ---------- Ruta /2027/ sin página en el admin ---------- */

function refugios_s27_rewrite()
{
    add_rewrite_rule('^2027/?$', 'index.php?refugios_s27=1', 'top');
}
add_action('init', 'refugios_s27_rewrite');

function refugios_s27_flush_once()
{
    $ver = 's27-1';
    if (get_option('refugios_s27_rewrite') !== $ver) {
        flush_rewrite_rules(false);
        update_option('refugios_s27_rewrite', $ver, false);
    }
}
add_action('wp_loaded', 'refugios_s27_flush_once');

function refugios_s27_query_var($vars)
{
    $vars[] = 'refugios_s27';
    return $vars;
}
add_filter('query_vars', 'refugios_s27_query_var');

function refugios_s27_is_page()
{
    return (bool) get_query_var('refugios_s27');
}

function refugios_s27_template($template)
{
    if (!refugios_s27_is_page()) {
        return $template;
    }
    $tpl = locate_template('page-2027.php');
    if ($tpl) {
        status_header(200);
        // El contador cambia al verificar aportes: caché corta.
        do_action('litespeed_control_set_ttl', 1800);
        if (isset($_GET['aporte'])) {
            do_action('litespeed_control_set_nocache', 'sueno 2027 respuesta formulario');
        }
        return $tpl;
    }
    return $template;
}
add_filter('template_include', 'refugios_s27_template', 50);

/** /2027 no es el archivo del año 2027 del blog. */
function refugios_s27_no_canonical($redirect)
{
    return refugios_s27_is_page() ? false : $redirect;
}
add_filter('redirect_canonical', 'refugios_s27_no_canonical');

function refugios_s27_title($title)
{
    return refugios_s27_is_page() ? __('Sueño 2027: remodelamos Refugios y queremos hacerlo contigo | Refugios', 'refugios') : $title;
}
add_filter('pre_get_document_title', 'refugios_s27_title', 99);
add_filter('rank_math/frontend/title', 'refugios_s27_title', 99);

function refugios_s27_canonical($url)
{
    return refugios_s27_is_page() ? home_url('/2027/') : $url;
}
add_filter('rank_math/frontend/canonical', 'refugios_s27_canonical', 99);

function refugios_s27_description($desc)
{
    return refugios_s27_is_page()
        ? __('En 2027 Refugios Libros y Café estrena local: más estético y funcional. Mira el proyecto, sus etapas y cómo puedes ayudar a que esté listo en enero.', 'refugios')
        : $desc;
}
add_filter('rank_math/frontend/description', 'refugios_s27_description', 99);

function refugios_s27_og_image($img)
{
    return refugios_s27_is_page() ? get_template_directory_uri() . '/assets/2027/local.webp' : $img;
}
add_filter('rank_math/opengraph/facebook/image', 'refugios_s27_og_image', 99);
add_filter('rank_math/opengraph/twitter/image', 'refugios_s27_og_image', 99);

function refugios_s27_body_class($classes)
{
    if (refugios_s27_is_page()) {
        $classes = array_diff($classes, ['home', 'blog', 'archive', 'date']);
        $classes[] = 'page';
        $classes[] = 's27-page-body';
    }
    return $classes;
}
add_filter('body_class', 'refugios_s27_body_class', 20);

/* ---------- Aportes (CPT privado) ---------- */

function refugios_s27_cpt()
{
    register_post_type('refugios_aporte', [
        'labels' => [
            'name'          => __('Sueño 2027', 'refugios'),
            'singular_name' => __('Aporte', 'refugios'),
            'all_items'     => __('Aportes', 'refugios'),
            'edit_item'     => __('Aporte', 'refugios'),
            'search_items'  => __('Buscar aportes', 'refugios'),
            'not_found'     => __('Aún no hay aportes.', 'refugios'),
        ],
        'public'              => false,
        'show_ui'             => true,
        'show_in_menu'        => true,
        'show_in_rest'        => false,
        'exclude_from_search' => true,
        'publicly_queryable'  => false,
        'menu_icon'           => 'dashicons-coffee',
        'menu_position'       => 26,
        'supports'            => ['title'],
        'capability_type'     => 'post',
        'capabilities'        => ['create_posts' => 'do_not_allow'],
        'map_meta_cap'        => true,
    ]);
}
add_action('init', 'refugios_s27_cpt');

/** Carpeta privada de comprobantes (sin acceso web). */
function refugios_s27_private_dir()
{
    $dir = trailingslashit(wp_upload_dir()['basedir']) . 'refugios-2027-privado';
    if (!is_dir($dir)) {
        wp_mkdir_p($dir);
    }
    if (!file_exists($dir . '/.htaccess')) {
        @file_put_contents($dir . '/.htaccess', "Require all denied\nDeny from all\n");
    }
    if (!file_exists($dir . '/index.php')) {
        @file_put_contents($dir . '/index.php', "<?php\n// Silencio.\n");
    }
    return $dir;
}

/** Aportes verificados desde el inicio del contador + los registrados a mano. */
function refugios_s27_stats()
{
    $cfg = refugios_s27_config();
    $started = wp_date('Y-m-d') >= $cfg['inicio_contador'];
    $count = 0;
    if ($started) {
        $cached = get_transient('refugios_s27_count');
        if ($cached === false) {
            $q = new WP_Query([
                'post_type'      => 'refugios_aporte',
                'post_status'    => 'publish',
                'posts_per_page' => 1,
                'fields'         => 'ids',
                'date_query'     => [['after' => $cfg['inicio_contador'] . ' 00:00:00', 'inclusive' => true]],
            ]);
            $cached = (int) $q->found_posts;
            set_transient('refugios_s27_count', $cached, HOUR_IN_SECONDS);
        }
        $count = (int) $cached + $cfg['aportes_extra'];
    }
    $shelf = min(100, round($count / $cfg['meta_aportes'] * 100, 1));
    $meta = $started ? refugios_s27_meta_pct() : null;
    return [
        'started'  => $started,
        'aportes'  => $count,
        'meta'     => $cfg['meta_aportes'],
        // Repisa: personas que aportaron. Taza: % de la meta de la obra (sin
        // montos; lo calcula el sistema interno). Sin ese dato, la taza sigue
        // a la repisa como antes.
        'shelf'    => $shelf,
        'pct'      => $meta === null ? $shelf : $meta,
        'has_meta' => $meta !== null,
    ];
}

/**
 * Porcentaje de la meta de la remodelación (0–100). El sistema interno lo
 * publica sin montos en meta_url; se guarda una hora y, si no responde, se usa
 * el último conocido. null si no hay meta_url configurada.
 */
function refugios_s27_meta_pct()
{
    $url = refugios_s27_config()['meta_url'];
    if (!$url || strpos($url, 'https://') !== 0) {
        return null;
    }
    $cached = get_transient('refugios_s27_meta_pct');
    if ($cached !== false) {
        return (float) $cached;
    }
    $pct = null;
    $res = wp_remote_get($url, ['timeout' => 4]);
    if (!is_wp_error($res) && wp_remote_retrieve_response_code($res) === 200) {
        $body = json_decode(wp_remote_retrieve_body($res), true);
        if (is_array($body) && isset($body['pct']) && is_numeric($body['pct'])) {
            $pct = max(0, min(100, round((float) $body['pct'], 1)));
            update_option('refugios_s27_meta_pct_last', $pct, false);
        }
    }
    if ($pct === null) {
        $last = get_option('refugios_s27_meta_pct_last', null);
        if ($last === null) {
            set_transient('refugios_s27_meta_pct', 0, 10 * MINUTE_IN_SECONDS);
            return 0.0;
        }
        $pct = (float) $last;
        set_transient('refugios_s27_meta_pct', $pct, 10 * MINUTE_IN_SECONDS);
        return $pct;
    }
    set_transient('refugios_s27_meta_pct', $pct, HOUR_IN_SECONDS);
    return $pct;
}

/**
 * Cada hora: refresca el % de la meta y, si cambió, purga /2027/ y el inicio
 * (la página está en caché y si no, el % se quedaría viejo).
 */
function refugios_s27_meta_refresh()
{
    $before = get_option('refugios_s27_meta_pct_last', null);
    delete_transient('refugios_s27_meta_pct');
    $now = refugios_s27_meta_pct();
    if ($now !== null && ($before === null || (float) $before !== (float) $now)) {
        do_action('litespeed_purge_url', home_url('/2027/'));
        do_action('litespeed_purge_url', home_url('/'));
    }
}
add_action('refugios_s27_meta_refresh', 'refugios_s27_meta_refresh');

function refugios_s27_meta_schedule()
{
    if (!wp_next_scheduled('refugios_s27_meta_refresh')) {
        wp_schedule_event(time() + 60, 'hourly', 'refugios_s27_meta_refresh');
    }
}
add_action('init', 'refugios_s27_meta_schedule');

/** Al verificar o quitar un aporte: contador al día y página sin caché vieja. */
function refugios_s27_on_status($new, $old, $post)
{
    if ($post->post_type !== 'refugios_aporte' || $new === $old) {
        return;
    }
    delete_transient('refugios_s27_count');
    do_action('litespeed_purge_url', home_url('/2027/'));
}
add_action('transition_post_status', 'refugios_s27_on_status', 10, 3);

/* ---------- Formulario ---------- */

function refugios_s27_back($code)
{
    wp_safe_redirect(add_query_arg('aporte', $code, home_url('/2027/')) . '#s27-aporta');
    exit;
}

function refugios_s27_handle_form()
{
    // Trampa para bots: campo invisible y envío demasiado rápido.
    if (!empty($_POST['s27_web']) || (time() - (int) ($_POST['s27_t'] ?? 0)) < 4) {
        refugios_s27_back('ok');
    }

    $ip = sanitize_text_field($_SERVER['REMOTE_ADDR'] ?? '');
    $rl_key = 'refugios_s27_rl_' . md5($ip);
    $hits = (int) get_transient($rl_key);
    if ($hits >= 5) {
        refugios_s27_back('limite');
    }

    $nombre = sanitize_text_field(wp_unslash($_POST['s27_nombre'] ?? ''));
    $correo = sanitize_email(wp_unslash($_POST['s27_correo'] ?? ''));
    $celular = preg_replace('/[^0-9+]/', '', (string) wp_unslash($_POST['s27_celular'] ?? ''));

    if ($nombre === '' || mb_strlen($nombre) > 80) {
        refugios_s27_back('nombre');
    }
    if (!is_email($correo)) {
        refugios_s27_back('correo');
    }
    $digits = preg_replace('/\D/', '', $celular);
    if (strlen($digits) < 7 || strlen($digits) > 15) {
        refugios_s27_back('celular');
    }
    if (empty($_POST['s27_autoriza'])) {
        refugios_s27_back('autoriza');
    }

    $f = $_FILES['s27_comprobante'] ?? null;
    if (!$f || !isset($f['error']) || $f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
        refugios_s27_back('archivo');
    }
    if ($f['size'] > 8 * MB_IN_BYTES) {
        refugios_s27_back('peso');
    }
    $allowed = [
        'jpg|jpeg|jpe' => 'image/jpeg',
        'png'          => 'image/png',
        'webp'         => 'image/webp',
        'heic'         => 'image/heic',
        'pdf'          => 'application/pdf',
    ];
    $check = wp_check_filetype_and_ext($f['tmp_name'], $f['name'], $allowed);
    if (empty($check['ext'])) {
        refugios_s27_back('tipo');
    }

    $dir = refugios_s27_private_dir();
    $fname = wp_date('Ymd-His') . '-' . wp_generate_password(16, false) . '.' . $check['ext'];
    if (!@move_uploaded_file($f['tmp_name'], $dir . '/' . $fname)) {
        refugios_s27_back('error');
    }

    $post_id = wp_insert_post([
        'post_type'   => 'refugios_aporte',
        'post_status' => 'pending',
        'post_title'  => $nombre,
    ], true);
    if (is_wp_error($post_id)) {
        @unlink($dir . '/' . $fname);
        refugios_s27_back('error');
    }
    update_post_meta($post_id, '_s27_correo', $correo);
    update_post_meta($post_id, '_s27_celular', $celular);
    update_post_meta($post_id, '_s27_file', $fname);
    set_transient($rl_key, $hits + 1, HOUR_IN_SECONDS);

    // Aviso a Refugios, con el comprobante adjunto.
    $cfg = refugios_s27_config();
    $to = is_email($cfg['correo_aviso']) ? $cfg['correo_aviso'] : get_option('admin_email');
    $from = refugios_s27_from_header();
    $rows = [
        __('Nombre', 'refugios')  => esc_html($nombre),
        __('Correo', 'refugios')  => '<a href="mailto:' . esc_attr($correo) . '" style="color:#4e342e">' . esc_html($correo) . '</a>',
        __('Celular', 'refugios') => esc_html($celular),
        __('Fecha', 'refugios')   => esc_html(wp_date('j \d\e F \d\e Y, g:i a')),
    ];
    $table = '';
    foreach ($rows as $k => $v) {
        $table .= '<tr><td style="padding:10px 14px;border-bottom:1px solid #e6d6cb;font:700 12px/1.4 Arial,sans-serif;letter-spacing:1px;text-transform:uppercase;color:#8a6d63;width:110px">' . esc_html($k) . '</td>'
            . '<td style="padding:10px 14px;border-bottom:1px solid #e6d6cb;font:16px/1.4 Arial,sans-serif;color:#4e342e">' . $v . '</td></tr>';
    }
    wp_mail(
        $to,
        sprintf('Sueño 2027 · nuevo aporte de %s', $nombre),
        refugios_s27_email_html(
            __('Nuevo aporte por verificar', 'refugios'),
            '<p style="margin:0 0 18px">' . esc_html__('Alguien se sumó al Sueño 2027. El comprobante va adjunto.', 'refugios') . '</p>'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:2px solid #4e342e;background:#fff;border-collapse:collapse">' . $table . '</table>'
            . '<p style="margin:18px 0 0">' . esc_html__('Revisa que el pago llegó a la cuenta y márcalo como verificado para que sume al contador.', 'refugios') . '</p>',
            __('Revisar aportes', 'refugios'),
            admin_url('edit.php?post_type=refugios_aporte&post_status=pending'),
            false
        ),
        [$from, 'Content-Type: text/html; charset=UTF-8', 'Reply-To: ' . $nombre . ' <' . $correo . '>'],
        [$dir . '/' . $fname]
    );

    // Gracias a quien dona.
    wp_mail(
        $correo,
        '¡Gracias por sumarte al Sueño 2027 de Refugios!',
        refugios_s27_email_html(
            sprintf(__('¡Gracias, %s!', 'refugios'), $nombre),
            '<p style="margin:0 0 16px">' . esc_html__('Gracias por sumarte al Sueño 2027 de Refugios. Recibimos tu comprobante: lo revisamos y tu aporte se suma a la taza y a la repisa del contador.', 'refugios') . '</p>'
            . '<p style="margin:0 0 16px">' . wp_kses(__('Cuando abramos el local remodelado te escribimos a este correo o a tu celular con <strong>la invitación a la inauguración</strong>. Esperamos que sea en enero.', 'refugios'), ['strong' => []]) . '</p>'
            . '<p style="margin:0">' . esc_html__('Mientras tanto, si nos ayudas a contarlo, llegamos más rápido.', 'refugios') . '</p>'
            . '<p style="margin:24px 0 0;font-style:italic">' . esc_html__('Un abrazo,', 'refugios') . '<br><strong style="font-style:normal">Refugios Libros y Café</strong></p>',
            __('Ver cómo va el sueño', 'refugios'),
            home_url('/2027/'),
            true
        ),
        [$from, 'Content-Type: text/html; charset=UTF-8']
    );

    refugios_s27_back('ok');
}
add_action('admin_post_nopriv_refugios_s27_aporte', 'refugios_s27_handle_form');
add_action('admin_post_refugios_s27_aporte', 'refugios_s27_handle_form');

/* ---------- Admin: columnas, verificar y comprobante ---------- */

function refugios_s27_columns($cols)
{
    return [
        'cb'              => $cols['cb'] ?? '',
        'title'           => __('Nombre', 'refugios'),
        's27_correo'      => __('Correo', 'refugios'),
        's27_celular'     => __('Celular', 'refugios'),
        's27_comprobante' => __('Comprobante', 'refugios'),
        's27_estado'      => __('Estado', 'refugios'),
        'date'            => __('Fecha', 'refugios'),
    ];
}
add_filter('manage_refugios_aporte_posts_columns', 'refugios_s27_columns');

function refugios_s27_file_url($post_id)
{
    return wp_nonce_url(admin_url('admin-post.php?action=refugios_s27_file&id=' . $post_id), 's27_file_' . $post_id);
}

function refugios_s27_column($col, $post_id)
{
    switch ($col) {
        case 's27_correo':
            $c = get_post_meta($post_id, '_s27_correo', true);
            echo $c ? '<a href="mailto:' . esc_attr($c) . '">' . esc_html($c) . '</a>' : '—';
            break;
        case 's27_celular':
            $c = get_post_meta($post_id, '_s27_celular', true);
            $wa = preg_replace('/\D/', '', $c);
            if (strlen($wa) === 10) {
                $wa = '57' . $wa;
            }
            echo $c ? '<a href="https://wa.me/' . esc_attr($wa) . '" target="_blank" rel="noopener">' . esc_html($c) . '</a>' : '—';
            break;
        case 's27_comprobante':
            echo get_post_meta($post_id, '_s27_file', true)
                ? '<a href="' . esc_url(refugios_s27_file_url($post_id)) . '" target="_blank">' . esc_html__('Ver', 'refugios') . '</a>'
                : '—';
            break;
        case 's27_estado':
            echo get_post_status($post_id) === 'publish'
                ? '<strong style="color:#2e7d32">' . esc_html__('Verificado', 'refugios') . '</strong>'
                : '<span style="color:#b26a00">' . esc_html__('Por verificar', 'refugios') . '</span>';
            break;
    }
}
add_action('manage_refugios_aporte_posts_custom_column', 'refugios_s27_column', 10, 2);

function refugios_s27_row_actions($actions, $post)
{
    if ($post->post_type !== 'refugios_aporte' || !current_user_can('edit_post', $post->ID)) {
        return $actions;
    }
    unset($actions['inline hide-if-no-js']);
    if ($post->post_status !== 'publish') {
        $url = wp_nonce_url(admin_url('admin-post.php?action=refugios_s27_verify&id=' . $post->ID), 's27_verify_' . $post->ID);
        $actions = ['s27_verify' => '<a href="' . esc_url($url) . '"><strong>' . esc_html__('Marcar verificado', 'refugios') . '</strong></a>'] + $actions;
    }
    return $actions;
}
add_filter('post_row_actions', 'refugios_s27_row_actions', 10, 2);

function refugios_s27_verify()
{
    $id = (int) ($_GET['id'] ?? 0);
    if (!$id || !current_user_can('edit_post', $id) || !wp_verify_nonce($_GET['_wpnonce'] ?? '', 's27_verify_' . $id)) {
        wp_die(esc_html__('No autorizado.', 'refugios'), 403);
    }
    // Conserva la fecha del aporte (cuenta desde inicio_contador).
    wp_update_post(['ID' => $id, 'post_status' => 'publish']);
    wp_safe_redirect(admin_url('edit.php?post_type=refugios_aporte'));
    exit;
}
add_action('admin_post_refugios_s27_verify', 'refugios_s27_verify');

function refugios_s27_file()
{
    $id = (int) ($_GET['id'] ?? 0);
    if (!$id || !current_user_can('edit_post', $id) || !wp_verify_nonce($_GET['_wpnonce'] ?? '', 's27_file_' . $id)) {
        wp_die(esc_html__('No autorizado.', 'refugios'), 403);
    }
    $fname = basename((string) get_post_meta($id, '_s27_file', true));
    $path = refugios_s27_private_dir() . '/' . $fname;
    if (!$fname || !is_readable($path)) {
        wp_die(esc_html__('Comprobante no encontrado.', 'refugios'), 404);
    }
    $type = wp_check_filetype($path)['type'] ?: 'application/octet-stream';
    nocache_headers();
    header('Content-Type: ' . $type);
    header('Content-Length: ' . filesize($path));
    header('Content-Disposition: inline; filename="' . $fname . '"');
    header('X-Content-Type-Options: nosniff');
    readfile($path);
    exit;
}
add_action('admin_post_refugios_s27_file', 'refugios_s27_file');

/** En la ficha del aporte: datos y comprobante a la vista. */
function refugios_s27_metabox()
{
    add_meta_box('s27_datos', __('Datos del aporte', 'refugios'), function ($post) {
        $correo = get_post_meta($post->ID, '_s27_correo', true);
        $cel = get_post_meta($post->ID, '_s27_celular', true);
        $file = get_post_meta($post->ID, '_s27_file', true);
        echo '<p><strong>' . esc_html__('Correo:', 'refugios') . '</strong> ' . esc_html($correo) . '</p>';
        echo '<p><strong>' . esc_html__('Celular:', 'refugios') . '</strong> ' . esc_html($cel) . '</p>';
        if ($file) {
            echo '<p><a class="button" target="_blank" href="' . esc_url(refugios_s27_file_url($post->ID)) . '">' . esc_html__('Ver comprobante', 'refugios') . '</a></p>';
        }
        echo '<p class="description">' . esc_html__('Publicar = verificado: el aporte suma al contador de /2027/.', 'refugios') . '</p>';
    }, 'refugios_aporte', 'normal', 'high');
}
add_action('add_meta_boxes', 'refugios_s27_metabox');

/** Al borrar un aporte definitivamente, también su comprobante. */
function refugios_s27_delete_file($post_id)
{
    if (get_post_type($post_id) !== 'refugios_aporte') {
        return;
    }
    $fname = basename((string) get_post_meta($post_id, '_s27_file', true));
    if ($fname) {
        @unlink(refugios_s27_private_dir() . '/' . $fname);
    }
}
add_action('before_delete_post', 'refugios_s27_delete_file');

/* ---------- Menú principal e inicio ---------- */

/** "Sueño 2027" al final del menú principal (escritorio y móvil). */
function refugios_s27_menu_item($items, $args)
{
    if (empty($args->theme_location) || $args->theme_location !== 'primary') {
        return $items;
    }
    $current = refugios_s27_is_page() ? ' current-menu-item' : '';
    $items .= '<li class="menu-item menu-item-s27' . $current . '"><a href="' . esc_url(home_url('/2027/')) . '"'
        . (refugios_s27_is_page() ? ' aria-current="page"' : '') . '>'
        . esc_html__('Sueño 2027', 'refugios') . '</a></li>';
    return $items;
}
add_filter('wp_nav_menu_items', 'refugios_s27_menu_item', 10, 2);

function refugios_s27_menu_css()
{
    echo '<style data-no-optimize="1" id="refugios-s27-menu-css">'
        . '#primary-navigation .menu-item-s27>a{position:relative}'
        . '#primary-navigation .menu-item-s27>a::before{content:"";display:inline-block;width:.5rem;height:.5rem;margin-right:.45rem;vertical-align:middle;background:#d9a066;border:2px solid #4e342e;border-radius:50%;animation:s27dot 2s ease-in-out infinite}'
        . '@keyframes s27dot{50%{box-shadow:0 0 0 4px rgba(217,160,102,.35)}}'
        . '@media (prefers-reduced-motion:reduce){#primary-navigation .menu-item-s27>a::before{animation:none}}'
        . '</style>';
}
add_action('wp_head', 'refugios_s27_menu_css', 99);

/** Banner del inicio que lleva a /2027/ (front-page.php, después del hero). */
function refugios_s27_home_banner()
{
    $stats = refugios_s27_stats();
    $img = get_template_directory_uri() . '/assets/2027/local.webp';
    ?>
<style data-no-optimize="1" data-optimized="0" id="refugios-s27-home-css">
.s27-home{padding:clamp(2.5rem,6vw,4.5rem) 0;background:var(--color-cream)}
.s27-home__card{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.1fr);align-items:stretch;background:var(--color-brown);color:var(--color-cream);border:3px solid var(--color-brown);box-shadow:8px 8px 0 var(--color-amber);text-decoration:none!important;overflow:hidden;transition:transform .15s ease,box-shadow .15s ease}
.s27-home__card:hover,.s27-home__card:focus-visible{transform:translate(-3px,-3px);box-shadow:11px 11px 0 var(--color-amber)}
.s27-home__art{position:relative;margin:0;background:#ece3d8;border-right:3px solid var(--color-brown)}
.s27-home__art img{display:block;width:100%;height:100%;object-fit:cover;aspect-ratio:1400/1188}
.s27-home__year{position:absolute;top:1rem;left:1rem;padding:.35rem .8rem;background:var(--color-amber);color:var(--color-brown);border:2px solid var(--color-brown);box-shadow:3px 3px 0 var(--color-brown);font-family:var(--font-serif);font-weight:800;font-size:clamp(1.4rem,2.6vw,2rem);line-height:1;transform:rotate(-4deg)}
.s27-home__tag{position:absolute;right:1rem;bottom:1rem;padding:.3rem .6rem;background:var(--color-cream);color:var(--color-brown);border:2px solid var(--color-brown);font-family:var(--font-sans);font-size:.62rem;font-weight:800;letter-spacing:.12em;text-transform:uppercase}
.s27-home__body{display:flex;flex-direction:column;justify-content:center;gap:1rem;padding:clamp(1.5rem,4vw,3.25rem)}
.s27-home__kicker{margin:0;font-family:var(--font-sans);font-size:.72rem;font-weight:800;letter-spacing:.18em;text-transform:uppercase;color:var(--color-amber)}
.s27-home__title{margin:0;font-family:var(--font-serif);font-size:clamp(2rem,4.2vw,3.25rem);font-weight:700;line-height:1.05;color:var(--color-cream)}
.s27-home__text{margin:0;font-family:var(--font-body);font-size:clamp(1rem,1.4vw,1.15rem);line-height:1.65;color:rgba(245,233,226,.88);max-width:46ch}
.s27-home__meta{display:flex;flex-wrap:wrap;gap:.6rem;margin:.25rem 0 0;padding:0;list-style:none}
.s27-home__meta li{padding:.4rem .7rem;border:2px solid rgba(245,233,226,.4);font-family:var(--font-sans);font-size:.68rem;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--color-cream)}
.s27-home__cta{align-self:flex-start;display:inline-flex;align-items:center;gap:.6rem;margin-top:.5rem;padding:.85rem 1.4rem;background:var(--color-amber);color:var(--color-brown);border:2px solid var(--color-cream);font-family:var(--font-sans);font-size:.8rem;font-weight:800;letter-spacing:.1em;text-transform:uppercase}
@media (max-width:767px){.s27-home__card{grid-template-columns:1fr;box-shadow:5px 5px 0 var(--color-amber)}.s27-home__art{border-right:0;border-bottom:3px solid var(--color-brown)}.s27-home__cta{align-self:stretch;justify-content:center}}
</style>
<section class="s27-home" id="sueno-2027-home" aria-label="<?php esc_attr_e('Sueño 2027', 'refugios'); ?>">
    <div class="container">
        <a class="s27-home__card" href="<?php echo esc_url(home_url('/2027/')); ?>">
            <figure class="s27-home__art">
                <img src="<?php echo esc_url($img); ?>" width="1400" height="1188" loading="lazy" decoding="async" alt="<?php esc_attr_e('Render inicial del local remodelado de Refugios', 'refugios'); ?>">
                <span class="s27-home__year" aria-hidden="true">2027</span>
                <span class="s27-home__tag"><?php esc_html_e('Render inicial', 'refugios'); ?></span>
            </figure>
            <div class="s27-home__body">
                <p class="s27-home__kicker"><?php esc_html_e('Un sueño que comienza hoy', 'refugios'); ?></p>
                <h2 class="s27-home__title"><?php esc_html_e('Vamos a remodelar Refugios', 'refugios'); ?></h2>
                <p class="s27-home__text"><?php esc_html_e('Soñamos con un espacio más estético y funcional, listo en enero. ¿Lo logramos? Solos, difícil. Contigo, seguro.', 'refugios'); ?></p>
                <ul class="s27-home__meta">
                    <li><?php esc_html_e('Etapas del proyecto', 'refugios'); ?></li>
                    <li><?php esc_html_e('Cómo ayudar', 'refugios'); ?></li>
                    <?php if ($stats['aportes'] > 0): ?>
                        <li><?php echo esc_html(sprintf(_n('%d persona ya se sumó', '%d personas ya se sumaron', $stats['aportes'], 'refugios'), $stats['aportes'])); ?></li>
                    <?php endif; ?>
                </ul>
                <span class="s27-home__cta"><?php esc_html_e('Conoce el sueño', 'refugios'); ?> →</span>
            </div>
        </a>
    </div>
</section>
    <?php
}

/**
 * Cada versión nueva del tema (git push → Hostinger) purga LiteSpeed una
 * vez: así el inicio y el menú cacheados no se quedan con el HTML viejo.
 * La CDN de Hostinger es aparte: si sigue vieja, limpiar caché en hPanel.
 */
function refugios_purge_on_theme_update()
{
    $ver = wp_get_theme()->get('Version');
    if (get_option('refugios_purged_version') === $ver) {
        return;
    }
    update_option('refugios_purged_version', $ver, false);
    do_action('litespeed_purge_all');
}
add_action('init', 'refugios_purge_on_theme_update', 99);

/* ---------- Correos con formato de marca ---------- */

/** Remitente de los correos del Sueño 2027 (en vez de wordpress@). */
function refugios_s27_from_header()
{
    $cfg = refugios_s27_config();
    $email = is_email($cfg['correo_remitente']) ? $cfg['correo_remitente'] : 'administracion@refugios.co';
    return 'From: Refugios Libros y Café <' . $email . '>';
}

/**
 * Plantilla HTML de correo: tablas y estilos en línea para que se vea
 * igual en Gmail, Outlook y el celular. $inner ya viene escapado.
 */
function refugios_s27_email_html($title, $inner, $cta_text, $cta_url, $with_image = true)
{
    $img = get_template_directory_uri() . '/assets/2027/email-local.jpg';
    $year = '<div style="display:inline-block;padding:6px 12px;background:#d9a066;border:2px solid #4e342e;font:700 22px/1 Georgia,serif;color:#4e342e">2027</div>';
    ob_start();
    ?>
<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?php echo esc_html($title); ?></title></head>
<body style="margin:0;padding:0;background:#f5e9e2">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f5e9e2">
<tr><td align="center" style="padding:24px 12px">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#fffaf6;border:3px solid #4e342e">
    <tr><td style="background:#4e342e;padding:20px 28px">
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr>
        <td style="font:700 26px/1 Georgia,'Times New Roman',serif;color:#f5e9e2">Refugios</td>
        <td align="right" style="font:700 11px/1.3 Arial,sans-serif;letter-spacing:2px;text-transform:uppercase;color:#d9a066">Sueño 2027</td>
      </tr></table>
    </td></tr>
    <?php if ($with_image): ?>
    <tr><td style="border-bottom:3px solid #4e342e;background:#ece3d8">
      <a href="<?php echo esc_url($cta_url); ?>"><img src="<?php echo esc_url($img); ?>" width="594" alt="<?php esc_attr_e('Render inicial del local remodelado de Refugios', 'refugios'); ?>" style="display:block;width:100%;max-width:594px;height:auto;border:0"></a>
    </td></tr>
    <?php endif; ?>
    <tr><td style="padding:28px 28px 8px">
      <?php echo $year; // phpcs:ignore ?>
      <h1 style="margin:16px 0 18px;font:700 28px/1.2 Georgia,'Times New Roman',serif;color:#4e342e"><?php echo esc_html($title); ?></h1>
      <div style="font:16px/1.65 Arial,Helvetica,sans-serif;color:#4e342e"><?php echo $inner; // phpcs:ignore ?></div>
    </td></tr>
    <tr><td style="padding:20px 28px 32px">
      <table role="presentation" cellpadding="0" cellspacing="0"><tr><td style="background:#d9a066;border:2px solid #4e342e;box-shadow:4px 4px 0 #4e342e">
        <a href="<?php echo esc_url($cta_url); ?>" style="display:inline-block;padding:14px 24px;font:700 13px/1 Arial,sans-serif;letter-spacing:2px;text-transform:uppercase;color:#4e342e;text-decoration:none"><?php echo esc_html($cta_text); ?> &rarr;</a>
      </td></tr></table>
    </td></tr>
    <tr><td style="background:#f5e9e2;border-top:2px solid #4e342e;padding:18px 28px;font:12px/1.6 Arial,sans-serif;color:#8a6d63">
      Refugios Libros y Café · Itagüí<br>
      <a href="https://refugios.co/" style="color:#4e342e">refugios.co</a> · <a href="https://www.instagram.com/refugios.co/" style="color:#4e342e">@refugios.co</a>
    </td></tr>
  </table>
</td></tr>
</table>
</body></html>
    <?php
    return (string) ob_get_clean();
}
