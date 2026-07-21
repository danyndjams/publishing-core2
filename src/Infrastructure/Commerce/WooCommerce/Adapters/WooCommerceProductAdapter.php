<?php
// src/Infrastructure/Commerce/WooCommerce/Adapters/WooCommerceProductAdapter.php

namespace RaphaPublishing\Infrastructure\Commerce\WooCommerce\Adapters;

use RaphaPublishing\Domain\Commerce\Entity\CommerceProduct;
use RaphaPublishing\Domain\Commerce\Exceptions\ProductSyncException;
use RaphaPublishing\Domain\Books\Entity\Book;

class WooCommerceProductAdapter
{
    private const WOOCOMMERCE_STATUS_MAP = [
        'draft' => 'draft',
        'pending_sync' => 'draft',
        'synced' => 'publish',
        'published' => 'publish',
        'archived' => 'private',
    ];

    /**
     * Crée un produit WooCommerce à partir d'un livre
     */
    public function createProductFromBook(Book $book): int
    {
        if (!class_exists('WC_Product_Simple')) {
            throw new ProductSyncException('WooCommerce n\'est pas installé.');
        }

        try {
            $product = new \WC_Product_Simple();
            
            // Informations de base
            $product->set_name($book->getTitle());
            $product->set_description($book->getDescription() ?? '');
            $product->set_short_description($this->getShortDescription($book));
            $product->set_sku((string)$book->getIsbn());
            $product->set_regular_price((string)$book->getPrice()->getAmount());
            $product->set_manage_stock(false);
            
            // Catégories
            if ($book->getMetadata() && isset($book->getMetadata()['categories'])) {
                $categoryIds = $this->getOrCreateCategories($book->getMetadata()['categories']);
                $product->set_category_ids($categoryIds);
            }

            // Attributs
            $attributes = $this->buildAttributes($book);
            if (!empty($attributes)) {
                $product->set_attributes($attributes);
            }

            // Métadonnées RAPHA
            $product->update_meta_data('_rapha_book_id', $book->getId());
            $product->update_meta_data('_rapha_isbn', (string)$book->getIsbn());
            $product->update_meta_data('_rapha_author_id', $book->getAuthorId());
            
            if ($book->getCoverImage()) {
                $product->update_meta_data('_rapha_cover_image', $book->getCoverImage());
            }

            // Sauvegarder
            $productId = $product->save();
            
            if (!$productId) {
                throw new ProductSyncException('Erreur lors de la création du produit WooCommerce.');
            }

            return $productId;
        } catch (\Exception $e) {
            throw new ProductSyncException(
                'Erreur de synchronisation : ' . $e->getMessage(),
                $e->getCode(),
                $e
            );
        }
    }

    /**
     * Met à jour un produit WooCommerce
     */
    public function updateProductFromBook(Book $book, int $wooCommerceProductId): int
    {
        if (!class_exists('WC_Product_Factory')) {
            throw new ProductSyncException('WooCommerce n\'est pas installé.');
        }

        try {
            $product = wc_get_product($wooCommerceProductId);
            
            if (!$product) {
                throw new ProductSyncException('Produit WooCommerce non trouvé.');
            }

            $product->set_name($book->getTitle());
            $product->set_description($book->getDescription() ?? '');
            $product->set_short_description($this->getShortDescription($book));
            $product->set_regular_price((string)$book->getPrice()->getAmount());

            // Mettre à jour les métadonnées
            $product->update_meta_data('_rapha_book_id', $book->getId());
            $product->update_meta_data('_rapha_isbn', (string)$book->getIsbn());

            if ($book->getCoverImage()) {
                $product->update_meta_data('_rapha_cover_image', $book->getCoverImage());
            }

            $product->save();

            return $wooCommerceProductId;
        } catch (\Exception $e) {
            throw new ProductSyncException(
                'Erreur de mise à jour : ' . $e->getMessage(),
                $e->getCode(),
                $e
            );
        }
    }

    /**
     * Publie un produit WooCommerce
     */
    public function publishProduct(int $wooCommerceProductId): void
    {
        if (!class_exists('WC_Product_Factory')) {
            throw new ProductSyncException('WooCommerce n\'est pas installé.');
        }

        $product = wc_get_product($wooCommerceProductId);
        
        if (!$product) {
            throw new ProductSyncException('Produit WooCommerce non trouvé.');
        }

        $product->set_status('publish');
        $product->save();
    }

