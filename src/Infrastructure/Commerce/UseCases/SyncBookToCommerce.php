<?php
// src/Application/Commerce/UseCases/SyncBookToCommerce.php

namespace RaphaPublishing\Application\Commerce\UseCases;

use RaphaPublishing\Domain\Books\Repository\BookRepositoryInterface;
use RaphaPublishing\Domain\Books\Exceptions\BookNotFoundException;
use RaphaPublishing\Infrastructure\Commerce\WooCommerce\Adapters\WooCommerceProductAdapter;
use RaphaPublishing\Infrastructure\Commerce\WooCommerce\Services\WooCommerceConnectionChecker;
use RaphaPublishing\Infrastructure\Commerce\WooCommerce\Services\WooCommerceProductMapper;
use RaphaPublishing\Domain\Commerce\Repository\CommerceSyncRepositoryInterface;
use RaphaPublishing\Shared\Logger\LoggerInterface;

class SyncBookToCommerce
{
    private BookRepositoryInterface $bookRepository;
    private WooCommerceProductAdapter $productAdapter;
    private WooCommerceConnectionChecker $connectionChecker;
    private WooCommerceProductMapper $productMapper;
    private CommerceSyncRepositoryInterface $syncRepository;
    private LoggerInterface $logger;

    public function __construct(
        BookRepositoryInterface $bookRepository,
        WooCommerceProductAdapter $productAdapter,
        WooCommerceConnectionChecker $connectionChecker,
        WooCommerceProductMapper $productMapper,
        CommerceSyncRepositoryInterface $syncRepository,
        LoggerInterface $logger
    ) {
        $this->bookRepository = $bookRepository;
        $this->productAdapter = $productAdapter;
        $this->connectionChecker = $connectionChecker;
        $this->productMapper = $productMapper;
        $this->syncRepository = $syncRepository;
        $this->logger = $logger;
    }

    public function execute(int $bookId): array
    {
        $book = $this->bookRepository->findById($bookId);

        if (!$book) {
            throw new BookNotFoundException($bookId);
        }

        if (!$this->connectionChecker->isWooCommerceAvailable()) {
            return [
                'success' => false,
                'message' => 'WooCommerce n\'est pas disponible.',
            ];
        }

        try {
            $syncRecord = $this->syncRepository->findByBookId($bookId);
            $wooCommerceProductId = $syncRecord?->getWooCommerceProductId();

            if ($wooCommerceProductId && $this->productAdapter->productExists($wooCommerceProductId)) {
                // Mise à jour
                $this->productAdapter->updateProductFromBook($book, $wooCommerceProductId);
                $this->syncRepository->saveSyncRecord($bookId, $wooCommerceProductId);
                
                return [
                    'success' => true,
                    'message' => 'Produit mis à jour avec succès.',
                    'woo_commerce_product_id' => $wooCommerceProductId,
                    'action' => 'updated',
                ];
            } else {
                // Création
                $productId = $this->productAdapter->createProductFromBook($book);
                $this->syncRepository->saveSyncRecord($bookId, $productId);
                
                return [
                    'success' => true,
                    'message' => 'Produit créé avec succès.',
                    'woo_commerce_product_id' => $productId,
                    'action' => 'created',
                ];
            }
        } catch (\Exception $e) {
            $this->logger->error('Erreur de synchronisation', [
                'book_id' => $bookId,
                'error' => $e->getMessage(),
            ]);

            $this->syncRepository->saveSyncError($bookId, $e->getMessage());

            return [
                'success' => false,
                'message' => 'Erreur de synchronisation : ' . $e->getMessage(),
            ];
        }
    }
}