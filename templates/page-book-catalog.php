<?php
/**
 * Template Name: Catalogue de livres
 * Template Post Type: page
 */

get_header();
?>

<div class="rapha-catalog-page">
    <div class="container">
        <header class="catalog-header">
            <h1 class="catalog-title"><?php the_title(); ?></h1>
            <?php if (get_the_content()): ?>
                <div class="catalog-description">
                    <?php the_content(); ?>
                </div>
            <?php endif; ?>
        </header>

        <?php echo do_shortcode('[rapha_book_catalog per_page="12" layout="grid"]'); ?>
    </div>
</div>

<?php get_footer(); ?>