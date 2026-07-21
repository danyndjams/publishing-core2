<?php
// src/Infrastructure/Analytics/Collectors/SalesCollector.php

namespace RaphaPublishing\Infrastructure\Analytics\Collectors;

use RaphaPublishing\Domain\Analytics\ValueObject\MetricType;
use RaphaPublishing\Domain\Analytics\ValueObject\TimeRange;
use RaphaPublishing\Infrastructure\Commerce\WooCommerce\Adapters\WooCommerceProductAdapter;
use RaphaPublishing\Domain\Commerce\Repository\CommerceSyncRepositoryInterface;

class SalesCollector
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

    public function collect(TimeRange $timeRange): array
    {
        $startDate = $timeRange->getStartDate();
        $endDate = $timeRange->getEndDate();

        $salesData = $this->getSalesData($startDate, $endDate);

        return [
            'metrics' => [
                [
                    'type' => MetricType::SALES_COUNT,
                    'value' => (string)($salesData['total_sales'] ?? 0),
                    'time_range' => $timeRange->toArray(),
                ],
                [
                    'type' => MetricType::REVENUE_TOTAL,
                    'value' => (string)($salesData['total_revenue'] ?? 0),
                    'time_range' => $timeRange->toArray(),
                ],
                [
                    'type' => MetricType::AVERAGE_ORDER_VALUE,
                    'value' => (string)($salesData['average_order_value'] ?? 0),
                    'time_range' => $timeRange->toArray(),
                ],
            ],
            'daily_sales' => $salesData['daily_sales'] ?? [],
            'top_products' => $salesData['top_products'] ?? [],
            'total_sales' => $salesData['total_sales'] ?? 0,
            'total_revenue' => $salesData['total_revenue'] ?? 0,
        ];
    }

    private function getSalesData(?\DateTimeImmutable $startDate, ?\DateTimeImmutable $endDate): array
    {
        if (!$startDate || !$endDate) {
            return ['total_sales' => 0, 'total_revenue' => 0];
        }

        global $wpdb;

        $orderTable = $wpdb->prefix . 'wc_orders';
        $orderItemTable = $wpdb->prefix . 'woocommerce_order_items';
        $orderItemMetaTable = $wpdb->prefix . 'woocommerce_order_itemmeta';

        // Total des ventes
        $totalSales = (int)$wpdb->get_var($wpdb->prepare("
            SELECT COUNT(DISTINCT o.id) 
            FROM $orderTable o
            WHERE o.status IN ('completed', 'processing')
            AND o.date_created_gmt BETWEEN %s AND %s
        ", $startDate->format('Y-m-d H:i:s'), $endDate->format('Y-m-d H:i:s')));

        // Revenu total
        $totalRevenue = (float)$wpdb->get_var($wpdb->prepare("
            SELECT SUM(om.meta_value) 
            FROM $orderItemTable oi
            INNER JOIN $orderItemMetaTable om ON oi.order_item_id = om.order_item_id 
            WHERE om.meta_key = '_line_total'
            AND oi.order_id IN (
                SELECT id FROM $orderTable 
                WHERE status IN ('completed', 'processing')
                AND date_created_gmt BETWEEN %s AND %s
            )
        ", $startDate->format('Y-m-d H:i:s'), $endDate->format('Y-m-d H:i:s')));

        // Panier moyen
        $averageOrderValue = $totalSales > 0 ? $totalRevenue / $totalSales : 0;

        // Ventes quotidiennes
        $dailySales = $wpdb->get_results($wpdb->prepare("
            SELECT 
                DATE(o.date_created_gmt) as date,
                COUNT(DISTINCT o.id) as sales,
                SUM(om.meta_value) as revenue
            FROM $orderTable o
            INNER JOIN $orderItemTable oi ON o.id = oi.order_id
            INNER JOIN $orderItemMetaTable om ON oi.order_item_id = om.order_item_id 
            WHERE o.status IN ('completed', 'processing')
            AND om.meta_key = '_line_total'
            AND o.date_created_gmt BETWEEN %s AND %s
            GROUP BY DATE(o.date_created_gmt)
            ORDER BY date ASC
        ", $startDate->format('Y-m-d H:i:s'), $endDate->format('Y-m-d H:i:s')), ARRAY_A);

        return [
            'total_sales' => $totalSales,
            'total_revenue' => $totalRevenue,
            'average_order_value' => $averageOrderValue,
            'daily_sales' => $dailySales,
            'top_products' => $this->getTopProducts($startDate, $endDate),
        ];
    }

    private function getTopProducts(?\DateTimeImmutable $startDate, ?\DateTimeImmutable $endDate): array
    {
        global $wpdb;

        $orderTable = $wpdb->prefix . 'wc_orders';
        $orderItemTable = $wpdb->prefix . 'woocommerce_order_items';
        $orderItemMetaTable = $wpdb->prefix . 'woocommerce_order_itemmeta';

        $results = $wpdb->get_results($wpdb->prepare("
            SELECT 
                om2.meta_value as product_id,
                COUNT(DISTINCT oi.order_id) as sales_count,
                SUM(om.meta_value) as total_revenue
            FROM $orderTable o
            INNER JOIN $orderItemTable oi ON o.id = oi.order_id
            INNER JOIN $orderItemMetaTable om ON oi.order_item_id = om.order_item_id AND om.meta_key = '_line_total'
            INNER JOIN $orderItemMetaTable om2 ON oi.order_item_id = om2.order_item_id AND om2.meta_key = '_product_id'
            WHERE o.status IN ('completed', 'processing')
            AND o.date_created_gmt BETWEEN %s AND %s
            GROUP BY om2.meta_value
            ORDER BY total_revenue DESC
            LIMIT 10
        ", $startDate->format('Y-m-d H:i:s'), $endDate->format('Y-m-d H:i:s')), ARRAY_A);

        return $results;
    }
}