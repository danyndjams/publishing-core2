<?php
// src/Infrastructure/Commerce/WooCommerce/Listeners/SyncBookToCommerce.php

namespace RaphaPublishing\Infrastructure\Commerce\WooCommerce\Listeners;

use RaphaPublishing\Domain\Books\Events\BookCreated;
use RaphaPublishing\Domain\Books\Events\BookUpdated;
use RaphaPublishing\Domain\Books\Events\BookPublished;
use RaphaPublishing\Domain\Books\Entity\Book;
use RaphaPublishing\Infrastructure\Commerce\WooCommerce\Adapters\WooCommerceProductAdapter;
use RaphaPublishing\Infrastructure\Commerce\WooCommerce\Services\WooCommerceConnectionChecker;
use RaphaPublishing\Infrastructure\Commerce\WooCommerce\Services\WooCommerceProductMapper;
use RaphaPublishing\Domain\Commerce\Repository\CommerceSyncRepositoryInterface;
use RaphaPublishing\Shared\Logger\LoggerInterface;

class SyncBookToCommerce
{
    private WooCommerceProductAdapter $productAdapter;
    private WooCommerceConnectionChecker $connectionChecker;
    private WooCommerceProductMapper $productMapper;
    private CommerceSyncRepositoryInterface $syncRepository;
    private LoggerInterface $logger;

    public function __construct(
        WooCommerceProductAdapter $productAdapter,
        WooCommerceConnectionChecker $connectionChecker,
        WooCommerceProductMapper $productMapper,
        CommerceSyncRepositoryInterface $syncRepository,
        LoggerInterface $logger
    ) {
        $this->productAdapter = $productAdapter;
        $this->connectionChecker = $connectionChecker;
        $this->productMapper = $productMapper;
        $this->syncRepository = $syncRepository;
        $this->logger = $logger;
    }

    /**
     * Écoute l'événement BookCreated
     */
    public function onBookCreated(BookCreated $event): void
    {
        $this->syncBook($event->getBook());
    }

    /**
     * Écoute l'événement BookUpdated
     */
    public function onBookUpdated(BookUpdated $event): void
    {
        $this->syncBook($event->getBook());
    }

    /**
     * Écoute l'événement BookPublished
     */
    public function onBookPublished(BookPublished $event): void
    {
        $book = $event->getBook();
        
        // Synchroniser d'abord
        $this->syncBook($book);
        
        // Puis publier dans WooCommerce
        $syncRecord = $this->syncRepository->findByBookId($book->getId());
        
        if ($syncRecord && $syncRecord->getWooCommerceProductId()) {
            try {
                $this->productAdapter->publishProduct($syncRecord->getWooCommerceProductId());
                $this->logger->info('Produit publié dans WooCommerce', [
                    'book_id' => $book->getId(),
                    'product_id' => $syncRecord->getWooCommerceProductId(),
                ]);
            } catch (\Exception $e) {
                $this->logger->error('Erreur lors de la publication du produit', [
                    'book_id' => $book->getId(),
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }

    /**
     * Synchronise un livre vers WooCommerce
     */
    private function syncBook(Book $book): void
    {
        // Vérifier si WooCommerce est disponible
        if (!$this->connectionChecker->isWooCommerceAvailable()) {
            $this->logger->warning('WooCommerce n\'est pas disponible, synchronisation ignorée.', [
                'book_id' => $book->getId(),
            ]);
            return;
        }

        try {
            // Vérifier si le produit existe déjà
            $syncRecord = $this->syncRepository->findByBookId($book->getId());
            
            if ($syncRecord && $syncRecord->getWooCommerceProductId()) {
                // Mise à jour
                $this->productAdapter->updateProductFromBook(
                    $book,
                    $syncRecord->getWooCommerceProductId()
                );
                
                $this->logger->info('Produit mis à jour dans WooCommerce', [
                    'book_id' => $book->getId(),
                    'product_id' => $syncRecord->getWooCommerceProductId(),
                ]);
            } else {
                // Création
                $productId = $this->productAdapter->createProductFromBook($book);
                
                // Sauvegarder la relation
                $this->syncRepository->saveSyncRecord($book->getId(), $productId);
                
                $this->logger->info('Produit créé dans WooCommerce', [
                    'book_id' => $book->getId(),
                    'product_id' => $productId,
                ]);
            }
        } catch (\Exception $e) {
            $this->logger->error('Erreur de synchronisation', [
                'book_id' => $book->getId(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            // Sauvegarder l'erreur
            $this->syncRepository->saveSyncError($book->getId(), $e->getMessage());
        }
    }
}