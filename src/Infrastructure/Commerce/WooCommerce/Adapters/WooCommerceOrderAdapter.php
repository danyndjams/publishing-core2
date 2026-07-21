<?php
// src/Infrastructure/Commerce/WooCommerce/Adapters/WooCommerceOrderAdapter.php

namespace RaphaPublishing\Infrastructure\Commerce\WooCommerce\Adapters;

use RaphaPublishing\Domain\Commerce\Entity\CommerceOrder;
use RaphaPublishing\Domain\Commerce\Exceptions\OrderException;

class WooCommerceOrderAdapter
{
    /**
     * Crée une commande WooCommerce
     */
    public function createOrder(array $orderData): int
    {
        if (!class_exists('WC_Order')) {
            throw new OrderException('WooCommerce n\'est pas installé.');
        }

        try {
            $order = wc_create_order();

            // Ajouter les produits
            if (isset($orderData['items']) && is_array($orderData['items'])) {
                foreach ($orderData['items'] as $item) {
                    $order->add_product(
                        wc_get_product($item['product_id']),
                        $item['quantity'] ?? 1,
                        $item['variation'] ?? []
                    );
                }
            }

            // Définir l'adresse de facturation
            if (isset($orderData['billing'])) {
                $order->set_address($orderData['billing'], 'billing');
            }

            // Définir l'adresse de livraison
            if (isset($orderData['shipping'])) {
                $order->set_address($orderData['shipping'], 'shipping');
            }

            // Ajouter les métadonnées RAPHA
            $order->update_meta_data('_rapha_order_type', $orderData['type'] ?? 'standard');
            $order->update_meta_data('_rapha_workflow_id', $orderData['workflow_id'] ?? null);
            $order->update_meta_data('_rapha_book_id', $orderData['book_id'] ?? null);
            $order->update_meta_data('_rapha_subscription', $orderData['subscription'] ?? false);

            // Calculer les totaux
            $order->calculate_totals();

            // Définir le statut
            $status = $orderData['status'] ?? 'pending';
            $order->set_status($status);

            // Sauvegarder
            $orderId = $order->save();

            if (!$orderId) {
                throw new OrderException('Erreur lors de la création de la commande.');
            }

            return $orderId;
        } catch (\Exception $e) {
            throw new OrderException(
                'Erreur de création de commande : ' . $e->getMessage(),
                $e->getCode(),
                $e
            );
        }
    }

    /**
     * Récupère une commande WooCommerce
     */
    public function getOrder(int $orderId): ?\WC_Order
    {
        if (!class_exists('WC_Order')) {
            return null;
        }

        return wc_get_order($orderId);
    }

    /**
     * Met à jour une commande
     */
    public function updateOrder(int $orderId, array $data): void
    {
        $order = $this->getOrder($orderId);
        
        if (!$order) {
            throw new OrderException("La commande #{$orderId} n'existe pas.");
        }

        if (isset($data['status'])) {
            $order->set_status($data['status']);
        }

        if (isset($data['payment_method'])) {
            $order->set_payment_method($data['payment_method']);
        }

        if (isset($data['customer_note'])) {
            $order->set_customer_note($data['customer_note']);
        }

        $order->save();
    }

    /**
     * Marque une commande comme payée
     */
    public function markOrderAsPaid(int $orderId, string $transactionId = ''): void
    {
        $order = $this->getOrder($orderId);
        
        if (!$order) {
            throw new OrderException("La commande #{$orderId} n'existe pas.");
        }

        $order->payment_complete($transactionId);
        $order->save();
    }

    /**
     * Annule une commande
     */
    public function cancelOrder(int $orderId, string $reason = ''): void
    {
        $order = $this->getOrder($orderId);
        
        if (!$order) {
            throw new OrderException("La commande #{$orderId} n'existe pas.");
        }

        $order->cancel_order($reason);
        $order->save();
    }

    /**
     * Récupère les produits d'une commande
     */
    public function getOrderItems(int $orderId): array
    {
        $order = $this->getOrder($orderId);
        
        if (!$order) {
            return [];
        }

        $items = [];
        foreach ($order->get_items() as $item) {
            $items[] = [
                'product_id' => $item->get_product_id(),
                'quantity' => $item->get_quantity(),
                'total' => $item->get_total(),
                'subtotal' => $item->get_subtotal(),
                'name' => $item->get_name(),
            ];
        }

        return $items;
    }

    /**
     * Récupère les métadonnées RAPHA d'une commande
     */
    public function getRaphaMeta(int $orderId): array
    {
        $order = $this->getOrder($orderId);
        
        if (!$order) {
            return [];
        }

        return [
            'order_type' => $order->get_meta('_rapha_order_type'),
            'workflow_id' => $order->get_meta('_rapha_workflow_id'),
            'book_id' => $order->get_meta('_rapha_book_id'),
            'subscription' => $order->get_meta('_rapha_subscription'),
        ];
    }
}