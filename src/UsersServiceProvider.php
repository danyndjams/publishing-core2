<?php
namespace RaphaPublishing;

use RaphaPublishing\Module\ServiceProvider;
use RaphaPublishing\Domain\Users\Repository\UserRepositoryInterface;
use RaphaPublishing\Domain\Users\Repository\RoleRepositoryInterface;
use RaphaPublishing\Infrastructure\Users\Persistence\WordpressUserRepository;
use RaphaPublishing\Infrastructure\Users\Persistence\WordpressRoleRepository;
use RaphaPublishing\Infrastructure\Users\Services\PermissionChecker;
use RaphaPublishing\Application\Users\UseCases\CreateUser;
use RaphaPublishing\Application\Users\UseCases\AssignRole;
use RaphaPublishing\Application\Users\UseCases\CheckPermission;
use RaphaPublishing\Presentation\Users\Api\UserController;

class UsersServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Repositories
        $this->container->bind(
            UserRepositoryInterface::class,
            WordpressUserRepository::class,
            true
        );

        $this->container->bind(
            RoleRepositoryInterface::class,
            WordpressRoleRepository::class,
            true
        );

        // Services
        $this->container->singleton(PermissionChecker::class, function($container) {
            return new PermissionChecker(
                $container->get(UserRepositoryInterface::class),
                $container->get(RoleRepositoryInterface::class)
            );
        });

        // Use Cases
        $this->container->bind(CreateUser::class, function($container) {
            return new CreateUser(
                $container->get(UserRepositoryInterface::class),
                $container->get(\RaphaPublishing\Shared\Events\EventDispatcher::class)
            );
        });

        $this->container->bind(AssignRole::class, function($container) {
            return new AssignRole(
                $container->get(UserRepositoryInterface::class),
                $container->get(RoleRepositoryInterface::class),
                $container->get(\RaphaPublishing\Shared\Events\EventDispatcher::class)
            );
        });

        $this->container->bind(CheckPermission::class, function($container) {
            return new CheckPermission(
                $container->get(UserRepositoryInterface::class),
                $container->get(RoleRepositoryInterface::class)
            );
        });

        // Controller
        $this->container->singleton(UserController::class, function($container) {
            return new UserController(
                $container->get(CreateUser::class),
                $container->get(AssignRole::class),
                $container->get(CheckPermission::class),
                $container->get(UserRepositoryInterface::class)
            );
        });
    }

    public function boot(): void
    {
        add_action('rest_api_init', function() {
            $this->container->get(UserController::class)->registerRoutes();
        });

        add_action('admin_menu', function() {
            add_submenu_page(
                'rapha-publishing',
                'Utilisateurs',
                '👥 Utilisateurs',
                'manage_options',
                'rapha-users',
                function() {
                    echo '<div class="wrap"><h1>👥 Gestion des Utilisateurs</h1><p>Interface en cours de développement...</p></div>';
                }
            );
        });
    }
}