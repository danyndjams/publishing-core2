<?php
// database/migrations/2025_01_05_000001_create_contracts_table.php

class CreateContractsTable
{
    public function up(): void
    {
        global $wpdb;
        
        $tableName = $wpdb->prefix . 'rapha_contracts';
        $charsetCollate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS {$tableName} (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            author_id bigint(20) NOT NULL,
            book_id bigint(20) NOT NULL,
            reference varchar(50) NOT NULL UNIQUE,
            royalty_rate decimal(10,2) NOT NULL,
            royalty_type varchar(50) NOT NULL,
            royalty_tiers longtext DEFAULT NULL,
            advance_payment decimal(10,2) NOT NULL DEFAULT 0,
            advance_paid decimal(10,2) NOT NULL DEFAULT 0,
            currency varchar(3) NOT NULL DEFAULT 'EUR',
            territories longtext NOT NULL,
            formats longtext NOT NULL,
            status varchar(50) NOT NULL DEFAULT 'draft',
            start_date date DEFAULT NULL,
            end_date date DEFAULT NULL,
            signed_date datetime DEFAULT NULL,
            clauses longtext DEFAULT NULL,
            metadata longtext DEFAULT NULL,
            pdf_path varchar(255) DEFAULT NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY idx_reference (reference),
            KEY idx_author (author_id),
            KEY idx_book (book_id),
            KEY idx_status (status)
        ) {$charsetCollate};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
    }

    public function down(): void
    {
        global $wpdb;
        $wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}rapha_contracts");
    }
}