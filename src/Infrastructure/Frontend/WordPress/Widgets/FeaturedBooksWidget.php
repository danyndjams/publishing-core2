<?php
// src/Infrastructure/Frontend/WordPress/Widgets/FeaturedBooksWidget.php

namespace RaphaPublishing\Infrastructure\Frontend\WordPress\Widgets;

use RaphaPublishing\Domain\Books\Repository\BookRepositoryInterface;

class FeaturedBooksWidget extends \WP_Widget
{
    private BookRepositoryInterface $bookRepository;

    public function __construct(BookRepositoryInterface $bookRepository)
    {
        $this->bookRepository = $bookRepository;
        parent::__construct(
            'rapha_featured_books',
            '⭐ Livres en vedette',
            ['description' => 'Affiche les livres en vedette']
        );
    }

    public function widget(array $args, array $instance): void
    {
        $title = $instance['title'] ?? 'Livres en vedette';
        $limit = (int)($instance['limit'] ?? 5);

        // Récupérer les livres en vedette
        $books = $this->getFeaturedBooks($limit);

        echo $args['before_widget'];
        echo $args['before_title'] . esc_html($title) . $args['after_title'];

        if (empty($books)) {
            echo '<p>Aucun livre en vedette.</p>';
        } else {
            echo '<div class="rapha-featured-books">';
            foreach ($books as $book) {
                ?>
                <div class="rapha-featured-book">
                    <a href="/book/<?php echo esc_attr($book->getId()); ?>" class="rapha-featured-book-link">
                        <?php if ($book->getCoverImage()): ?>
                            <div class="rapha-featured-book-cover">
                                <img src="<?php echo esc_url($book->getCoverImage()); ?>" 
                                     alt="<?php echo esc_attr($book->getTitle()); ?>">
                            </div>
                        <?php endif; ?>
                        <div class="rapha-featured-book-info">
                            <h4><?php echo esc_html($book->getTitle()); ?></h4>
                            <?php if ($book->getPrice()->getAmount() > 0): ?>
                                <div class="rapha-featured-book-price">
                                    <?php echo esc_html($book->getPrice()->getFormatted()); ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </a>
                </div>
                <?php
            }
            echo '</div>';
        }

        echo $args['after_widget'];
    }

    public function form(array $instance): void
    {
        $title = $instance['title'] ?? 'Livres en vedette';
        $limit = $instance['limit'] ?? 5;
        ?>
        <p>
            <label for="<?php echo esc_attr($this->get_field_id('title')); ?>">
                Titre :
            </label>
            <input class="widefat" 
                   id="<?php echo esc_attr($this->get_field_id('title')); ?>" 
                   name="<?php echo esc_attr($this->get_field_name('title')); ?>" 
                   type="text" 
                   value="<?php echo esc_attr($title); ?>">
        </p>
        <p>
            <label for="<?php echo esc_attr($this->get_field_id('limit')); ?>">
                Nombre de livres :
            </label>
            <input class="widefat" 
                   id="<?php echo esc_attr($this->get_field_id('limit')); ?>" 
                   name="<?php echo esc_attr($this->get_field_name('limit')); ?>" 
                   type="number" 
                   min="1" 
                   max="20" 
                   value="<?php echo esc_attr($limit); ?>">
        </p>
        <?php
    }

    public function update(array $new_instance, array $old_instance): array
    {
        $instance = [];
        $instance['title'] = sanitize_text_field($new_instance['title'] ?? '');
        $instance['limit'] = (int)($new_instance['limit'] ?? 5);
        return $instance;
    }

    private function getFeaturedBooks(int $limit): array
    {
        // Récupérer les livres publiés et en vedette
        // Pour l'exemple, on prend les derniers publiés
        $books = $this->bookRepository->findPublished();
        return array_slice($books, 0, $limit);
    }
}