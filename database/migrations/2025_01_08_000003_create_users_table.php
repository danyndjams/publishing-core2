<?php
// database/migrations/2025_01_08_000003_create_users_table.php

class CreateUsersTable
{
    public function up(): void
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
    }

    public function down(): void
    {
        global $wpdb;
        $wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}rapha_users");
        $wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}rapha_user_roles");
    }
}