<?php
// src/Infrastructure/Commerce/WooCommerce/Services/WooCommerceConnectionChecker.php

namespace RaphaPublishing\Infrastructure\Commerce\WooCommerce\Services;

class WooCommerceConnectionChecker
{
    /**
     * Vérifie si WooCommerce est installé et actif
     */
    public function isWooCommerceAvailable(): bool
    {
        return class_exists('WooCommerce');
    }

    /**
     * Vérifie si WooCommerce est activé
     */
    public function isWooCommerceActive(): bool
    {
        if (!function_exists('is_plugin_active')) {
            include_once ABSPATH . 'wp-admin/includes/plugin.php';
        }

        return is_plugin_active('woocommerce/woocommerce.php');
    }

    /**
     * Vérifie la version de WooCommerce
     */
    public function getWooCommerceVersion(): ?string
    {
        if (!$this->isWooCommerceAvailable()) {
            return null;
        }

        return WC()->version ?? null;
    }

    /**
     * Vérifie si les extensions nécessaires sont disponibles
     */
    public function checkRequirements(): array
    {
        $errors = [];

        if (!$this->isWooCommerceAvailable()) {
            $errors[] = 'WooCommerce n\'est pas installé.';
        } elseif (!$this->isWooCommerceActive()) {
            $errors[] = 'WooCommerce n\'est pas activé.';
        }

        return $errors;
    }

    /**
     * Vérifie les permissions de l'utilisateur actuel
     */
    public function hasWooCommercePermissions(): bool
    {
        return current_user_can('manage_woocommerce');
    }
}