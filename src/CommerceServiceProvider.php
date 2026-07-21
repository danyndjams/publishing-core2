<?php
// src/CommerceServiceProvider.php

namespace RaphaPublishing;

use RaphaPublishing\Module\ServiceProvider;
use RaphaPublishing\Domain\Commerce\Repository\CommerceSyncRepositoryInterface;
use RaphaPublishing\Infrastructure\Commerce\WooCommerce\Persistence\WooCommerceSyncRepository;
use RaphaPublishing\Infrastructure\Commerce\WooCommerce\Adapters\WooCommerceProductAdapter;
use RaphaPublishing\Infrastructure\Commerce\WooCommerce\Adapters\WooCommerceOrderAdapter;
use RaphaPublishing\Infrastructure\Commerce\WooCommerce\Services\WooCommerceConnectionChecker;
use RaphaPublishing\Infrastructure\Commerce\WooCommerce\Services\WooCommerceProductMapper;
use RaphaPublishing\Infrastructure\Commerce\WooCommerce\Listeners\SyncBookToCommerce;
use RaphaPublishing\Application\Commerce\UseCases\SyncBookToCommerce as SyncBookUseCase;
use RaphaPublishing\Presentation\Commerce\Api\CommerceController;

class CommerceServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Enregistrer le repository de synchronisation
        $this->container->bind(
            CommerceSyncRepositoryInterface::class,
            WooCommerceSyncRepository::class,
            true
        );

        // Enregistrer les adapters et services
        $this->container->singleton(WooCommerceProductAdapter::class, function($container) {
            return new WooCommerceProductAdapter();
        });

        $this->container->singleton(WooCommerceOrderAdapter::class, function($container) {
            return new WooCommerceOrderAdapter();
        });

        $this->container->singleton(WooCommerceConnectionChecker::class, function($container) {
            return new WooCommerceConnectionChecker();
        });

        $this->container->singleton(WooCommerceProductMapper::class, function($container) {
            return new WooCommerceProductMapper();
        });

        // Enregistrer le listener
        $this->container->singleton(SyncBookToCommerce::class, function($container) {
            return new SyncBookToCommerce(
                $container->get(WooCommerceProductAdapter::class),
                $container->get(WooCommerceConnectionChecker::class),
                $container->get(WooCommerceProductMapper::class),
                $container->get(CommerceSyncRepositoryInterface::class),
                $container->get(\RaphaPublishing\Shared\Logger\LoggerInterface::class)
            );
        });

        // Enregistrer le cas d'utilisation
        $this->container->bind(SyncBookUseCase::class, function($container) {
            return new SyncBookUseCase(
                $container->get(\RaphaPublishing\Domain\Books\Repository\BookRepositoryInterface::class),
                $container->get(WooCommerceProductAdapter::class),
                $container->get(WooCommerceConnectionChecker::class),
                $container->get(WooCommerceProductMapper::class),
                $container->get(CommerceSyncRepositoryInterface::class),
                $container->get(\RaphaPublishing\Shared\Logger\LoggerInterface::class)
            );
        });

        // Enregistrer le contrôleur
        $this->container->singleton(CommerceController::class, function($container) {
            return new CommerceController(
                $container->get(SyncBookUseCase::class),
                $container->get(CommerceSyncRepositoryInterface::class),
                $container->get(WooCommerceConnectionChecker::class)
            );
        });
    }

    public function boot(): void
    {
        // Vérifier si WooCommerce est disponible
        /** @var WooCommerceConnectionChecker $checker */
        $checker = $this->container->get(WooCommerceConnectionChecker::class);
        
        if (!$checker->isWooCommerceAvailable()) {
            // Mode dégradé : afficher un message d'avis
            add_action('admin_notices', function() {
                echo '<div class="notice notice-warning is-dismissible">';
                echo '<p><strong>RAPHA Publishing :</strong> WooCommerce n\'est pas installé. Les fonctionnalités commerciales sont désactivées.</p>';
                echo '</div>';
            });
            
            return;
        }

        // Enregistrer les routes API
        add_action('rest_api_init', function() {
            $this->container->get(CommerceController::class)->registerRoutes();
        });

        // Ajouter les menus
        add_action('admin_menu', function() {
            add_submenu_page(
                'rapha-books',
                'Commerce',
                'Commerce',
                'manage_woocommerce',
                'rapha-commerce',
                [$this, 'renderAdminPage']
            );
        });

        // Enregistrer les listeners
        $this->registerEventListeners();

        // Ajouter un widget au tableau de bord
        add_action('wp_dashboard_setup', function() {
            wp_add_dashboard_widget(
                'rapha_commerce_stats',
                'Statistiques de synchronisation RAPHA',
                [$this, 'renderDashboardWidget']
            );
        });
    }

    private function registerEventListeners(): void
    {
        /** @var \RaphaPublishing\Shared\Events\EventDispatcher $dispatcher */
        $dispatcher = $this->container->get(\RaphaPublishing\Shared\Events\EventDispatcher::class);

        // Écouter la création d'un livre
        $dispatcher->listen(
            \RaphaPublishing\Domain\Books\Events\BookCreated::class,
            function($event) {
                $listener = $this->container->get(SyncBookToCommerce::class);
                $listener->onBookCreated($event);
            }
        );

        // Écouter la mise à jour d'un livre
        $dispatcher->listen(
            \RaphaPublishing\Domain\Books\Events\BookUpdated::class,
            function($event) {
                $listener = $this->container->get(SyncBookToCommerce::class);
                $listener->onBookUpdated($event);
            }
        );

        // Écouter la publication d'un livre
        $dispatcher->listen(
            \RaphaPublishing\Domain\Books\Events\BookPublished::class,
            function($event) {
                $listener = $this->container->get(SyncBookToCommerce::class);
                $listener->onBookPublished($event);
            }
        );
    }

    public function renderAdminPage(): void
    {
        ?>
        <div class="wrap">
            <h1>Gestion du Commerce</h1>
            <div id="rapha-commerce-app"></div>
            
            <?php
            /** @var WooCommerceConnectionChecker $checker */
            $checker = $this->container->get(WooCommerceConnectionChecker::class);
            $stats = $this->container->get(CommerceSyncRepositoryInterface::class)->getSyncStats();
            ?>
            
            <div class="rapha-commerce-stats" style="margin-top: 20px;">
                <h2>Statistiques de synchronisation</h2>
                <table class="widefat">
                    <thead>
                        <tr>
                            <th>Statut</th>
                            <th>Nombre</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Total des livres synchronisés</td>
                            <td><strong><?php echo esc_html($stats['total']); ?></strong></td>
                        </tr>
                        <tr>
                            <td>Synchronisés avec succès</td>
                            <td><strong style="color: #00a32a;"><?php echo esc_html($stats['synced']); ?></strong></td>
                        </tr>
                        <tr>
                            <td>Publiés dans WooCommerce</td>
                            <td><strong style="color: #00a32a;"><?php echo esc_html($stats['published']); ?></strong></td>
                        </tr>
                        <tr>
                            <td>Erreurs de synchronisation</td>
                            <td><strong style="color: #d63638;"><?php echo esc_html($stats['errors']); ?></strong></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
        <style>
            .rapha-commerce-stats table {
                margin-top: 10px;
                max-width: 500px;
            }
        </style>
        <?php
    }

    public function renderDashboardWidget(): void
    {
        /** @var WooCommerceConnectionChecker $checker */
        $checker = $this->container->get(WooCommerceConnectionChecker::class);
        $stats = $this->container->get(CommerceSyncRepositoryInterface::class)->getSyncStats();

        if (!$checker->isWooCommerceAvailable()) {
            echo '<p>WooCommerce n\'est pas disponible.</p>';
            return;
        }

        echo '<ul style="list-style: none; padding: 0;">';
        echo '<li style="padding: 8px 0; border-bottom: 1px solid #eee;">';
        echo '📚 Livres synchronisés : <strong>' . esc_html($stats['synced']) . '</strong>';
        echo '</li>';
        echo '<li style="padding: 8px 0; border-bottom: 1px solid #eee;">';
        echo '📖 Publiés dans WooCommerce : <strong>' . esc_html($stats['published']) . '</strong>';
        echo '</li>';
        if ($stats['errors'] > 0) {
            echo '<li style="padding: 8px 0; color: #d63638;">';
            echo '⚠️ Erreurs : <strong>' . esc_html($stats['errors']) . '</strong>';
            echo '</li>';
        }
        echo '<li style="padding: 8px 0;">';
        echo '<a href="' . admin_url('admin.php?page=rapha-commerce') . '">Voir les détails →</a>';
        echo '</li>';
        echo '</ul>';
    }
}