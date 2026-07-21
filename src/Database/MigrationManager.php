<?php
// publishing-core/src/Database/MigrationManager.php

namespace RaphaPublishing\Database;

use RaphaPublishing\Container\Container;
use RaphaPublishing\Config\ConfigRepository;
use RaphaPublishing\Logging\Logger;

class MigrationManager
{
    /**
     * @var Container
     */
    private Container $container;

    /**
     * @var Logger
     */
    private Logger $logger;

    /**
     * @var string Le nom de la table des migrations
     */
    private string $tableName = 'rapha_migrations';

    public function __construct(Container $container)
    {
        $this->container = $container;
        $this->logger = $container->get(Logger::class);
        $this->ensureMigrationTable();
    }

    /**
     * Vérifie que la table des migrations existe
     */
    private function ensureMigrationTable(): void
    {
        global $wpdb;

        $tableName = $wpdb->prefix . $this->tableName;

        if ($wpdb->get_var("SHOW TABLES LIKE '$tableName'") !== $tableName) {
            $charset_collate = $wpdb->get_charset_collate();

            $sql = "CREATE TABLE $tableName (
                id bigint(20) NOT NULL AUTO_INCREMENT,
                module varchar(100) NOT NULL,
                migration varchar(255) NOT NULL,
                executed_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY module_migration (module, migration)
            ) $charset_collate;";

            require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
            dbDelta($sql);
        }
    }

    /**
     * Exécute toutes les migrations d'un module
     *
     * @param string $module
     * @param string $path
     * @return array
     */
    public function runModuleMigrations(string $module, string $path): array
    {
        $results = [];

        if (!is_dir($path)) {
            return $results;
        }

        $migrationFiles = glob($path . '/*.php');
        sort($migrationFiles);

        foreach ($migrationFiles as $file) {
            $migrationName = basename($file, '.php');

            if ($this->hasBeenExecuted($module, $migrationName)) {
                continue;
            }

            $className = $this->getMigrationClass($file);

            if ($className && class_exists($className)) {
                $migration = new $className();
                if (method_exists($migration, 'up')) {
                    try {
                        $migration->up();
                        $this->markExecuted($module, $migrationName);
                        $results[] = "Migration {$migrationName} exécutée avec succès.";
                        $this->logger->info("Migration exécutée", [
                            'module' => $module,
                            'migration' => $migrationName,
                        ]);
                    } catch (\Exception $e) {
                        $error = "Erreur lors de la migration {$migrationName}: " . $e->getMessage();
                        $results[] = $error;
                        $this->logger->error($error, ['exception' => $e]);
                    }
                }
            }
        }

        return $results;
    }

    /**
     * Vérifie si une migration a déjà été exécutée
     *
     * @param string $module
     * @param string $migration
     * @return bool
     */
    private function hasBeenExecuted(string $module, string $migration): bool
    {
        global $wpdb;

        $tableName = $wpdb->prefix . $this->tableName;
        $result = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM $tableName WHERE module = %s AND migration = %s",
            $module,
            $migration
        ));

        return $result > 0;
    }

    /**
     * Marque une migration comme exécutée
     *
     * @param string $module
     * @param string $migration
     */
    private function markExecuted(string $module, string $migration): void
    {
        global $wpdb;

        $tableName = $wpdb->prefix . $this->tableName;
        $wpdb->insert($tableName, [
            'module' => $module,
            'migration' => $migration,
        ]);
    }

    /**
     * Récupère le nom de la classe depuis un fichier de migration
     *
     * @param string $file
     * @return string|null
     */
    private function getMigrationClass(string $file): ?string
    {
        $content = file_get_contents($file);
        if (preg_match('/class\s+([a-zA-Z_\x7f-\xff][a-zA-Z0-9_\x7f-\xff]*)/', $content, $matches)) {
            return $matches[1];
        }
        return null;
    }
}