    /**
     * Archive un produit WooCommerce
     */
    public function archiveProduct(int $wooCommerceProductId): void
    {
        if (!class_exists('WC_Product_Factory')) {
            throw new ProductSyncException('WooCommerce n\'est pas installé.');
        }

        $product = wc_get_product($wooCommerceProductId);
        
        if (!$product) {
            return;
        }

        $product->set_status('private');
        $product->save();
    }

    /**
     * Supprime un produit WooCommerce
     */
    public function deleteProduct(int $wooCommerceProductId): void
    {
        if (!class_exists('WC_Product_Factory')) {
            throw new ProductSyncException('WooCommerce n\'est pas installé.');
        }

        $product = wc_get_product($wooCommerceProductId);
        
        if ($product) {
            $product->delete(true);
        }
    }

    /**
     * Récupère un produit WooCommerce
     */
    public function getProduct(int $wooCommerceProductId): ?\WC_Product
    {
        if (!class_exists('WC_Product_Factory')) {
            return null;
        }

        return wc_get_product($wooCommerceProductId);
    }

    /**
     * Vérifie si un produit existe dans WooCommerce
     */
    public function productExists(int $wooCommerceProductId): bool
    {
        return $this->getProduct($wooCommerceProductId) !== null;
    }

    /**
     * Génère une description courte
     */
    private function getShortDescription(Book $book): string
    {
        $parts = [];
        
        if ($book->getAuthorId()) {
            $authorName = $this->getAuthorName($book->getAuthorId());
            if ($authorName) {
                $parts[] = "Par {$authorName}";
            }
        }

        if ($book->getPublicationDate()) {
            $parts[] = "Publié le " . $book->getPublicationDate()->format('d/m/Y');
        }

        if ($book->getPageCount()) {
            $parts[] = "{$book->getPageCount()} pages";
        }

        $langs = [
            'fr' => 'Français',
            'en' => 'Anglais',
            'es' => 'Espagnol',
            'de' => 'Allemand',
        ];
        if (isset($langs[$book->getLanguage()])) {
            $parts[] = $langs[$book->getLanguage()];
        }

        return implode(' | ', $parts);
    }

    /**
     * Construit les attributs WooCommerce
     */
    private function buildAttributes(Book $book): array
    {
        $attributes = [];

        // Attribut Auteur
        if ($book->getAuthorId()) {
            $authorName = $this->getAuthorName($book->getAuthorId());
            if ($authorName) {
                $attributes[] = $this->createAttribute('Auteur', [$authorName]);
            }
        }

        // Attribut Langue
        $langs = [
            'fr' => 'Français',
            'en' => 'Anglais',
            'es' => 'Espagnol',
            'de' => 'Allemand',
        ];
        if (isset($langs[$book->getLanguage()])) {
            $attributes[] = $this->createAttribute('Langue', [$langs[$book->getLanguage()]]);
        }

        // Attribut Format
        if ($book->getMetadata() && isset($book->getMetadata()['format'])) {
            $attributes[] = $this->createAttribute('Format', [(string)$book->getMetadata()['format']]);
        }

        return $attributes;
    }

    /**
     * Crée un attribut WooCommerce
     */
    private function createAttribute(string $name, array $options, bool $isVisible = true): \WC_Product_Attribute
    {
        $attribute = new \WC_Product_Attribute();
        $attribute->set_name($name);
        $attribute->set_options($options);
        $attribute->set_visible($isVisible);
        $attribute->set_variation(false);
        return $attribute;
    }

    /**
     * Récupère le nom de l'auteur
     */
    private function getAuthorName(int $authorId): ?string
    {
        global $wpdb;
        
        $tableName = $wpdb->prefix . 'rapha_authors';
        $result = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT CONCAT(first_name, ' ', last_name) FROM $tableName WHERE id = %d",
                $authorId
            )
        );

        return $result ?: null;
    }

    /**
     * Crée ou récupère les catégories WooCommerce
     */
    private function getOrCreateCategories(array $categoryNames): array
    {
        $categoryIds = [];

        foreach ($categoryNames as $name) {
            $term = term_exists($name, 'product_cat');
            
            if (!$term) {
                $term = wp_insert_term($name, 'product_cat');
            }

            if (!is_wp_error($term)) {
                $categoryIds[] = is_array($term) ? $term['term_id'] : $term;
            }
        }

        return $categoryIds;
    }
}