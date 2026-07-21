<?php
// src/Infrastructure/Finance/Integrations/WooCommerceSalesFetcher.php

namespace RaphaPublishing\Infrastructure\Finance\Integrations;

use RaphaPublishing\Domain\Books\Entity\Book;
use RaphaPublishing\Infrastructure\Commerce\WooCommerce\Adapters\WooCommerceProductAdapter;
use RaphaPublishing\Domain\Commerce\Repository\CommerceSyncRepositoryInterface;

class WooCommerceSalesFetcher
{
    private WooCommerceProductAdapter $productAdapter;
    private CommerceSyncRepositoryInterface $syncRepository;

    public function __construct(
        WooCommerceProductAdapter $productAdapter,
        CommerceSyncRepositoryInterface $syncRepository
    ) {
        $this->productAdapter = $productAdapter;
        $this->syncRepository = $syncRepository;
    }

    public function getSalesForBook(int $bookId, string $period): array
    {
        // Récupérer l'ID WooCommerce du livre
        $syncRecord = $this->syncRepository->findByBookId($bookId);
        
        if (!$syncRecord || !$syncRecord->getWooCommerceProductId()) {
            return [
                'quantity' => 0,
                'total' => 0,
                'total_amount' => 0,
            ];
        }

        $productId = $syncRecord->getWooCommerceProductId();
        
        // Récupérer les ventes depuis WooCommerce
        $sales = $this->getSalesFromWooCommerce($productId, $period);

        return [
            'quantity' => $sales['quantity'] ?? 0,
            'total' => $sales['quantity'] ?? 0,
            'total_amount' => $sales['total_amount'] ?? 0,
        ];
    }

    private function getSalesFromWooCommerce(int $productId, string $period): array
    {
        global $wpdb;

        // Parser la période (ex: '2025-Q1' -> '2025-01-01' à '2025-03-31')
        $dateRange = $this->parsePeriod($period);
        
        if (!$dateRange) {
            return ['quantity' => 0, 'total_amount' => 0];
        }

        // Requête sur les commandes WooCommerce
        $orderTable = $wpdb->prefix . 'wc_orders';
        $orderItemTable = $wpdb->prefix . 'woocommerce_order_items';
        $orderItemMetaTable = $wpdb->prefix . 'woocommerce_order_itemmeta';

        $query = $wpdb->prepare("
            SELECT 
                SUM(om.meta_value) as quantity,
                SUM(om2.meta_value) as total_amount
            FROM {$orderItemTable} oi
            INNER JOIN {$orderItemMetaTable} om ON oi.order_item_id = om.order_item_id AND om.meta_key = '_qty'
            INNER JOIN {$orderItemMetaTable} om2 ON oi.order_item_id = om2.order_item_id AND om2.meta_key = '_line_total'
            INNER JOIN {$orderTable} o ON oi.order_id = o.id
            WHERE oi.order_item_type = 'line_item'
            AND oi.order_id IN (
                SELECT id FROM {$orderTable} 
                WHERE status IN ('completed', 'processing')
                AND date_created_gmt BETWEEN %s AND %s
            )
            AND om2.meta_key = '_line_total'
            AND oi.order_item_id IN (
                SELECT order_item_id FROM {$orderItemMetaTable}
                WHERE meta_key = '_product_id'
                AND meta_value = %d
            )
        ", $dateRange['start'], $dateRange['end'], $productId);

        $result = $wpdb->get_row($query, ARRAY_A);

        return [
            'quantity' => (int)($result['quantity'] ?? 0),
            'total_amount' => (float)($result['total_amount'] ?? 0),
        ];
    }

    private function parsePeriod(string $period): ?array
    {
        // Format: YYYY-Q1, YYYY-Q2, YYYY-Q3, YYYY-Q4
        if (preg_match('/^(\d{4})-Q([1-4])$/', $period, $matches)) {
            $year = (int)$matches[1];
            $quarter = (int)$matches[2];
            
            $monthStart = ($quarter - 1) * 3 + 1;
            $monthEnd = $quarter * 3;
            
            return [
                'start' => sprintf('%d-%02d-01 00:00:00', $year, $monthStart),
                'end' => sprintf(
                    '%d-%02d-%02d 23:59:59',
                    $year,
                    $monthEnd,
                    $monthEnd === 12 ? 31 : date('t', strtotime("{$year}-{$monthEnd}-01"))
                ),
            ];
        }

        // Format: YYYY-MM
        if (preg_match('/^(\d{4})-(\d{2})$/', $period, $matches)) {
            $year = (int)$matches[1];
            $month = (int)$matches[2];
            
            return [
                'start' => sprintf('%d-%02d-01 00:00:00', $year, $month),
                'end' => sprintf(
                    '%d-%02d-%02d 23:59:59',
                    $year,
                    $month,
                    date('t', strtotime("{$year}-{$month}-01"))
                ),
            ];
        }

        return null;
    }
}