<?php
/**
 * Template Name: Détail du livre
 * Template Post Type: page
 */

$bookId = (int)($_GET['book_id'] ?? 0);

if (empty($bookId)) {
    wp_die('Livre non trouvé.');
}

get_header();
?>

<div class="rapha-book-detail-page">
    <div class="container">
        <?php echo do_shortcode('[rapha_book_detail id="' . $bookId . '"]'); ?>
    </div>
</div>

<?php get_footer(); ?>