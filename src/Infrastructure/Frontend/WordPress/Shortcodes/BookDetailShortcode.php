<?php
// src/Infrastructure/Frontend/WordPress/Shortcodes/BookDetailShortcode.php

namespace RaphaPublishing\Infrastructure\Frontend\WordPress\Shortcodes;

use RaphaPublishing\Application\Frontend\UseCases\RenderBookDetail;
use RaphaPublishing\Domain\Books\Exceptions\BookNotFoundException;

class BookDetailShortcode
{
    private RenderBookDetail $renderBookDetail;

    public function __construct(RenderBookDetail $renderBookDetail)
    {
        $this->renderBookDetail = $renderBookDetail;
    }

    public function register(): void
    {
        add_shortcode('rapha_book_detail', [$this, 'render']);
    }

    public function render(array $atts = []): string
    {
        $atts = shortcode_atts([
            'id' => 0,
            'show_author' => 'yes',
            'show_related' => 'yes',
            'show_meta' => 'yes',
        ], $atts);

        if (empty($atts['id'])) {
            return '<p class="rapha-error">Veuillez spécifier un ID de livre.</p>';
        }

        try {
            $data = $this->renderBookDetail->execute((int)$atts['id']);

            ob_start();
            include RAPHA_PUBLISHING_PATH . 'src/Presentation/Frontend/Views/book/detail.php';
            return ob_get_clean();

        } catch (BookNotFoundException $e) {
            return '<p class="rapha-error">Livre non trouvé.</p>';
        }
    }
}