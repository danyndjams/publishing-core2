<?php

use RaphaPublishing\Kernel\Kernel;
use RaphaPublishing\Container\Container;

if (!defined('ABSPATH')) {
    exit;
}

final class RAPHA_Bootstrap
{
    private $container;

    public function __construct()
    {
        $this->container = new Container();
        $kernel = new Kernel($this->container);
        $kernel->boot();
        $this->registerWordPressHooks();
        
        $moduleManager = $this->container->get(RaphaPublishing\Module\ModuleManager::class);
        $moduleManager->bootModules();
    }

    private function registerWordPressHooks(): void
    {
        add_action('init', function () {
            load_plugin_textdomain('rapha-publishing', false, basename(RAPHA_PUBLISHING_PATH) . '/resources/languages');
        });

        add_action('admin_menu', [$this, 'registerAdminMenus']);

        register_activation_hook(RAPHA_PUBLISHING_PATH . 'publishing-core.php', function () {
            $this->createTables();
        });
    }

    private function createTables(): void
    {
        global $wpdb;
        
        $tableName = $wpdb->prefix . 'rapha_users';
        $charsetCollate = $wpdb->get_charset_collate();
        
        $sql = "CREATE TABLE IF NOT EXISTS {$tableName} (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            wp_user_id bigint(20) NOT NULL,
            email varchar(255) NOT NULL,
            display_name varchar(255) NOT NULL,
            type varchar(50) NOT NULL DEFAULT 'reader',
            status varchar(50) NOT NULL DEFAULT 'pending',
            roles longtext DEFAULT NULL,
            permissions longtext DEFAULT NULL,
            metadata longtext DEFAULT NULL,
            last_login datetime DEFAULT NULL,
            activated_at datetime DEFAULT NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY idx_email (email),
            UNIQUE KEY idx_wp_user (wp_user_id),
            KEY idx_type (type),
            KEY idx_status (status)
        ) {$charsetCollate};";
        
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
        
