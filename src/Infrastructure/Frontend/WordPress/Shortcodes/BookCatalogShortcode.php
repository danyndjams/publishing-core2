<?php
// src/Infrastructure/Frontend/WordPress/Shortcodes/BookCatalogShortcode.php

namespace RaphaPublishing\Infrastructure\Frontend\WordPress\Shortcodes;

use RaphaPublishing\Application\Frontend\UseCases\RenderBookCatalog;

class BookCatalogShortcode
{
    private RenderBookCatalog $renderBookCatalog;

    public function __construct(RenderBookCatalog $renderBookCatalog)
    {
        $this->renderBookCatalog = $renderBookCatalog;
    }

    public function register(): void
    {
        add_shortcode('rapha_book_catalog', [$this, 'render']);
    }

    public function render(array $atts = []): string
    {
        $atts = shortcode_atts([
            'per_page' => 12,
            'status' => 'published',
            'show_filters' => 'yes',
            'show_pagination' => 'yes',
            'layout' => 'grid',
        ], $atts);

        // Récupérer les paramètres de la requête
        $params = [
            'page' => (int)($_GET['page'] ?? 1),
            'per_page' => (int)$atts['per_page'],
            'status' => $atts['status'],
            'search' => $_GET['search'] ?? '',
            'author_id' => $_GET['author_id'] ?? null,
            'sort' => $_GET['sort'] ?? 'newest',
        ];

        $data = $this->renderBookCatalog->execute($params);

        // Démarrer la capture de sortie
        ob_start();

        // Inclure les templates
        if ($atts['show_filters'] === 'yes') {
            include RAPHA_PUBLISHING_PATH . 'src/Presentation/Frontend/Views/catalog/filters.php';
        }

        if ($atts['layout'] === 'grid') {
            include RAPHA_PUBLISHING_PATH . 'src/Presentation/Frontend/Views/catalog/grid.php';
        } else {
            include RAPHA_PUBLISHING_PATH . 'src/Presentation/Frontend/Views/catalog/list.php';
        }

        if ($atts['show_pagination'] === 'yes') {
            include RAPHA_PUBLISHING_PATH . 'src/Presentation/Frontend/Views/catalog/pagination.php';
        }

        return ob_get_clean();
    }
}