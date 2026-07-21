<?php
// database/migrations/2025_01_08_000001_create_roles_table.php

class CreateRolesTable
{
    public function up(): void
    {
        global $wpdb;
        $tableName = $wpdb->prefix . 'rapha_roles';
        $charsetCollate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS {$tableName} (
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

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);

        // Insérer les rôles par défaut
        $this->insertDefaultRoles();
    }

    private function insertDefaultRoles(): void
    {
        global $wpdb;
        $tableName = $wpdb->prefix . 'rapha_roles';

        $roles = [
            [
                'name' => 'Administrateur',
                'slug' => 'administrator',
                'description' => 'Accès complet à toutes les fonctionnalités',
                'permissions' => json_encode(['*']),
                'priority' => 100,
                'is_default' => 0,
            ],
            [
                'name' => 'Éditeur',
                'slug' => 'editor',
                'description' => 'Peut gérer les livres et les workflows',
                'permissions' => json_encode([
                    'book.create',
                    'book.read',
                    'book.update',
                    'book.publish',
                    'author.create',
                    'author.read',
                    'author.update',
                    'workflow.start',
                    'workflow.advance',
                    'workflow.assign',
                    'finance.read',
                ]),
                'priority' => 80,
                'is_default' => 0,
            ],
            [
                'name' => 'Auteur',
                'slug' => 'author',
                'description' => 'Peut créer et gérer ses propres livres',
                'permissions' => json_encode([
                    'book.create',
                    'book.read',
                    'book.update',
                    'author.read',
                    'workflow.start',
                ]),
                'priority' => 60,
                'is_default' => 0,
            ],
            [
                'name' => 'Relecteur',
                'slug' => 'reviewer',
                'description' => 'Peut relire et évaluer les livres',
                'permissions' => json_encode([
                    'book.read',
                    'workflow.advance',
                    'workflow.reject',
                    'author.read',
                ]),
                'priority' => 40,
                'is_default' => 0,
            ],
            [
                'name' => 'Lecteur',
                'slug' => 'reader',
                'description' => 'Peut lire les livres publiés',
                'permissions' => json_encode([
                    'book.read',
                    'author.read',
                ]),
                'priority' => 20,
                'is_default' => 0,
            ],
        ];

        foreach ($roles as $role) {
            $existing = $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM $tableName WHERE slug = %s",
                $role['slug']
            ));

            if ($existing == 0) {
                $wpdb->insert($tableName, $role);
            }
        }
    }

    public function down(): void
    {
        global $wpdb;
        $wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}rapha_roles");
    }
}