        $rolesTable = $wpdb->prefix . 'rapha_roles';
        $sqlRoles = "CREATE TABLE IF NOT EXISTS {$rolesTable} (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            name varchar(100) NOT NULL,
            slug varchar(100) NOT NULL UNIQUE,
            description text DEFAULT NULL,
            permissions longtext DEFAULT NULL,
            priority int(11) NOT NULL DEFAULT 0,
            is_default tinyint(1) NOT NULL DEFAULT 0,
            metadata longtext DEFAULT NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_slug (slug)
        ) {$charsetCollate};";
        dbDelta($sqlRoles);
        
        $userRolesTable = $wpdb->prefix . 'rapha_user_roles';
        $sqlUserRoles = "CREATE TABLE IF NOT EXISTS {$userRolesTable} (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            user_id bigint(20) NOT NULL,
            role_slug varchar(100) NOT NULL,
            assigned_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY idx_user_role (user_id, role_slug),
            KEY idx_user (user_id),
            KEY idx_role (role_slug)
        ) {$charsetCollate};";
        dbDelta($sqlUserRoles);
    }

    public function registerAdminMenus(): void
    {
        add_menu_page(
            'RAPHA Publishing',
            'RAPHA Publishing',
            'manage_options',
            'rapha-publishing',
            [$this, 'renderDashboard'],
            'dashicons-book-alt',
            30
        );

        add_submenu_page(
            'rapha-publishing',
            'Livres',
            '📖 Livres',
            'manage_options',
            'rapha-books',
            [$this, 'renderBooksPage']
        );

        add_submenu_page(
            'rapha-publishing',
            'Auteurs',
            '👤 Auteurs',
            'manage_options',
            'rapha-authors',
            [$this, 'renderAuthorsPage']
        );

        add_submenu_page(
            'rapha-publishing',
            'Workflows',
            '🔄 Workflows',
            'manage_options',
            'rapha-workflows',
            [$this, 'renderWorkflowsPage']
        );

        add_submenu_page(
            'rapha-publishing',
            'Finance',
            '💰 Finance',
            'manage_options',
            'rapha-finance',
            [$this, 'renderFinancePage']
        );

        add_submenu_page(
            'rapha-publishing',
            'Commerce',
            '🛒 Commerce',
            'manage_options',
            'rapha-commerce',
            [$this, 'renderCommercePage']
        );

        add_submenu_page(
            'rapha-publishing',
            'Notifications',
            '🔔 Notifications',
            'manage_options',
            'rapha-notifications',
            [$this, 'renderNotificationsPage']
        );

        add_submenu_page(
            'rapha-publishing',
            'Analytics',
            '📊 Analytics',
            'manage_options',
            'rapha-analytics',
            [$this, 'renderAnalyticsPage']
        );

        add_submenu_page(
            'rapha-publishing',
            'Utilisateurs',
            '👥 Utilisateurs',
            'manage_options',
            'rapha-users',
            [$this, 'renderUsersPage']
        );

        add_submenu_page(
            'rapha-publishing',
            'Paramètres',
            '⚙️ Paramètres',
            'manage_options',
            'rapha-settings',
            [$this, 'renderSettingsPage']
        );
    }

    public function renderDashboard(): void
    {
        ?>
        <div class="wrap rapha-admin-wrap">
            <h1>📚 RAPHA Publishing Suite</h1>
            <p>Bienvenue dans votre plateforme d'édition professionnelle.</p>
            
            <div class="stats-grid" style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-top: 30px;">
                <div class="stat-card" style="background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                    <h3 style="margin: 0; color: #787c82; font-size: 14px;">📖 Livres</h3>
                    <p style="font-size: 28px; font-weight: bold; margin: 10px 0;">0</p>
                    <a href="admin.php?page=rapha-books" style="color: #0073aa; text-decoration: none;">Gérer les livres →</a>
                </div>
                
                <div class="stat-card" style="background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                    <h3 style="margin: 0; color: #787c82; font-size: 14px;">👤 Auteurs</h3>
                    <p style="font-size: 28px; font-weight: bold; margin: 10px 0;">0</p>
                    <a href="admin.php?page=rapha-authors" style="color: #0073aa; text-decoration: none;">Gérer les auteurs →</a>
                </div>
                
                <div class="stat-card" style="background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                    <h3 style="margin: 0; color: #787c82; font-size: 14px;">💰 Redevances</h3>
                    <p style="font-size: 28px; font-weight: bold; margin: 10px 0;">0 €</p>
                    <a href="admin.php?page=rapha-finance" style="color: #0073aa; text-decoration: none;">Voir la finance →</a>
                </div>
                
                <div class="stat-card" style="background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                    <h3 style="margin: 0; color: #787c82; font-size: 14px;">🔄 Workflows</h3>
                    <p style="font-size: 28px; font-weight: bold; margin: 10px 0;">0</p>
                    <a href="admin.php?page=rapha-workflows" style="color: #0073aa; text-decoration: none;">Voir les workflows →</a>
                </div>
            </div>
            
            <div style="margin-top: 30px; background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                <h2>🚀 Actions rapides</h2>
                <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                    <a href="admin.php?page=rapha-books&action=add" class="button button-primary">➕ Ajouter un livre</a>
                    <a href="admin.php?page=rapha-authors&action=add" class="button">➕ Ajouter un auteur</a>
                    <a href="admin.php?page=rapha-users&action=add" class="button">👥 Ajouter un utilisateur</a>
                </div>
            </div>
            
            <div style="margin-top: 20px; background: #f6f7f7; padding: 15px; border-radius: 8px;">
                <p style="margin: 0; color: #787c82;">
                    💡 <strong>Astuce :</strong> Utilisez l'API REST pour interagir avec la plateforme : 
                    <code>/wp-json/rapha/v1/</code>
                </p>
            </div>
        </div>
        <?php
    }

    public function renderBooksPage(): void
    {
		 // Vérifier si c'est une action d'ajout
    if (isset($_GET['action']) && $_GET['action'] === 'add') {
        $this->renderSimpleAddBookForm();
        return;
    }
    
        ?>
        <div class="wrap">
            <h1>📖 Gestion des Livres</h1>
            
            <div style="margin: 20px 0;">
                <a href="admin.php?page=rapha-books&action=add" class="button button-primary">➕ Ajouter un livre</a>
                <a href="admin.php?page=rapha-books&action=import" class="button">📥 Importer des livres</a>
            </div>
            
            <div style="background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                <?php
                try {
                    if ($this->container->has(\RaphaPublishing\Domain\Books\Repository\BookRepositoryInterface::class)) {
                        $repository = $this->container->get(\RaphaPublishing\Domain\Books\Repository\BookRepositoryInterface::class);
                        $books = $repository->findAll(1, 50);
                    } else {
                        $books = [];
                    }
                } catch (Exception $e) {
                    $books = [];
                }

                if (empty($books)):
                ?>
                    <div style="text-align: center; padding: 40px 0;">
                        <p style="color: #787c82; font-size: 16px;">📚 Aucun livre pour le moment.</p>
                        <p style="color: #787c82;">Commencez par <a href="admin.php?page=rapha-books&action=add">ajouter votre premier livre</a>.</p>
                    </div>
                <?php else: ?>
                    <table class="widefat">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Titre</th>
                                <th>ISBN</th>
                                <th>Auteur</th>
                                <th>Statut</th>
                                <th>Prix</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($books as $book): ?>
                                <tr>
                                    <td><?php echo esc_html($book->getId()); ?></td>
                                    <td><strong><?php echo esc_html($book->getTitle()); ?></strong></td>
                                    <td><?php echo esc_html($book->getIsbn()); ?></td>
                                    <td><?php echo esc_html($book->getAuthorId() ? 'Auteur #' . $book->getAuthorId() : 'Non assigné'); ?></td>
                                    <td>
                                        <span style="background: <?php echo esc_attr($book->getStatus()->getColor()); ?>20; color: <?php echo esc_attr($book->getStatus()->getColor()); ?>; padding: 2px 10px; border-radius: 12px; font-size: 12px;">
                                            <?php echo esc_html($book->getStatus()->getLabel()); ?>
                                        </span>
                                    </td>
                                    <td><?php echo esc_html($book->getPrice()->getFormatted()); ?></td>
                                    <td>
                                        <a href="admin.php?page=rapha-books&action=edit&id=<?php echo esc_attr($book->getId()); ?>">✏️ Éditer</a>
                                        <a href="admin.php?page=rapha-books&action=delete&id=<?php echo esc_attr($book->getId()); ?>" style="color: #d63638;" onclick="return confirm('Supprimer ce livre ?')">🗑️ Supprimer</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
            
            <div style="margin-top: 20px; background: #f6f7f7; padding: 15px; border-radius: 8px;">
                <p style="margin: 0; color: #787c82;">
                    💡 <strong>API :</strong> <code>GET /wp-json/rapha/v1/books</code>
                </p>
            </div>
        </div>
        <?php
    }

    public function renderAuthorsPage(): void
    {
        ?>
        <div class="wrap">
            <h1>👤 Gestion des Auteurs</h1>
            
            <div style="margin: 20px 0;">
                <a href="admin.php?page=rapha-authors&action=add" class="button button-primary">➕ Ajouter un auteur</a>
            </div>
            
            <div style="background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                <?php
                try {
                    if ($this->container->has(\RaphaPublishing\Domain\Authors\Repository\AuthorRepositoryInterface::class)) {
                        $repository = $this->container->get(\RaphaPublishing\Domain\Authors\Repository\AuthorRepositoryInterface::class);
                        $authors = $repository->findAll(1, 50);
                    } else {
                        $authors = [];
                    }
                } catch (Exception $e) {
                    $authors = [];
                }

                if (empty($authors)):
                ?>
                    <div style="text-align: center; padding: 40px 0;">
                        <p style="color: #787c82; font-size: 16px;">👤 Aucun auteur pour le moment.</p>
                        <p style="color: #787c82;">Commencez par <a href="admin.php?page=rapha-authors&action=add">ajouter votre premier auteur</a>.</p>
                    </div>
                <?php else: ?>
                    <table class="widefat">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nom</th>
                                <th>Email</th>
                                <th>Statut</th>
                                <th>Nationalité</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($authors as $author): ?>
                                <tr>
                                    <td><?php echo esc_html($author->getId()); ?></td>
                                    <td><strong><?php echo esc_html($author->getFullName()); ?></strong></td>
                                    <td><?php echo esc_html($author->getEmail() ?: 'Non renseigné'); ?></td>
                                    <td>
                                        <span style="background: <?php echo esc_attr($author->getStatus()->getColor()); ?>20; color: <?php echo esc_attr($author->getStatus()->getColor()); ?>; padding: 2px 10px; border-radius: 12px; font-size: 12px;">
                                            <?php echo esc_html($author->getStatus()->getLabel()); ?>
                                        </span>
                                    </td>
                                    <td><?php echo esc_html($author->getNationality() ?: 'Non renseignée'); ?></td>
                                    <td>
                                        <a href="admin.php?page=rapha-authors&action=edit&id=<?php echo esc_attr($author->getId()); ?>">✏️ Éditer</a>
                                        <a href="admin.php?page=rapha-authors&action=delete&id=<?php echo esc_attr($author->getId()); ?>" style="color: #d63638;" onclick="return confirm('Supprimer cet auteur ?')">🗑️ Supprimer</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }

    public function renderWorkflowsPage(): void
    {
        ?>
        <div class="wrap">
            <h1>🔄 Gestion des Workflows</h1>
            
            <div style="margin: 20px 0;">
                <a href="admin.php?page=rapha-workflows&action=add" class="button button-primary">➕ Créer un workflow</a>
            </div>
            
            <div style="background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                <div style="text-align: center; padding: 40px 0;">
                    <p style="color: #787c82; font-size: 16px;">🔄 Aucun workflow pour le moment.</p>
                    <p style="color: #787c82;">Les workflows permettent de gérer le processus éditorial.</p>
                </div>
            </div>
        </div>
        <?php
    }

    public function renderFinancePage(): void
    {
        ?>
        <div class="wrap">
            <h1>💰 Gestion Financière</h1>
            
            <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin: 20px 0;">
                <div style="background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                    <h3 style="margin: 0; color: #787c82; font-size: 14px;">📄 Contrats</h3>
                    <p style="font-size: 24px; font-weight: bold; margin: 10px 0;">0</p>
                </div>
                
                <div style="background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                    <h3 style="margin: 0; color: #787c82; font-size: 14px;">💰 Redevances totales</h3>
                    <p style="font-size: 24px; font-weight: bold; margin: 10px 0;">0 €</p>
                </div>
                
                <div style="background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                    <h3 style="margin: 0; color: #787c82; font-size: 14px;">⏳ En attente</h3>
                    <p style="font-size: 24px; font-weight: bold; margin: 10px 0; color: #d63638;">0 €</p>
                </div>
            </div>
            
            <div style="background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                <div style="text-align: center; padding: 20px 0;">
                    <p style="color: #787c82;">💰 Aucune donnée financière pour le moment.</p>
                </div>
            </div>
        </div>
        <?php
    }

    public function renderCommercePage(): void
    {
        ?>
        <div class="wrap">
            <h1>🛒 Gestion du Commerce</h1>
            
            <div style="background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                <?php if (class_exists('WooCommerce')): ?>
                    <p style="color: #00a32a;">✅ WooCommerce est installé et actif</p>
                    <div style="margin-top: 20px;">
                        <p><strong>📊 Statistiques de synchronisation</strong></p>
                        <ul>
                            <li>📚 Livres synchronisés : 0</li>
                            <li>🛒 Produits WooCommerce : 0</li>
                        </ul>
                    </div>
                <?php else: ?>
                    <p style="color: #d63638;">⚠️ WooCommerce n'est pas installé ou actif</p>
                    <p>Le module Commerce nécessite WooCommerce pour fonctionner.</p>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }

    public function renderNotificationsPage(): void
    {
        ?>
        <div class="wrap">
            <h1>🔔 Notifications</h1>
            
            <div style="background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                <div style="text-align: center; padding: 40px 0;">
                    <p style="color: #787c82; font-size: 16px;">🔔 Aucune notification pour le moment.</p>
                    <p style="color: #787c82;">Les notifications apparaîtront ici automatiquement.</p>
                </div>
            </div>
        </div>
        <?php
    }

    public function renderAnalyticsPage(): void
    {
        ?>
        <div class="wrap">
            <h1>📊 Analytics</h1>
            
            <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin: 20px 0;">
                <div style="background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                    <h4 style="margin: 0; color: #787c82;">📚 Livres</h4>
                    <p style="font-size: 24px; font-weight: bold; margin: 10px 0;">0</p>
                </div>
                
                <div style="background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                    <h4 style="margin: 0; color: #787c82;">👤 Auteurs</h4>
                    <p style="font-size: 24px; font-weight: bold; margin: 10px 0;">0</p>
                </div>
                
                <div style="background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                    <h4 style="margin: 0; color: #787c82;">💰 Revenus</h4>
                    <p style="font-size: 24px; font-weight: bold; margin: 10px 0;">0 €</p>
                </div>
                
                <div style="background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                    <h4 style="margin: 0; color: #787c82;">🔄 Workflows</h4>
                    <p style="font-size: 24px; font-weight: bold; margin: 10px 0;">0</p>
                </div>
            </div>
            
            <div style="background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                <div style="text-align: center; padding: 20px 0;">
                    <p style="color: #787c82;">📊 Les données apparaîtront ici une fois que vous aurez créé des livres et des auteurs.</p>
                </div>
            </div>
        </div>
        <?php
    }

    public function renderUsersPage(): void
    {
        ?>
        <div class="wrap">
            <h1>👥 Gestion des Utilisateurs</h1>
            
            <div style="margin: 20px 0;">
                <a href="admin.php?page=rapha-users&action=add" class="button button-primary">➕ Ajouter un utilisateur</a>
            </div>
            
            <div style="background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                <?php
                try {
                    if ($this->container->has(\RaphaPublishing\Domain\Users\Repository\UserRepositoryInterface::class)) {
                        $repository = $this->container->get(\RaphaPublishing\Domain\Users\Repository\UserRepositoryInterface::class);
                        $users = $repository->findAll(1, 50);
                    } else {
                        $users = [];
                    }
                } catch (Exception $e) {
                    $users = [];
                }

                if (empty($users)):
                ?>
                    <div style="text-align: center; padding: 40px 0;">
                        <p style="color: #787c82; font-size: 16px;">👤 Aucun utilisateur RAPHA pour le moment.</p>
                        <p style="color: #787c82;">Les utilisateurs sont synchronisés avec WordPress.</p>
                    </div>
                <?php else: ?>
                    <table class="widefat">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nom</th>
                                <th>Email</th>
                                <th>Type</th>
                                <th>Statut</th>
                                <th>Rôles</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                                <tr>
                                    <td><?php echo esc_html($user->getId()); ?></td>
                                    <td><strong><?php echo esc_html($user->getDisplayName()); ?></strong></td>
                                    <td><?php echo esc_html($user->getEmail()); ?></td>
                                    <td>
                                        <span style="background: #f0f0f1; padding: 2px 10px; border-radius: 12px; font-size: 12px;">
                                            <?php echo esc_html($user->getType()->getLabel()); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span style="background: <?php echo esc_attr($user->getStatus()->getColor()); ?>20; color: <?php echo esc_attr($user->getStatus()->getColor()); ?>; padding: 2px 10px; border-radius: 12px; font-size: 12px;">
                                            <?php echo esc_html($user->getStatus()->getLabel()); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php foreach ($user->getRoles() as $role): ?>
                                            <span style="background: #e0e0e0; padding: 2px 8px; border-radius: 12px; font-size: 11px; margin: 2px;">
                                                <?php echo esc_html($role); ?>
                                            </span>
                                        <?php endforeach; ?>
                                    </td>
                                    <td>
                                        <a href="admin.php?page=rapha-users&action=edit&id=<?php echo esc_attr($user->getId()); ?>">✏️ Éditer</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }

    public function renderSettingsPage(): void
    {
        ?>
        <div class="wrap">
            <h1>⚙️ Paramètres RAPHA Publishing</h1>
            
            <form method="post" action="options.php">
                <?php settings_fields('rapha_settings'); ?>
                <?php do_settings_sections('rapha_settings'); ?>
                
                <div style="background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                    <h2>📚 Général</h2>
                    <table class="form-table">
                        <tr>
                            <th scope="row">Nom de la maison d'édition</th>
                            <td>
                                <input type="text" name="rapha_publisher_name" 
                                       value="<?php echo esc_attr(get_option('rapha_publisher_name', 'Ma Maison d\'Édition')); ?>" 
                                       class="regular-text">
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">Devise par défaut</th>
                            <td>
                                <select name="rapha_default_currency">
                                    <option value="EUR" <?php selected(get_option('rapha_default_currency', 'EUR'), 'EUR'); ?>>EUR - Euro</option>
                                    <option value="USD" <?php selected(get_option('rapha_default_currency'), 'USD'); ?>>USD - Dollar</option>
                                    <option value="GBP" <?php selected(get_option('rapha_default_currency'), 'GBP'); ?>>GBP - Livre sterling</option>
                                    <option value="XOF" <?php selected(get_option('rapha_default_currency'), 'XOF'); ?>>XOF - Franc CFA</option>
                                </select>
                            </td>
                        </tr>
                    </table>
                    
                    <h2>🔔 Notifications</h2>
                    <table class="form-table">
                        <tr>
                            <th scope="row">Email expéditeur</th>
                            <td>
                                <input type="email" name="rapha_from_email" 
                                       value="<?php echo esc_attr(get_option('rapha_from_email', get_option('admin_email'))); ?>" 
                                       class="regular-text">
                            </td>
                        </tr>
                    </table>
                    
                    <h2>🛒 Commerce</h2>
                    <table class="form-table">
                        <tr>
                            <th scope="row">Activer la synchronisation automatique</th>
                            <td>
                                <input type="checkbox" name="rapha_auto_sync" 
                                       value="1" <?php checked(get_option('rapha_auto_sync', 1), 1); ?>>
                                <label>Synchoniser automatiquement les livres vers WooCommerce</label>
                            </td>
                        </tr>
                    </table>
                </div>
                
                <?php submit_button('Enregistrer les paramètres'); ?>
            </form>
        </div>
        <?php
    }
}

