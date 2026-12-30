<?php
/**
 * Refugios — woocommerce.php
 * WooCommerce wrapper template.
 * Replaces woocommerce/woocommerce.php
 */
get_header(); ?>

<main id="main-content" role="main">

    <!-- WooCommerce page header -->
    <header class="page-header page-header--teal">
        <div class="container">
            <?php refugios_breadcrumb(); ?>
            <?php $tag = is_product() ? 'p' : 'h1'; // en la ficha, el H1 es el título del libro ?>
            <<?php echo $tag; ?> class="refugios-banner-title"><?php woocommerce_page_title(); ?></<?php echo $tag; ?>>
        </div>
    </header>

    <div class="container woo-main-wrapper section-pad">
        <?php woocommerce_content(); ?>
    </div>

</main><!-- #main-content -->

<?php get_footer();
