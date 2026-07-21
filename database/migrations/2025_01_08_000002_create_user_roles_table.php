<?php
// database/migrations/2025_01_08_000002_create_user_roles_table.php

class CreateUserRolesTable
{
    public function up(): void
    {
        global $wpdb;
        $tableName = $wpdb->prefix . 'rapha_user_roles';
        $charsetCollate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS {$tableName} (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            user_id bigint(20) NOT NULL,
            role_slug varchar(100) NOT NULL,
            assigned_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY idx_user_role (user_id, role_slug),
            KEY idx_user (user_id),
            KEY idx_role (role_slug)
        ) {$charsetCollate};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
    }

    public function down(): void
    {
        global $wpdb;
        $wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}rapha_user_roles");
    }
}