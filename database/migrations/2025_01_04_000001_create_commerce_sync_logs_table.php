<?php
// database/migrations/2025_01_04_000001_create_commerce_sync_logs_table.php

class CreateCommerceSyncLogsTable
{
    public function up(): void
    {
        global $wpdb;
        
        $tableName = $wpdb->prefix . 'rapha_commerce_sync';
        $charsetCollate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS {$tableName} (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            book_id bigint(20) NOT NULL,
            woo_commerce_product_id bigint(20) DEFAULT NULL,
            status varchar(50) NOT NULL DEFAULT 'pending_sync',
            sync_error text DEFAULT NULL,
            last_sync_error_at datetime DEFAULT NULL,
            synced_at datetime DEFAULT NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY idx_book (book_id),
            KEY idx_status (status),
            KEY idx_woo_product (woo_commerce_product_id)
        ) {$charsetCollate};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);

        // Ajouter une colonne pour les métadonnées si besoin
        $wpdb->query("ALTER TABLE {$tableName} ADD COLUMN IF NOT EXISTS metadata longtext DEFAULT NULL");
    }

    public function down(): void
    {
        global $wpdb;
        $tableName = $wpdb->prefix . 'rapha_commerce_sync';
        $wpdb->query("DROP TABLE IF EXISTS {$tableName}");
    }
}