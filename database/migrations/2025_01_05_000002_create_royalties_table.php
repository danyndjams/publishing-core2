<?php
// database/migrations/2025_01_05_000002_create_royalties_table.php

class CreateRoyaltiesTable
{
    public function up(): void
    {
        global $wpdb;
        
        $tableName = $wpdb->prefix . 'rapha_royalties';
        $charsetCollate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS {$tableName} (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            contract_id bigint(20) NOT NULL,
            book_id bigint(20) NOT NULL,
            author_id bigint(20) NOT NULL,
            amount decimal(10,2) NOT NULL,
            amount_paid decimal(10,2) NOT NULL DEFAULT 0,
            tax_withheld decimal(10,2) NOT NULL DEFAULT 0,
            currency varchar(3) NOT NULL DEFAULT 'EUR',
            period varchar(20) NOT NULL,
            status varchar(50) NOT NULL DEFAULT 'pending',
            sales_count int(11) NOT NULL DEFAULT 0,
            sales_total decimal(10,2) NOT NULL DEFAULT 0,
            calculated_at datetime NOT NULL,
            paid_at datetime DEFAULT NULL,
            metadata longtext DEFAULT NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_contract (contract_id),
            KEY idx_book (book_id),
            KEY idx_author (author_id),
            KEY idx_period (period),
            KEY idx_status (status)
        ) {$charsetCollate};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
    }

    public function down(): void
    {
        global $wpdb;
        $wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}rapha_royalties");
    }
}