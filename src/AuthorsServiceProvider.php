<?php
// src/AuthorsServiceProvider.php

namespace RaphaPublishing;

use RaphaPublishing\Module\ServiceProvider;
use RaphaPublishing\Domain\Authors\Repository\AuthorRepositoryInterface;
use RaphaPublishing\Infrastructure\Authors\Persistence\WordpressAuthorRepository;
use RaphaPublishing\Application\Authors\UseCases\CreateAuthor;
use RaphaPublishing\Application\Authors\UseCases\UpdateAuthor;
use RaphaPublishing\Application\Authors\UseCases\ArchiveAuthor;
use RaphaPublishing\Application\Authors\UseCases\DeleteAuthor;
use RaphaPublishing\Presentation\Authors\Admin\AuthorAdminPage;
use RaphaPublishing\Presentation\Authors\Api\AuthorController;

class AuthorsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Repository
        $this->container->bind(
            AuthorRepositoryInterface::class,
            WordpressAuthorRepository::class,
            true
        );

        // Use Cases
        $this->container->bind(CreateAuthor::class, CreateAuthor::class);
        $this->container->bind(UpdateAuthor::class, UpdateAuthor::class);
        $this->container->bind(ArchiveAuthor::class, ArchiveAuthor::class);
        $this->container->bind(DeleteAuthor::class, DeleteAuthor::class);

        // Admin Page
        $this->container->singleton(AuthorAdminPage::class, function($container) {
            return new AuthorAdminPage(
                $container->get(AuthorRepositoryInterface::class),
                $container->get(CreateAuthor::class),
                $container->get(UpdateAuthor::class),
                $container->get(DeleteAuthor::class)
            );
        });

        // Controller
        $this->container->singleton(AuthorController::class, function($container) {
            return new AuthorController(
                $container->get(CreateAuthor::class),
                $container->get(UpdateAuthor::class),
                $container->get(ArchiveAuthor::class),
                $container->get(DeleteAuthor::class),
                $container->get(AuthorRepositoryInterface::class)
            );
        });
    }

    public function boot(): void
    {
        // Routes API
        add_action('rest_api_init', function() {
            $this->container->get(AuthorController::class)->registerRoutes();
        });

        // Admin Menu
        add_action('admin_menu', function() {
            add_submenu_page(
                'rapha-publishing',
                'Auteurs',
                '👤 Auteurs',
                'manage_options',
                'rapha-authors',
                function() {
                    $adminPage = $this->container->get(AuthorAdminPage::class);
                    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                        $adminPage->handlePost();
                    }
                    $adminPage->render();
                }
            );
        });

        // Admin assets
        add_action('admin_enqueue_scripts', function($hook) {
            if (strpos($hook, 'rapha-authors') !== false) {
                wp_enqueue_style('rapha-admin', RAPHA_PUBLISHING_URL . 'assets/css/admin.css', [], RAPHA_PUBLISHING_VERSION);
            }
        });
    }
}