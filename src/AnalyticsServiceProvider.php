<?php
// src/AnalyticsServiceProvider.php

namespace RaphaPublishing;

use RaphaPublishing\Module\ServiceProvider;
use RaphaPublishing\Domain\Analytics\Repository\ReportRepositoryInterface;
use RaphaPublishing\Domain\Analytics\Repository\MetricRepositoryInterface;
use RaphaPublishing\Infrastructure\Analytics\Persistence\WordpressReportRepository;
use RaphaPublishing\Infrastructure\Analytics\Persistence\WordpressMetricRepository;
use RaphaPublishing\Infrastructure\Analytics\Collectors\BookCollector;
use RaphaPublishing\Infrastructure\Analytics\Collectors\AuthorCollector;
use RaphaPublishing\Infrastructure\Analytics\Collectors\SalesCollector;
use RaphaPublishing\Infrastructure\Analytics\Collectors\WorkflowCollector;
use RaphaPublishing\Infrastructure\Analytics\Collectors\FinanceCollector;
use RaphaPublishing\Application\Analytics\UseCases\GenerateReport;
use RaphaPublishing\Application\Analytics\UseCases\GetDashboardData;
use RaphaPublishing\Presentation\Analytics\Api\AnalyticsController;

class AnalyticsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Repositories
        $this->container->bind(
            ReportRepositoryInterface::class,
            WordpressReportRepository::class,
            true
        );

        $this->container->bind(
            MetricRepositoryInterface::class,
            WordpressMetricRepository::class,
            true
        );

        // Collectors
        $this->container->singleton(BookCollector::class, function($container) {
            return new BookCollector(
                $container->get(\RaphaPublishing\Domain\Books\Repository\BookRepositoryInterface::class)
            );
        });

        $this->container->singleton(AuthorCollector::class, function($container) {
            return new AuthorCollector(
                $container->get(\RaphaPublishing\Domain\Authors\Repository\AuthorRepositoryInterface::class)
            );
        });

        $this->container->singleton(SalesCollector::class, function($container) {
            return new SalesCollector(
                $container->get(\RaphaPublishing\Infrastructure\Commerce\WooCommerce\Adapters\WooCommerceProductAdapter::class),
                $container->get(\RaphaPublishing\Domain\Commerce\Repository\CommerceSyncRepositoryInterface::class)
            );
        });

        $this->container->singleton(WorkflowCollector::class, function($container) {
            return new WorkflowCollector(
                $container->get(\RaphaPublishing\Domain\Workflow\Repository\WorkflowRepositoryInterface::class)
            );
        });

        $this->container->singleton(FinanceCollector::class, function($container) {
            return new FinanceCollector(
                $container->get(\RaphaPublishing\Domain\Finance\Repository\ContractRepositoryInterface::class),
                $container->get(\RaphaPublishing\Domain\Finance\Repository\RoyaltyRepositoryInterface::class)
            );
        });

        // Use Cases
        $this->container->bind(GenerateReport::class, function($container) {
            return new GenerateReport(
                $container->get(ReportRepositoryInterface::class),
                $container->get(BookCollector::class),
                $container->get(AuthorCollector::class),
                $container->get(SalesCollector::class),
                $container->get(WorkflowCollector::class),
                $container->get(FinanceCollector::class),
                $container->get(\RaphaPublishing\Shared\Events\EventDispatcher::class),
                $container->get(\RaphaPublishing\Shared\Logger\LoggerInterface::class)
            );
        });

        $this->container->bind(GetDashboardData::class, function($container) {
            return new GetDashboardData(
                $container->get(BookCollector::class),
                $container->get(AuthorCollector::class),
                $container->get(SalesCollector::class),
                $container->get(WorkflowCollector::class),
                $container->get(FinanceCollector::class)
            );
        });

        // Controller
        $this->container->singleton(AnalyticsController::class, function($container) {
            return new AnalyticsController(
                $container->get(GenerateReport::class),
                $container->get(GetDashboardData::class),
                $container->get(ReportRepositoryInterface::class),
                $container->get(MetricRepositoryInterface::class)
            );
        });
    }

    public function boot(): void
    {
        // Enregistrer les routes API
        add_action('rest_api_init', function() {
            $this->container->get(AnalyticsController::class)->registerRoutes();
        });

        // Ajouter les menus
        add_action('admin_menu', function() {
            add_menu_page(
                'Analytics',
                'Analytics',
                'edit_posts',
                'rapha-analytics',
                [$this, 'renderDashboardPage'],
                'dashicons-chart-area',
                8
            );

            add_submenu_page(
                'rapha-analytics',
                'Rapports',
                'Rapports',
                'edit_posts',
                'rapha-reports',
                [$this, 'renderReportsPage']
            );
        });

        // Ajouter un widget au tableau de bord
        add_action('wp_dashboard_setup', function() {
            wp_add_dashboard_widget(
                'rapha_analytics_widget',
                '📊 Aperçu Analytics',
                [$this, 'renderDashboardWidget']
            );
        });
    }

    public function renderDashboardPage(): void
    {
        ?>
        <div class="wrap">
            <h1>📊 Tableau de bord Analytics</h1>
            
            <div id="rapha-analytics-dashboard" style="margin-top: 20px;">
                <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 30px;">
                    <div class="rapha-stat-card" style="background: white; padding: 20px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                        <h3 style="margin: 0; color: #787c82;">📚 Livres</h3>
                        <p style="font-size: 28px; margin: 10px 0; font-weight: bold;" id="total-books">-</p>
                        <span id="books-change" style="color: #787c82;"></span>
                    </div>
                    
                    <div class="rapha-stat-card" style="background: white; padding: 20px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                        <h3 style="margin: 0; color: #787c82;">👥 Auteurs</h3>
                        <p style="font-size: 28px; margin: 10px 0; font-weight: bold;" id="total-authors">-</p>
                        <span id="authors-change" style="color: #787c82;"></span>
                    </div>
                    
                    <div class="rapha-stat-card" style="background: white; padding: 20px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                        <h3 style="margin: 0; color: #787c82;">💰 Revenus</h3>
                        <p style="font-size: 28px; margin: 10px 0; font-weight: bold;" id="total-revenue">-</p>
                        <span id="revenue-change" style="color: #787c82;"></span>
                    </div>
                    
                    <div class="rapha-stat-card" style="background: white; padding: 20px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                        <h3 style="margin: 0; color: #787c82;">🔄 Workflows</h3>
                        <p style="font-size: 28px; margin: 10px 0; font-weight: bold;" id="total-workflows">-</p>
                        <span id="workflows-change" style="color: #787c82;"></span>
                    </div>
                </div>
            </div>
        </div>

        <script>
        jQuery(document).ready(function($) {
            // Charger les données du dashboard
            $.ajax({
                url: '/wp-json/rapha/v1/analytics/dashboard',
                headers: {
                    'X-WP-Nonce': '<?php echo wp_create_nonce('wp_rest'); ?>'
                },
                success: function(response) {
                    if (response.success) {
                        const data = response.data;
                        
                        // Mettre à jour les métriques
                        if (data.metrics) {
                            data.metrics.forEach(function(metric) {
                                const id = metric.type.replace('_', '-');
                                const element = document.getElementById(id);
                                if (element) {
                                    element.textContent = metric.value;
                                    
                                    // Ajouter le changement
                                    const changeElement = document.getElementById(id + '-change');
                                    if (changeElement && metric.change) {
                                        const change = parseFloat(metric.change);
                                        const color = change >= 0 ? '#00a32a' : '#d63638';
                                        const arrow = change >= 0 ? '↑' : '↓';
                                        changeElement.innerHTML = `<span style="color: ${color}">${arrow} ${Math.abs(change).toFixed(1)}%</span>`;
                                    }
                                }
                            });
                        }
                    }
                }
            });
        });
        </script>
        <?php
    }

    public function renderReportsPage(): void
    {
        echo '<div class="wrap"><h1>📄 Rapports</h1><div id="rapha-reports-app"></div></div>';
    }

    public function renderDashboardWidget(): void
    {
        ?>
        <div style="padding: 0 12px 12px 12px;">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                <div>
                    <p style="margin: 0; color: #787c82; font-size: 12px;">📚 Livres</p>
                    <p style="margin: 0; font-size: 20px; font-weight: bold;" id="widget-books">-</p>
                </div>
                <div>
                    <p style="margin: 0; color: #787c82; font-size: 12px;">👥 Auteurs</p>
                    <p style="margin: 0; font-size: 20px; font-weight: bold;" id="widget-authors">-</p>
                </div>
                <div>
                    <p style="margin: 0; color: #787c82; font-size: 12px;">💰 Revenus</p>
                    <p style="margin: 0; font-size: 20px; font-weight: bold;" id="widget-revenue">-</p>
                </div>
                <div>
                    <p style="margin: 0; color: #787c82; font-size: 12px;">🔄 Workflows</p>
                    <p style="margin: 0; font-size: 20px; font-weight: bold;" id="widget-workflows">-</p>
                </div>
            </div>
            <p style="margin: 10px 0 0 0; text-align: center;">
                <a href="<?php echo admin_url('admin.php?page=rapha-analytics'); ?>">Voir le tableau de bord complet →</a>
            </p>
        </div>

        <script>
        jQuery(document).ready(function($) {
            $.ajax({
                url: '/wp-json/rapha/v1/analytics/dashboard',
                headers: {
                    'X-WP-Nonce': '<?php echo wp_create_nonce('wp_rest'); ?>'
                },
                success: function(response) {
                    if (response.success) {
                        const data = response.data;
                        if (data.metrics) {
                            data.metrics.forEach(function(metric) {
                                const id = 'widget-' + metric.type.replace('_', '-');
                                const element = document.getElementById(id);
                                if (element) {
                                    element.textContent = metric.value;
                                }
                            });
                        }
                    }
                }
            });
        });
        </script>
        <?php
    }
}