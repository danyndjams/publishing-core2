<?php
// database/migrations/2025_01_01_000001_create_books_table.php

class CreateBooksTable
{
    public function up(): void
    {
        global $wpdb;
        
        $tableName = $wpdb->prefix . 'rapha_books';
        $charsetCollate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS {$tableName} (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            title varchar(255) NOT NULL,
            subtitle varchar(255) DEFAULT '',
            isbn varchar(20) NOT NULL UNIQUE,
            description text DEFAULT NULL,
            author_id bigint(20) DEFAULT NULL,
            publisher_id bigint(20) DEFAULT NULL,
            status varchar(50) NOT NULL DEFAULT 'draft',
            price decimal(10,2) NOT NULL DEFAULT 0.00,
            currency varchar(3) NOT NULL DEFAULT 'EUR',
            page_count int(11) NOT NULL DEFAULT 0,
            language varchar(5) NOT NULL DEFAULT 'fr',
            cover_image varchar(255) DEFAULT NULL,
            publication_date datetime DEFAULT NULL,
            submission_date datetime DEFAULT NULL,
            metadata longtext DEFAULT NULL,
            tags longtext DEFAULT NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_status (status),
            KEY idx_author (author_id),
            KEY idx_isbn (isbn)
        ) {$charsetCollate};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);

        // Index supplémentaire pour la recherche full-text
        $wpdb->query("ALTER TABLE {$tableName} ADD FULLTEXT idx_fulltext (title, subtitle, description)");
    }

    public function down(): void
    {
        global $wpdb;
        $tableName = $wpdb->prefix . 'rapha_books';
        $wpdb->query("DROP TABLE IF EXISTS {$tableName}");
    }
}