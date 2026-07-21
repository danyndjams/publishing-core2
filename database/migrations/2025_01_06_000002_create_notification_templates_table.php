<?php
// database/migrations/2025_01_06_000002_create_notification_templates_table.php

class CreateNotificationTemplatesTable
{
    public function up(): void
    {
        global $wpdb;
        
        $tableName = $wpdb->prefix . 'rapha_notification_templates';
        $charsetCollate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS {$tableName} (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            name varchar(100) NOT NULL,
            type varchar(50) NOT NULL,
            channel varchar(20) NOT NULL,
            subject varchar(255) NOT NULL,
            body longtext NOT NULL,
            body_html longtext DEFAULT NULL,
            variables longtext DEFAULT NULL,
            is_active tinyint(1) NOT NULL DEFAULT 1,
            metadata longtext DEFAULT NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY idx_type_channel (type, channel),
            KEY idx_type (type),
            KEY idx_channel (channel)
        ) {$charsetCollate};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);

        // Insérer les templates par défaut
        $this->insertDefaultTemplates();
    }

    private function insertDefaultTemplates(): void
    {
        global $wpdb;
        $tableName = $wpdb->prefix . 'rapha_notification_templates';

        $templates = [
            [
                'name' => 'Livre publié',
                'type' => 'book_published',
                'channel' => 'email',
                'subject' => '📚 Votre livre "{{ book_title }}" est publié !',
                'body' => "Bonjour,\n\nFélicitations ! Votre livre '{{ book_title }}' est maintenant publié et disponible à la vente.\n\nISBN: {{ isbn }}\nPrix: {{ price }}\n\nVous pouvez consulter les détails ici : {{ book_url }}\n\nL'équipe RAPHA Publishing",
                'variables' => json_encode(['book_title', 'isbn', 'price', 'book_url']),
            ],
            [
                'name' => 'Workflow terminé',
                'type' => 'workflow_completed',
                'channel' => 'email',
                'subject' => '🏁 Workflow "{{ workflow_name }}" terminé',
                'body' => "Bonjour,\n\nLe workflow '{{ workflow_name }}' est terminé.\n\nType: {{ workflow_type }}\nDurée: {{ duration }}\n\nConsultez les détails : {{ workflow_url }}\n\nL'équipe RAPHA Publishing",
                'variables' => json_encode(['workflow_name', 'workflow_type', 'duration', 'workflow_url']),
            ],
            [
                'name' => 'Redevances calculées',
                'type' => 'royalty_calculated',
                'channel' => 'email',
                'subject' => '💰 Vos redevances pour la période {{ period }}',
                'body' => "Bonjour,\n\nVos redevances pour la période {{ period }} ont été calculées.\n\nMontant total: {{ total_amount }}\nNombre de ventes: {{ sales_count }}\n\nConsultez le détail : {{ royalty_url }}\n\nL'équipe RAPHA Publishing",
                'variables' => json_encode(['period', 'total_amount', 'sales_count', 'royalty_url']),
            ],
        ];

        foreach ($templates as $template) {
            $existing = $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM $tableName WHERE type = %s AND channel = %s",
                $template['type'],
                $template['channel']
            ));

            if ($existing == 0) {
                $wpdb->insert($tableName, $template);
            }
        }
    }

    public function down(): void
    {
        global $wpdb;
        $wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}rapha_notification_templates");
    }
}