<?php
// src/Infrastructure/Frontend/WordPress/Shortcodes/AuthorListShortcode.php

namespace RaphaPublishing\Infrastructure\Frontend\WordPress\Shortcodes;

use RaphaPublishing\Domain\Authors\Repository\AuthorRepositoryInterface;

class AuthorListShortcode
{
    private AuthorRepositoryInterface $authorRepository;

    public function __construct(AuthorRepositoryInterface $authorRepository)
    {
        $this->authorRepository = $authorRepository;
    }

    public function register(): void
    {
        add_shortcode('rapha_author_list', [$this, 'render']);
    }

    public function render(array $atts = []): string
    {
        $atts = shortcode_atts([
            'limit' => 0,
            'show_books_count' => 'yes',
            'layout' => 'grid',
        ], $atts);

        $authors = $this->authorRepository->findActive();

        if (!empty($atts['limit'])) {
            $authors = array_slice($authors, 0, (int)$atts['limit']);
        }

        ob_start();
        ?>
        <div class="rapha-author-list rapha-author-list-<?php echo esc_attr($atts['layout']); ?>">
            <?php foreach ($authors as $author): ?>
                <div class="rapha-author-item">
                    <?php if ($author->getAvatar()): ?>
                        <div class="rapha-author-avatar">
                            <img src="<?php echo esc_url($author->getAvatar()); ?>" 
                                 alt="<?php echo esc_attr($author->getFullName()); ?>">
                        </div>
                    <?php endif; ?>
                    
                    <h3 class="rapha-author-name">
                        <a href="/author/<?php echo esc_attr($author->getId()); ?>">
                            <?php echo esc_html($author->getFullName()); ?>
                        </a>
                    </h3>
                    
                    <?php if ($author->getBiography()): ?>
                        <div class="rapha-author-bio">
                            <?php echo wp_trim_words(esc_html($author->getBiography()->getExcerpt()), 30, '...'); ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($atts['show_books_count'] === 'yes'): ?>
                        <div class="rapha-author-books-count">
                            📚 <?php echo esc_html(count($author->getBooks() ?? [])); ?> livres
                        </div>
                    <?php endif; ?>
                    
                    <a href="/author/<?php echo esc_attr($author->getId()); ?>" class="rapha-author-link">
                        Voir le profil →
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
        <?php
        return ob_get_clean();
    }
}