<?php
// src/Infrastructure/Commerce/WooCommerce/Persistence/WooCommerceSyncRepository.php

namespace RaphaPublishing\Infrastructure\Commerce\WooCommerce\Persistence;

use RaphaPublishing\Domain\Commerce\Entity\CommerceProduct;
use RaphaPublishing\Domain\Commerce\Repository\CommerceSyncRepositoryInterface;

class WooCommerceSyncRepository implements CommerceSyncRepositoryInterface
{
    private string $tableName;

    public function __construct()
    {
        global $wpdb;
        $this->tableName = $wpdb->prefix . 'rapha_commerce_sync';
    }

    public function findByBookId(int $bookId): ?CommerceProduct
    {
        global $wpdb;

        $result = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM {$this->tableName} WHERE book_id = %d",
                $bookId
            ),
            ARRAY_A
        );

        if (!$result) {
            return null;
        }

        return $this->hydrate($result);
    }

    public function findByWooCommerceProductId(int $wooCommerceProductId): ?CommerceProduct
    {
        global $wpdb;

        $result = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM {$this->tableName} WHERE woo_commerce_product_id = %d",
                $wooCommerceProductId
            ),
            ARRAY_A
        );

        if (!$result) {
            return null;
        }

        return $this->hydrate($result);
    }

    public function saveSyncRecord(int $bookId, int $wooCommerceProductId): CommerceProduct
    {
        global $wpdb;

        $data = [
            'book_id' => $bookId,
            'woo_commerce_product_id' => $wooCommerceProductId,
            'synced_at' => current_time('mysql'),
            'status' => 'synced',
        ];

        $existing = $this->findByBookId($bookId);

        if ($existing) {
            $wpdb->update(
                $this->tableName,
                $data,
                ['book_id' => $bookId]
            );
        } else {
            $data['created_at'] = current_time('mysql');
            $wpdb->insert($this->tableName, $data);
        }

        return $this->findByBookId($bookId);
    }

    public function saveSyncError(int $bookId, string $error): void
    {
        global $wpdb;

        $data = [
            'status' => 'sync_error',
            'sync_error' => $error,
            'last_sync_error_at' => current_time('mysql'),
            'updated_at' => current_time('mysql'),
        ];

        $existing = $this->findByBookId($bookId);

        if ($existing) {
            $wpdb->update(
                $this->tableName,
                $data,
                ['book_id' => $bookId]
            );
        } else {
            $data['book_id'] = $bookId;
            $data['created_at'] = current_time('mysql');
            $wpdb->insert($this->tableName, $data);
        }
    }

    public function markProductAsPublished(int $bookId): void
    {
        global $wpdb;

        $wpdb->update(
            $this->tableName,
            ['status' => 'published'],
            ['book_id' => $bookId]
        );
    }

    public function markProductAsArchived(int $bookId): void
    {
        global $wpdb;

        $wpdb->update(
            $this->tableName,
            ['status' => 'archived'],
            ['book_id' => $bookId]
        );
    }

    public function getSyncStats(): array
    {
        global $wpdb;

        $stats = [];

        $stats['total'] = (int)$wpdb->get_var("SELECT COUNT(*) FROM {$this->tableName}");
        $stats['synced'] = (int)$wpdb->get_var(
            "SELECT COUNT(*) FROM {$this->tableName} WHERE status = 'synced'"
        );
        $stats['errors'] = (int)$wpdb->get_var(
            "SELECT COUNT(*) FROM {$this->tableName} WHERE status = 'sync_error'"
        );
        $stats['published'] = (int)$wpdb->get_var(
            "SELECT COUNT(*) FROM {$this->tableName} WHERE status = 'published'"
        );

        return $stats;
    }

    public function getSyncErrors(): array
    {
        global $wpdb;

        $results = $wpdb->get_results(
            "SELECT * FROM {$this->tableName} WHERE status = 'sync_error' ORDER BY last_sync_error_at DESC",
            ARRAY_A
        );

        return array_map([$this, 'hydrate'], $results);
    }

    private function hydrate(array $data): CommerceProduct
    {
        // Créer un objet CommerceProduct de base
        $product = new CommerceProduct(
            'Temp Title', // Sera remplacé par le vrai titre
            'Temp SKU',   // Sera remplacé par le vrai SKU
            0             // Sera remplacé par le vrai prix
        );

        // Utiliser reflection pour setter les propriétés
        $reflection = new \ReflectionClass($product);
        
        foreach ($data as $key => $value) {
            $property = $this->camelize($key);
            
            if ($reflection->hasProperty($property)) {
                $prop = $reflection->getProperty($property);
                $prop->setAccessible(true);
                
                switch ($property) {
                    case 'id':
                    case 'bookId':
                    case 'wooCommerceProductId':
                        $value = (int)$value;
                        break;
                    case 'syncedAt':
                    case 'lastSyncError':
                    case 'createdAt':
                    case 'updatedAt':
                        $value = $value ? new \DateTimeImmutable($value) : null;
                        break;
                }
                
                $prop->setValue($product, $value);
            }
        }

        return $product;
    }

    private function camelize(string $string): string
    {
        $parts = explode('_', $string);
        $result = array_shift($parts);
        
        foreach ($parts as $part) {
            $result .= ucfirst($part);
        }
        
        return $result;
    }
}