<?php
// src/NotificationsServiceProvider.php

namespace RaphaPublishing;

use RaphaPublishing\Module\ServiceProvider;
use RaphaPublishing\Domain\Notifications\Repository\NotificationRepositoryInterface;
use RaphaPublishing\Domain\Notifications\Repository\NotificationTemplateRepositoryInterface;
use RaphaPublishing\Infrastructure\Notifications\Persistence\WordpressNotificationRepository;
use RaphaPublishing\Infrastructure\Notifications\Persistence\WordpressNotificationTemplateRepository;
use RaphaPublishing\Infrastructure\Notifications\Channels\EmailChannel;
use RaphaPublishing\Infrastructure\Notifications\Channels\DatabaseChannel;
use RaphaPublishing\Infrastructure\Notifications\Channels\SlackChannel;
use RaphaPublishing\Infrastructure\Notifications\Channels\WebhookChannel;
use RaphaPublishing\Infrastructure\Notifications\Services\EmailService;
use RaphaPublishing\Application\Notifications\UseCases\SendNotification;
use RaphaPublishing\Application\Notifications\UseCases\CreateNotificationTemplate;
use RaphaPublishing\Presentation\Notifications\Api\NotificationController;

class NotificationsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Repositories
        $this->container->bind(
            NotificationRepositoryInterface::class,
            WordpressNotificationRepository::class,
            true
        );

        $this->container->bind(
            NotificationTemplateRepositoryInterface::class,
            WordpressNotificationTemplateRepository::class,
            true
        );

        // Services
        $this->container->singleton(EmailService::class, function($container) {
            return new EmailService();
        });

        // Canaux
        $this->container->singleton(EmailChannel::class, function($container) {
            return new EmailChannel(
                $container->get(EmailService::class)
            );
        });

        $this->container->singleton(DatabaseChannel::class, function($container) {
            return new DatabaseChannel(
                $container->get(NotificationRepositoryInterface::class)
            );
        });

        $this->container->singleton(SlackChannel::class, function($container) {
            return new SlackChannel(
                $container->get(\RaphaPublishing\Shared\Logger\LoggerInterface::class)
            );
        });

        $this->container->singleton(WebhookChannel::class, function($container) {
            return new WebhookChannel(
                $container->get(\RaphaPublishing\Shared\Logger\LoggerInterface::class)
            );
        });

        // Use Cases
        $this->container->bind(SendNotification::class, function($container) {
            return new SendNotification(
                $container->get(NotificationRepositoryInterface::class),
                $container->get(EmailChannel::class),
                $container->get(DatabaseChannel::class),
                $container->get(SlackChannel::class),
                $container->get(WebhookChannel::class),
                $container->get(\RaphaPublishing\Shared\Events\EventDispatcher::class),
                $container->get(\RaphaPublishing\Shared\Logger\LoggerInterface::class)
            );
        });

        $this->container->bind(CreateNotificationTemplate::class, function($container) {
            return new CreateNotificationTemplate(
                $container->get(NotificationTemplateRepositoryInterface::class)
            );
        });

        // Controller
        $this->container->singleton(NotificationController::class, function($container) {
            return new NotificationController(
                $container->get(SendNotification::class),
                $container->get(CreateNotificationTemplate::class),
                $container->get(NotificationRepositoryInterface::class),
                $container->get(NotificationTemplateRepositoryInterface::class)
            );
        });
    }

    public function boot(): void
    {
        // Enregistrer les routes API
        add_action('rest_api_init', function() {
            $this->container->get(NotificationController::class)->registerRoutes();
        });

        // Ajouter les menus
        add_action('admin_menu', function() {
            add_menu_page(
                'Notifications',
                'Notifications',
                'edit_posts',
                'rapha-notifications',
                [$this, 'renderDashboardPage'],
                'dashicons-email-alt',
                7
            );

            add_submenu_page(
                'rapha-notifications',
                'Templates',
                'Templates',
                'manage_options',
                'rapha-notification-templates',
                [$this, 'renderTemplatesPage']
            );

            add_submenu_page(
                'rapha-notifications',
                'Paramètres',
                'Paramètres',
                'manage_options',
                'rapha-notification-settings',
                [$this, 'renderSettingsPage']
            );
        });

        // Ajouter un widget au tableau de bord
        add_action('wp_dashboard_setup', function() {
            wp_add_dashboard_widget(
                'rapha_notifications_widget',
                '🔔 Notifications récentes',
                [$this, 'renderDashboardWidget']
            );
        });

        // Enregistrer les listeners d'événements
        $this->registerEventListeners();
    }

    private function registerEventListeners(): void
    {
        /** @var \RaphaPublishing\Shared\Events\EventDispatcher $dispatcher */
        $dispatcher = $this->container->get(\RaphaPublishing\Shared\Events\EventDispatcher::class);

        // Book Published
        $dispatcher->listen(
            \RaphaPublishing\Domain\Books\Events\BookPublished::class,
            function($event) {
                $listener = new \RaphaPublishing\Infrastructure\Notifications\Listeners\SendBookPublishedNotification(
                    $this->container->get(SendNotification::class)
                );
                $listener->handle($event);
            }
        );

        // Workflow Completed
        $dispatcher->listen(
            \RaphaPublishing\Domain\Workflow\Events\WorkflowCompleted::class,
            function($event) {
                $listener = new \RaphaPublishing\Infrastructure\Notifications\Listeners\SendWorkflowCompletedNotification(
                    $this->container->get(SendNotification::class)
                );
                $listener->handle($event);
            }
        );
    }

    public function renderDashboardPage(): void
    {
        ?>
        <div class="wrap">
            <h1>🔔 Notifications</h1>
            
            <?php
            $userId = get_current_user_id();
            $notifications = $this->container->get(NotificationRepositoryInterface::class)
                ->findByUser($userId, 50);
            $unreadCount = $this->container->get(NotificationRepositoryInterface::class)
                ->countUnread($userId);
            ?>
            
            <div style="margin-bottom: 20px;">
                <span style="font-size: 16px; background: #f0f0f1; padding: 8px 16px; border-radius: 4px;">
                    Non lues: <strong style="color: #d63638;"><?php echo esc_html($unreadCount); ?></strong>
                </span>
                <button onclick="markAllAsRead()" class="button button-primary" style="margin-left: 10px;">
                    Tout marquer comme lu
                </button>
            </div>
            
            <div id="rapha-notifications-list">
                <?php if (empty($notifications)): ?>
                    <div style="background: white; padding: 40px; text-align: center; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                        <p style="font-size: 18px; color: #787c82;">Aucune notification pour le moment</p>
                        <p style="color: #787c82;">Les notifications apparaîtront ici lorsque des événements importants se produiront.</p>
                    </div>
                <?php else: ?>
                    <div style="background: white; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); overflow: hidden;">
                        <?php foreach ($notifications as $notification): ?>
                            <div class="rapha-notification-item" 
                                 style="padding: 15px 20px; border-bottom: 1px solid #f0f0f1; <?php echo $notification->getStatus()->isRead() ? '' : 'background: #f6f7f7; border-left: 4px solid #0073aa;'; ?>">
                                <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                                    <div style="flex: 1;">
                                        <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 5px;">
                                            <span style="font-size: 20px;"><?php echo esc_html($notification->getType()->getIcon()); ?></span>
                                            <h3 style="margin: 0; font-size: 16px;">
                                                <?php echo esc_html($notification->getTitle()); ?>
                                                <?php if (!$notification->getStatus()->isRead()): ?>
                                                    <span style="background: #0073aa; color: white; padding: 2px 8px; border-radius: 12px; font-size: 11px; margin-left: 8px;">Nouveau</span>
                                                <?php endif; ?>
                                            </h3>
                                        </div>
                                        <p style="margin: 5px 0 0 0; color: #50575e; white-space: pre-wrap;">
                                            <?php echo esc_html($notification->getBody()); ?>
                                        </p>
                                        <?php if (!empty($notification->getData())): ?>
                                            <details style="margin-top: 10px;">
                                                <summary style="cursor: pointer; color: #0073aa; font-size: 13px;">Voir les détails</summary>
                                                <pre style="background: #f0f0f1; padding: 10px; border-radius: 4px; margin-top: 5px; font-size: 12px;">
                                                    <?php echo esc_html(json_encode($notification->getData(), JSON_PRETTY_PRINT)); ?>
                                                </pre>
                                            </details>
                                        <?php endif; ?>
                                    </div>
                                    <div style="text-align: right; min-width: 120px;">
                                        <span style="font-size: 12px; color: #787c82;">
                                            <?php echo esc_html($notification->getCreatedAt()->format('d/m/Y H:i')); ?>
                                        </span>
                                        <br>
                                        <span style="font-size: 12px; padding: 2px 8px; border-radius: 3px; background: <?php echo esc_attr($notification->getPriority()->getColor()); ?>20; color: <?php echo esc_attr($notification->getPriority()->getColor()); ?>;">
                                            <?php echo esc_html($notification->getPriority()->getLabel()); ?>
                                        </span>
                                        <?php if (!$notification->getStatus()->isRead()): ?>
                                            <br>
                                            <button onclick="markAsRead(<?php echo esc_js($notification->getId()); ?>)" 
                                                    class="button button-small" 
                                                    style="margin-top: 5px;">
                                                Marquer comme lu
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <script>
        function markAsRead(id) {
            fetch('/wp-json/rapha/v1/notifications/' + id + '/read', {
                method: 'POST',
                headers: {
                    'X-WP-Nonce': '<?php echo wp_create_nonce('wp_rest'); ?>'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                }
            })
            .catch(error => console.error('Erreur:', error));
        }

        function markAllAsRead() {
            if (!confirm('Voulez-vous marquer toutes les notifications comme lues ?')) {
                return;
            }

            fetch('/wp-json/rapha/v1/notifications/read-all', {
                method: 'POST',
                headers: {
                    'X-WP-Nonce': '<?php echo wp_create_nonce('wp_rest'); ?>'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                }
            })
            .catch(error => console.error('Erreur:', error));
        }
        </script>
        <?php
    }

    public function renderTemplatesPage(): void
    {
        ?>
        <div class="wrap">
            <h1>📝 Templates de notifications</h1>
            <div id="rapha-templates-app"></div>
        </div>
        <?php
    }

    public function renderSettingsPage(): void
    {
        ?>
        <div class="wrap">
            <h1>⚙️ Paramètres des notifications</h1>
            <form method="post" action="options.php">
                <?php
                settings_fields('rapha_notification_settings');
                do_settings_sections('rapha_notification_settings');
                ?>
                <table class="form-table">
                    <tr>
                        <th scope="row">Slack Webhook URL</th>
                        <td>
                            <input type="url" name="rapha_slack_webhook_url" 
                                   value="<?php echo esc_attr(get_option('rapha_slack_webhook_url', '')); ?>" 
                                   class="regular-text">
                            <p class="description">URL du webhook Slack pour les notifications</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">Email expéditeur</th>
                        <td>
                            <input type="email" name="rapha_from_email" 
                                   value="<?php echo esc_attr(get_option('rapha_from_email', get_option('admin_email'))); ?>" 
                                   class="regular-text">
                            <p class="description">Email utilisé comme expéditeur pour les notifications</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">Nom de l'expéditeur</th>
                        <td>
                            <input type="text" name="rapha_from_name" 
                                   value="<?php echo esc_attr(get_option('rapha_from_name', 'RAPHA Publishing')); ?>" 
                                   class="regular-text">
                            <p class="description">Nom affiché comme expéditeur</p>
                        </td>
                    </tr>
                </table>
                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }

    public function renderDashboardWidget(): void
    {
        $userId = get_current_user_id();
        $notifications = $this->container->get(NotificationRepositoryInterface::class)
            ->findUnreadByUser($userId, 5);
        $count = $this->container->get(NotificationRepositoryInterface::class)
            ->countUnread($userId);
        ?>
        <div style="padding: 0 12px 12px 12px;">
            <?php if ($count > 0): ?>
                <p style="margin: 0 0 10px 0; color: #d63638;">
                    🔔 <strong><?php echo esc_html($count); ?></strong> notification(s) non lue(s)
                </p>
            <?php else: ?>
                <p style="margin: 0 0 10px 0; color: #00a32a;">
                    ✅ Aucune notification non lue
                </p>
            <?php endif; ?>
            
            <?php if (!empty($notifications)): ?>
                <ul style="list-style: none; padding: 0; margin: 0;">
                    <?php foreach ($notifications as $notification): ?>
                        <li style="padding: 8px 0; border-bottom: 1px solid #f0f0f1; display: flex; align-items: center; gap: 8px;">
                            <span><?php echo esc_html($notification->getType()->getIcon()); ?></span>
                            <span style="flex: 1; font-size: 13px;">
                                <?php echo esc_html($notification->getTitle()); ?>
                            </span>
                            <a href="<?php echo admin_url('admin.php?page=rapha-notifications'); ?>" 
                               style="font-size: 12px; color: #0073aa; text-decoration: none;">
                                Voir
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <?php if ($count > 5): ?>
                    <p style="margin: 10px 0 0 0; text-align: center;">
                        <a href="<?php echo admin_url('admin.php?page=rapha-notifications'); ?>">
                            Voir toutes les notifications (<?php echo esc_html($count); ?>)
                        </a>
                    </p>
                <?php endif; ?>
            <?php else: ?>
                <p style="color: #787c82; text-align: center; margin: 0;">
                    Aucune notification récente
                </p>
            <?php endif; ?>
            
            <p style="margin: 10px 0 0 0; text-align: center;">
                <a href="<?php echo admin_url('admin.php?page=rapha-notifications'); ?>" class="button button-small">
                    Gérer les notifications
                </a>
            </p>
        </div>
        <?php
    }
}