<?php
/**
 * Template Name: Page auteur
 * Template Post Type: page
 */

$authorId = (int)($_GET['author_id'] ?? 0);

if (empty($authorId)) {
    wp_die('Auteur non trouvé.');
}

get_header();
?>

<div class="rapha-author-page">
    <div class="container">
        <?php
        $data = apply_filters('rapha_author_page_data', $authorId);
        
        if (empty($data)) {
            echo '<p>Auteur non trouvé.</p>';
        } else {
            include RAPHA_PUBLISHING_PATH . 'src/Presentation/Frontend/Views/author/profile.php';
        }
        ?>
    </div>
</div>

<?php get_footer(); ?>