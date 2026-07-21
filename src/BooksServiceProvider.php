<?php
// src/BooksServiceProvider.php

namespace RaphaPublishing;

use RaphaPublishing\Module\ServiceProvider;
use RaphaPublishing\Domain\Books\Repository\BookRepositoryInterface;
use RaphaPublishing\Infrastructure\Books\Persistence\WordpressBookRepository;
use RaphaPublishing\Application\Books\UseCases\CreateBook;
use RaphaPublishing\Application\Books\UseCases\UpdateBook;
use RaphaPublishing\Application\Books\UseCases\DeleteBook;
use RaphaPublishing\Application\Books\UseCases\PublishBook;
use RaphaPublishing\Presentation\Books\Admin\BookAdminPage;
use RaphaPublishing\Presentation\Books\Api\BookController;

class BooksServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Repository
        $this->container->bind(
            BookRepositoryInterface::class,
            WordpressBookRepository::class,
            true
        );

        // Use Cases
        $this->container->bind(CreateBook::class, CreateBook::class);
        $this->container->bind(UpdateBook::class, UpdateBook::class);
        $this->container->bind(DeleteBook::class, DeleteBook::class);
        $this->container->bind(PublishBook::class, PublishBook::class);

        // Admin Page
        $this->container->singleton(BookAdminPage::class, function($container) {
            return new BookAdminPage(
                $container->get(BookRepositoryInterface::class),
                $container->get(\RaphaPublishing\Domain\Authors\Repository\AuthorRepositoryInterface::class),
                $container->get(CreateBook::class),
                $container->get(UpdateBook::class),
                $container->get(DeleteBook::class)
            );
        });

        // Controller
        $this->container->singleton(BookController::class, function($container) {
            return new BookController(
                $container->get(CreateBook::class),
                $container->get(UpdateBook::class),
                $container->get(PublishBook::class),
                $container->get(DeleteBook::class),
                $container->get(BookRepositoryInterface::class)
            );
        });
    }

    public function boot(): void
    {
        // Routes API
        add_action('rest_api_init', function() {
            $this->container->get(BookController::class)->registerRoutes();
        });

        // Admin Menu
        add_action('admin_menu', function() {
            add_submenu_page(
                'rapha-publishing',
                'Livres',
                '📖 Livres',
                'manage_options',
                'rapha-books',
                function() {
                    $adminPage = $this->container->get(BookAdminPage::class);
                    // Gérer les requêtes POST
                    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                        $adminPage->handlePost();
                    }
                    $adminPage->render();
                }
            );
        });

        // Admin assets
        add_action('admin_enqueue_scripts', function($hook) {
            if (strpos($hook, 'rapha-books') !== false) {
                wp_enqueue_style('rapha-admin', RAPHA_PUBLISHING_URL . 'assets/css/admin.css', [], RAPHA_PUBLISHING_VERSION);
            }
        });
    }
}