<?php
// src/FrontendServiceProvider.php

namespace RaphaPublishing;

use RaphaPublishing\Module\ServiceProvider;
use RaphaPublishing\Application\Frontend\UseCases\RenderBookCatalog;
use RaphaPublishing\Application\Frontend\UseCases\RenderBookDetail;
use RaphaPublishing\Application\Frontend\UseCases\RenderAuthorPage;
use RaphaPublishing\Infrastructure\Frontend\WordPress\Shortcodes\BookCatalogShortcode;
use RaphaPublishing\Infrastructure\Frontend\WordPress\Shortcodes\BookDetailShortcode;
use RaphaPublishing\Infrastructure\Frontend\WordPress\Shortcodes\AuthorListShortcode;
use RaphaPublishing\Infrastructure\Frontend\WordPress\Widgets\RecentBooksWidget;
use RaphaPublishing\Infrastructure\Frontend\WordPress\Widgets\FeaturedBooksWidget;

class FrontendServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Use Cases
        $this->container->bind(RenderBookCatalog::class, function($c) {
            return new RenderBookCatalog(
                $c->get(\RaphaPublishing\Domain\Books\Repository\BookRepositoryInterface::class),
                $c->get(\RaphaPublishing\Domain\Authors\Repository\AuthorRepositoryInterface::class)
            );
        });

        $this->container->bind(RenderBookDetail::class, function($c) {
            return new RenderBookDetail(
                $c->get(\RaphaPublishing\Domain\Books\Repository\BookRepositoryInterface::class),
                $c->get(\RaphaPublishing\Domain\Authors\Repository\AuthorRepositoryInterface::class),
                $c->get(\RaphaPublishing\Domain\Finance\Repository\ContractRepositoryInterface::class)
            );
        });

        $this->container->bind(RenderAuthorPage::class, function($c) {
            return new RenderAuthorPage(
                $c->get(\RaphaPublishing\Domain\Authors\Repository\AuthorRepositoryInterface::class),
                $c->get(\RaphaPublishing\Domain\Books\Repository\BookRepositoryInterface::class)
            );
        });

        // Shortcodes
        $this->container->singleton(BookCatalogShortcode::class, function($c) {
            return new BookCatalogShortcode(
                $c->get(RenderBookCatalog::class)
            );
        });

        $this->container->singleton(BookDetailShortcode::class, function($c) {
            return new BookDetailShortcode(
                $c->get(RenderBookDetail::class)
            );
        });

        $this->container->singleton(AuthorListShortcode::class, function($c) {
            return new AuthorListShortcode(
                $c->get(\RaphaPublishing\Domain\Authors\Repository\AuthorRepositoryInterface::class)
            );
        });

        // Widgets
        $this->container->singleton(RecentBooksWidget::class, function($c) {
            return new RecentBooksWidget(
                $c->get(\RaphaPublishing\Domain\Books\Repository\BookRepositoryInterface::class)
            );
        });

        $this->container->singleton(FeaturedBooksWidget::class, function($c) {
            return new FeaturedBooksWidget(
                $c->get(\RaphaPublishing\Domain\Books\Repository\BookRepositoryInterface::class)
            );
        });
    }

    public function boot(): void
    {
        // Enregistrer les shortcodes
        add_action('init', function() {
            $this->container->get(BookCatalogShortcode::class)->register();
            $this->container->get(BookDetailShortcode::class)->register();
            $this->container->get(AuthorListShortcode::class)->register();
        });

        // Enregistrer les widgets
        add_action('widgets_init', function() {
            register_widget(RecentBooksWidget::class);
            register_widget(FeaturedBooksWidget::class);
        });

        // Enregistrer les templates
        add_filter('theme_page_templates', [$this, 'registerTemplates']);
        add_filter('template_include', [$this, 'loadTemplates']);

        // Enregistrer les assets
        add_action('wp_enqueue_scripts', [$this, 'enqueueAssets']);

        // Ajouter les routes de réécriture
        add_action('init', [$this, 'registerRewriteRules']);
    }

    public function registerTemplates(array $templates): array
    {
        $templates['page-book-catalog.php'] = 'Catalogue de livres';
        $templates['page-book-detail.php'] = 'Détail du livre';
        $templates['page-author.php'] = 'Page auteur';
        return $templates;
    }

    public function loadTemplates(string $template): string
    {
        if (is_page() && is_singular()) {
            $templateFile = get_post_meta(get_the_ID(), '_wp_page_template', true);
            
            if (!empty($templateFile) && file_exists(RAPHA_PUBLISHING_PATH . 'templates/' . $templateFile)) {
                return RAPHA_PUBLISHING_PATH . 'templates/' . $templateFile;
            }
        }

        return $template;
    }

    public function enqueueAssets(): void
    {
        // CSS
        wp_enqueue_style(
            'rapha-frontend',
            RAPHA_PUBLISHING_URL . 'assets/css/frontend.css',
            [],
            RAPHA_PUBLISHING_VERSION
        );

        // JS
        wp_enqueue_script(
            'rapha-frontend',
            RAPHA_PUBLISHING_URL . 'assets/js/frontend.js',
            ['jquery'],
            RAPHA_PUBLISHING_VERSION,
            true
        );
    }

    public function registerRewriteRules(): void
    {
        // Route pour les livres individuels
        add_rewrite_rule(
            '^book/([0-9]+)/?$',
            'index.php?pagename=book&book_id=$matches[1]',
            'top'
        );

        // Route pour les auteurs
        add_rewrite_rule(
            '^author/([0-9]+)/?$',
            'index.php?pagename=author&author_id=$matches[1]',
            'top'
        );

        // Route pour le catalogue
        add_rewrite_rule(
            '^catalog/?$',
            'index.php?pagename=catalog',
            'top'
        );

        // Ajouter les query vars
        add_filter('query_vars', function($vars) {
            $vars[] = 'book_id';
            $vars[] = 'author_id';
            return $vars;
        });

        // Flush rewrite rules si nécessaire
        if (!get_option('rapha_frontend_rewrite_flushed')) {
            flush_rewrite_rules();
            update_option('rapha_frontend_rewrite_flushed', true);
        }
    }
}