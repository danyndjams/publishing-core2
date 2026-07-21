<?php
// src/Infrastructure/Frontend/WordPress/Widgets/RecentBooksWidget.php

namespace RaphaPublishing\Infrastructure\Frontend\WordPress\Widgets;

use RaphaPublishing\Domain\Books\Repository\BookRepositoryInterface;

class RecentBooksWidget extends \WP_Widget
{
    private BookRepositoryInterface $bookRepository;

    public function __construct(BookRepositoryInterface $bookRepository)
    {
        $this->bookRepository = $bookRepository;
        parent::__construct(
            'rapha_recent_books',
            '📚 Livres récents',
            ['description' => 'Affiche les livres récemment publiés']
        );
    }

    public function widget(array $args, array $instance): void
    {
        $title = $instance['title'] ?? 'Livres récents';
        $limit = (int)($instance['limit'] ?? 5);
        $show_cover = $instance['show_cover'] ?? true;

        $books = $this->bookRepository->findPublished();
        $books = array_slice($books, 0, $limit);

        echo $args['before_widget'];
        echo $args['before_title'] . esc_html($title) . $args['after_title'];

        if (empty($books)) {
            echo '<p>Aucun livre récent.</p>';
        } else {
            echo '<ul class="rapha-recent-books">';
            foreach ($books as $book) {
                ?>
                <li class="rapha-recent-book">
                    <?php if ($show_cover && $book->getCoverImage()): ?>
                        <div class="rapha-recent-book-cover">
                            <img src="<?php echo esc_url($book->getCoverImage()); ?>" 
                                 alt="<?php echo esc_attr($book->getTitle()); ?>">
                        </div>
                    <?php endif; ?>
                    
                    <div class="rapha-recent-book-info">
                        <a href="/book/<?php echo esc_attr($book->getId()); ?>">
                            <?php echo esc_html($book->getTitle()); ?>
                        </a>
                        <?php if ($book->getAuthorId()): ?>
                            <div class="rapha-recent-book-author">
                                par <?php echo esc_html($this->getAuthorName($book->getAuthorId())); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </li>
                <?php
            }
            echo '</ul>';
        }

        echo $args['after_widget'];
    }

    public function form(array $instance): void
    {
        $title = $instance['title'] ?? 'Livres récents';
        $limit = $instance['limit'] ?? 5;
        $show_cover = $instance['show_cover'] ?? true;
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
        <p>
            <input class="checkbox" 
                   id="<?php echo esc_attr($this->get_field_id('show_cover')); ?>" 
                   name="<?php echo esc_attr($this->get_field_name('show_cover')); ?>" 
                   type="checkbox" 
                   value="1" 
                   <?php checked($show_cover, 1); ?>>
            <label for="<?php echo esc_attr($this->get_field_id('show_cover')); ?>">
                Afficher les couvertures
            </label>
        </p>
        <?php
    }

    public function update(array $new_instance, array $old_instance): array
    {
        $instance = [];
        $instance['title'] = sanitize_text_field($new_instance['title'] ?? '');
        $instance['limit'] = (int)($new_instance['limit'] ?? 5);
        $instance['show_cover'] = isset($new_instance['show_cover']) ? 1 : 0;
        return $instance;
    }

    private function getAuthorName(int $authorId): string
    {
        global $wpdb;
        $tableName = $wpdb->prefix . 'rapha_authors';
        $result = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT CONCAT(first_name, ' ', last_name) FROM $tableName WHERE id = %d",
                $authorId
            )
        );
        return $result ?: 'Auteur inconnu';
    }
}