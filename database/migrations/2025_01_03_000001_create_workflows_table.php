<?php
// database/migrations/2025_01_03_000001_create_workflows_table.php

class CreateWorkflowsTable
{
    public function up(): void
    {
        global $wpdb;
        
        $tableName = $wpdb->prefix . 'rapha_workflows';
        $charsetCollate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS {$tableName} (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            name varchar(255) NOT NULL,
            description text DEFAULT NULL,
            type varchar(50) NOT NULL,
            status varchar(50) NOT NULL DEFAULT 'pending',
            priority varchar(20) NOT NULL DEFAULT 'medium',
            entity_id bigint(20) NOT NULL,
            entity_type varchar(50) NOT NULL,
            created_by bigint(20) NOT NULL,
            assigned_to bigint(20) DEFAULT NULL,
            current_stage_index int(11) NOT NULL DEFAULT 0,
            stages longtext DEFAULT NULL,
            metadata longtext DEFAULT NULL,
            start_date datetime DEFAULT NULL,
            due_date datetime DEFAULT NULL,
            estimated_hours int(11) NOT NULL DEFAULT 0,
            started_at datetime DEFAULT NULL,
            completed_at datetime DEFAULT NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_status (status),
            KEY idx_type (type),
            KEY idx_entity (entity_id, entity_type),
            KEY idx_assignee (assigned_to),
            KEY idx_due_date (due_date)
        ) {$charsetCollate};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);

        // Table des assignments de workflow (pour une traçabilité avancée)
        $assignmentsTable = $wpdb->prefix . 'rapha_workflow_assignments';
        $sqlAssignments = "CREATE TABLE IF NOT EXISTS {$assignmentsTable} (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            workflow_id bigint(20) NOT NULL,
            user_id bigint(20) NOT NULL,
            role varchar(50) NOT NULL,
            assigned_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            completed_at datetime DEFAULT NULL,
            status varchar(50) NOT NULL DEFAULT 'pending',
            notes text DEFAULT NULL,
            PRIMARY KEY (id),
            KEY idx_workflow (workflow_id),
            KEY idx_user (user_id)
        ) {$charsetCollate};";

        dbDelta($sqlAssignments);
    }

    public function down(): void
    {
        global $wpdb;
        
        $wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}rapha_workflow_assignments");
        $wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}rapha_workflows");
    }
}