private function renderSimpleAddBookForm(): void
{
    ?>
    <div class="wrap">
        <h1>📖 Ajouter un livre (Formulaire simplifié)</h1>
        <p style="color: #787c82;">Ce formulaire est affiché via la méthode renderSimpleAddBookForm()</p>
        
        <div style="background: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); max-width: 600px;">
            <form method="post" action="">
                <table class="form-table">
                    <tr>
                        <th scope="row"><label for="title">Titre *</label></th>
                        <td>
                            <input type="text" id="title" name="title" class="regular-text" required style="width: 100%;">
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="isbn">ISBN *</label></th>
                        <td>
                            <input type="text" id="isbn" name="isbn" class="regular-text" required style="width: 100%;" placeholder="978-2-1234-5678-9">
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="author_id">Auteur *</label></th>
                        <td>
                            <select id="author_id" name="author_id" required style="width: 100%;">
                                <option value="">Sélectionner un auteur</option>
                            </select>
                            <p style="color: #d63638;">⚠️ Aucun auteur disponible. <a href="admin.php?page=rapha-authors&action=add">Ajouter un auteur</a></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="price">Prix (€)</label></th>
                        <td>
                            <input type="number" id="price" name="price" step="0.01" value="0" style="width: 100px;">
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="description">Description</label></th>
                        <td>
                            <textarea id="description" name="description" rows="4" style="width: 100%;"></textarea>
                        </td>
                    </tr>
                </table>
                
                <p class="submit">
                    <button type="submit" name="simple_book_submit" class="button button-primary">💾 Enregistrer</button>
                    <a href="admin.php?page=rapha-books" class="button">⬅️ Retour</a>
                </p>
            </form>
        </div>
    </div>
    <?php
}

new RAPHA_Bootstrap();