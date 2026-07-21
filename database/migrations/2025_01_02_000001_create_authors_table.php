<?php
// database/migrations/2025_01_02_000001_create_authors_table.php

class CreateAuthorsTable
{
    public function up(): void
    {
        global $wpdb;
        
        $tableName = $wpdb->prefix . 'rapha_authors';
        $charsetCollate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS {$tableName} (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            first_name varchar(100) NOT NULL,
            last_name varchar(100) NOT NULL,
            middle_name varchar(100) DEFAULT NULL,
            prefix varchar(50) DEFAULT NULL,
            suffix varchar(50) DEFAULT NULL,
            biography longtext NOT NULL,
            biography_excerpt text DEFAULT NULL,
            status varchar(50) NOT NULL DEFAULT 'pending',
            email varchar(255) DEFAULT NULL UNIQUE,
            phone varchar(50) DEFAULT NULL,
            website varchar(255) DEFAULT NULL,
            avatar varchar(255) DEFAULT NULL,
            social_links longtext DEFAULT NULL,
            specialties longtext DEFAULT NULL,
            metadata longtext DEFAULT NULL,
            user_id bigint(20) DEFAULT NULL,
            birth_date date DEFAULT NULL,
            nationality varchar(100) DEFAULT NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_status (status),
            KEY idx_email (email),
            KEY idx_user (user_id),
            KEY idx_name (last_name, first_name),
            FULLTEXT idx_fulltext (first_name, last_name, biography, email)
        ) {$charsetCollate};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
    }

    public function down(): void
    {
        global $wpdb;
        $tableName = $wpdb->prefix . 'rapha_authors';
        $wpdb->query("DROP TABLE IF EXISTS {$tableName}");
    }
}