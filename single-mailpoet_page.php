<?php
/**
 * Refugios — single-mailpoet_page.php
 * Página de MailPoet: confirmar, gestionar o cancelar la suscripción.
 * Sin ella WordPress usa single.php y la muestra como artículo del blog.
 */

get_header(); ?>

<main id="main-content" role="main">
    <?php while (have_posts()):
        the_post(); ?>

        <header class="page-header">
            <div class="container">
                <p class="section-label" style="color:var(--color-amber);"><?php esc_html_e('Cartas de Refugios', 'refugios'); ?></p>
                <h1 class="page-header__title"><?php the_title(); ?></h1>
            </div>
        </header>

        <section class="section-pad">
            <div class="container">
                <div class="post-content" style="max-width:680px;">
                    <?php the_content(); ?>
                </div>
                <div style="display:flex; flex-wrap:wrap; gap:1rem; margin-top:2.5rem;">
                    <a class="btn btn-primary" href="<?php echo esc_url(function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/')); ?>"><?php esc_html_e('Ver los libros', 'refugios'); ?></a>
                    <a class="btn btn-secondary" href="<?php echo esc_url(home_url('/')); ?>"><?php esc_html_e('Ir al inicio', 'refugios'); ?></a>
                </div>
            </div>
        </section>

    <?php endwhile; ?>
</main><!-- #main-content -->

<?php get_footer();
