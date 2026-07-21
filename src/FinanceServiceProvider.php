<?php
// src/FinanceServiceProvider.php

namespace RaphaPublishing;

use RaphaPublishing\Module\ServiceProvider;
use RaphaPublishing\Domain\Finance\Repository\ContractRepositoryInterface;
use RaphaPublishing\Domain\Finance\Repository\RoyaltyRepositoryInterface;
use RaphaPublishing\Infrastructure\Finance\Persistence\WordpressContractRepository;
use RaphaPublishing\Infrastructure\Finance\Persistence\WordpressRoyaltyRepository;
use RaphaPublishing\Infrastructure\Finance\Services\RoyaltyCalculator;
use RaphaPublishing\Infrastructure\Finance\Services\TaxCalculator;
use RaphaPublishing\Infrastructure\Finance\Integrations\WooCommerceSalesFetcher;
use RaphaPublishing\Application\Finance\UseCases\CalculateRoyalties;
use RaphaPublishing\Application\Finance\UseCases\CreateContract;
use RaphaPublishing\Presentation\Finance\Api\FinanceController;

class FinanceServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Repositories
        $this->container->bind(
            ContractRepositoryInterface::class,
            WordpressContractRepository::class,
            true
        );

        $this->container->bind(
            RoyaltyRepositoryInterface::class,
            WordpressRoyaltyRepository::class,
            true
        );

        // Services
        $this->container->singleton(RoyaltyCalculator::class, function($container) {
            return new RoyaltyCalculator();
        });

        $this->container->singleton(TaxCalculator::class, function($container) {
            return new TaxCalculator(
                $container->get(\RaphaPublishing\Domain\Authors\Repository\AuthorRepositoryInterface::class)
            );
        });

        $this->container->singleton(WooCommerceSalesFetcher::class, function($container) {
            return new WooCommerceSalesFetcher(
                $container->get(\RaphaPublishing\Infrastructure\Commerce\WooCommerce\Adapters\WooCommerceProductAdapter::class),
                $container->get(\RaphaPublishing\Domain\Commerce\Repository\CommerceSyncRepositoryInterface::class)
            );
        });

        // Use Cases
        $this->container->bind(CalculateRoyalties::class, function($container) {
            return new CalculateRoyalties(
                $container->get(ContractRepositoryInterface::class),
                $container->get(RoyaltyRepositoryInterface::class),
                $container->get(\RaphaPublishing\Domain\Books\Repository\BookRepositoryInterface::class),
                $container->get(RoyaltyCalculator::class),
                $container->get(TaxCalculator::class),
                $container->get(WooCommerceSalesFetcher::class),
                $container->get(\RaphaPublishing\Shared\Events\EventDispatcher::class),
                $container->get(\RaphaPublishing\Shared\Logger\LoggerInterface::class)
            );
        });

        $this->container->bind(CreateContract::class, function($container) {
            return new CreateContract(
                $container->get(ContractRepositoryInterface::class),
                $container->get(\RaphaPublishing\Domain\Books\Repository\BookRepositoryInterface::class),
                $container->get(\RaphaPublishing\Domain\Authors\Repository\AuthorRepositoryInterface::class),
                $container->get(\RaphaPublishing\Shared\Events\EventDispatcher::class)
            );
        });

        // Controller
        $this->container->singleton(FinanceController::class, function($container) {
            return new FinanceController(
                $container->get(CalculateRoyalties::class),
                $container->get(CreateContract::class),
                $container->get(ContractRepositoryInterface::class),
                $container->get(RoyaltyRepositoryInterface::class)
            );
        });
    }

    public function boot(): void
    {
        // Enregistrer les routes API
        add_action('rest_api_init', function() {
            $this->container->get(FinanceController::class)->registerRoutes();
        });

        // Ajouter les menus
        add_action('admin_menu', function() {
            add_menu_page(
                'Finance',
                'Finance',
                'manage_woocommerce',
                'rapha-finance',
                [$this, 'renderDashboardPage'],
                'dashicons-chart-pie',
                6
            );

            add_submenu_page(
                'rapha-finance',
                'Contrats',
                'Contrats',
                'manage_woocommerce',
                'rapha-contracts',
                [$this, 'renderContractsPage']
            );

            add_submenu_page(
                'rapha-finance',
                'Redevances',
                'Redevances',
                'manage_woocommerce',
                'rapha-royalties',
                [$this, 'renderRoyaltiesPage']
            );
        });

        // Ajouter un widget au tableau de bord
        add_action('wp_dashboard_setup', function() {
            wp_add_dashboard_widget(
                'rapha_finance_stats',
                '📊 Aperçu Finance RAPHA',
                [$this, 'renderDashboardWidget']
            );
        });

        // Schedule le calcul automatique des redevances
        add_action('rapha_calculate_royalties_cron', function() {
            $period = date('Y-m');
            $this->container->get(CalculateRoyalties::class)->execute($period);
        });

        if (!wp_next_scheduled('rapha_calculate_royalties_cron')) {
            wp_schedule_event(time(), 'monthly', 'rapha_calculate_royalties_cron');
        }
    }

    public function renderDashboardPage(): void
    {
        ?>
        <div class="wrap">
            <h1>📊 Tableau de bord Finance</h1>
            
            <div id="rapha-finance-dashboard" style="margin-top: 20px;">
                <?php
                /** @var FinanceController $controller */
                $controller = $this->container->get(FinanceController::class);
                $stats = $controller->getStats(new \WP_REST_Request())->get_data()['data'] ?? [];
                ?>
                
                <div class="rapha-stats-grid" style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 30px;">
                    <div class="rapha-stat-card" style="background: white; padding: 20px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                        <h3 style="margin: 0; color: #787c82;">Contrats</h3>
                        <p style="font-size: 28px; margin: 10px 0; font-weight: bold;">
                            <?php echo esc_html($stats['contracts']['total'] ?? 0); ?>
                        </p>
                        <span style="color: #00a32a;">Actifs: <?php echo esc_html($stats['contracts']['active'] ?? 0); ?></span>
                    </div>
                    
                    <div class="rapha-stat-card" style="background: white; padding: 20px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                        <h3 style="margin: 0; color: #787c82;">Redevances</h3>
                        <p style="font-size: 28px; margin: 10px 0; font-weight: bold;">
                            <?php echo esc_html($stats['royalties']['total'] ?? 0); ?>
                        </p>
                        <span style="color: #f0a33c;">En attente: <?php echo esc_html($stats['royalties']['pending'] ?? 0); ?></span>
                    </div>
                    
                    <div class="rapha-stat-card" style="background: white; padding: 20px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                        <h3 style="margin: 0; color: #787c82;">Montant total</h3>
                        <p style="font-size: 28px; margin: 10px 0; font-weight: bold;">
                            <?php echo number_format($stats['royalties']['total_amount'] ?? 0, 2); ?> €
                        </p>
                        <span style="color: #00a32a;">Payé: <?php echo number_format($stats['royalties']['total_paid'] ?? 0, 2); ?> €</span>
                    </div>
                    
                    <div class="rapha-stat-card" style="background: white; padding: 20px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                        <h3 style="margin: 0; color: #787c82;">Solde restant</h3>
                        <p style="font-size: 28px; margin: 10px 0; font-weight: bold; color: #d63638;">
                            <?php echo number_format($stats['royalties']['remaining'] ?? 0, 2); ?> €
                        </p>
                        <span style="color: #787c82;">À payer aux auteurs</span>
                    </div>
                </div>
                
                <div style="background: white; padding: 20px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                    <h2>Actions rapides</h2>
                    <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                        <a href="<?php echo admin_url('admin.php?page=rapha-contracts'); ?>" class="button button-primary">
                            ➕ Nouveau contrat
                        </a>
                        <a href="<?php echo admin_url('admin.php?page=rapha-royalties'); ?>" class="button">
                            📊 Voir les redevances
                        </a>
                        <button onclick="calculateRoyalties()" class="button">
                            🔄 Calculer les redevances
                        </button>
                    </div>
                </div>
            </div>
            
            <script>
            function calculateRoyalties() {
                if (!confirm('Voulez-vous lancer le calcul des redevances pour la période en cours ?')) {
                    return;
                }
                
                const period = new Date().toISOString().slice(0, 7);
                
                fetch('/wp-json/rapha/v1/finance/royalties/calculate', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-WP-Nonce': '<?php echo wp_create_nonce('wp_rest'); ?>'
                    },
                    body: JSON.stringify({ period: period })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Calcul terminé avec succès !');
                        location.reload();
                    } else {
                        alert('Erreur: ' + data.message);
                    }
                })
                .catch(error => {
                    alert('Erreur: ' + error.message);
                });
            }
            </script>
        </div>
        <?php
    }

    public function renderContractsPage(): void
    {
        echo '<div class="wrap"><h1>📄 Gestion des Contrats</h1><div id="rapha-contracts-app"></div></div>';
    }

    public function renderRoyaltiesPage(): void
    {
        echo '<div class="wrap"><h1>💰 Gestion des Redevances</h1><div id="rapha-royalties-app"></div></div>';
    }

    public function renderDashboardWidget(): void
    {
        /** @var FinanceController $controller */
        $controller = $this->container->get(FinanceController::class);
        $stats = $controller->getStats(new \WP_REST_Request())->get_data()['data'] ?? [];
        ?>
        <ul style="list-style: none; padding: 0; margin: 0;">
            <li style="padding: 8px 0; border-bottom: 1px solid #eee; display: flex; justify-content: space-between;">
                <span>📄 Contrats actifs</span>
                <strong><?php echo esc_html($stats['contracts']['active'] ?? 0); ?></strong>
            </li>
            <li style="padding: 8px 0; border-bottom: 1px solid #eee; display: flex; justify-content: space-between;">
                <span>💰 Redevances en attente</span>
                <strong><?php echo esc_html($stats['royalties']['pending'] ?? 0); ?></strong>
            </li>
            <li style="padding: 8px 0; border-bottom: 1px solid #eee; display: flex; justify-content: space-between;">
                <span>💶 Montant total dû</span>
                <strong><?php echo number_format($stats['royalties']['remaining'] ?? 0, 2); ?> €</strong>
            </li>
            <li style="padding: 8px 0; display: flex; justify-content: space-between;">
                <span>📊 Voir tous les détails</span>
                <a href="<?php echo admin_url('admin.php?page=rapha-finance'); ?>">→</a>
            </li>
        </ul>
        <?php
    }
}