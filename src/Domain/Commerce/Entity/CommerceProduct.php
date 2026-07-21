<?php
// src/Domain/Commerce/Entity/CommerceProduct.php

namespace RaphaPublishing\Domain\Commerce\Entity;

use RaphaPublishing\Domain\Books\Entity\Book;
use RaphaPublishing\Domain\Commerce\ValueObject\ProductType;
use RaphaPublishing\Domain\Commerce\ValueObject\ProductStatus;

class CommerceProduct
{
    private ?int $id = null;
    private ?int $bookId = null;
    private string $title;
    private string $description = '';
    private float $price;
    private string $currency = 'EUR';
    private string $sku;
    private ProductType $type;
    private ProductStatus $status;
    private array $categories = [];
    private array $images = [];
    private array $attributes = [];
    private array $metadata = [];
    private ?int $wooCommerceProductId = null;
    private ?\DateTimeImmutable $syncedAt = null;
    private ?\DateTimeImmutable $lastSyncError = null;
    private ?string $syncErrorMessage = null;

    public function __construct(
        string $title,
        string $sku,
        float $price,
        ProductType $type = null
    ) {
        $this->title = $title;
        $this->sku = $sku;
        $this->price = $price;
        $this->type = $type ?? new ProductType(ProductType::SIMPLE);
        $this->status = new ProductStatus(ProductStatus::DRAFT);
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
    }

    public static function fromBook(Book $book): self
    {
        $product = new self(
            $book->getTitle(),
            (string)$book->getIsbn(),
            $book->getPrice()->getAmount(),
            new ProductType(ProductType::SIMPLE)
        );
        
        $product->setBookId($book->getId());
        $product->setDescription($book->getDescription() ?? '');
        $product->setCurrency($book->getPrice()->getCurrency());
        $product->setCategories(['Livre', 'Édition']);

        return $product;
    }

    public function syncToWooCommerce(array $wooCommerceData): void
    {
        $this->wooCommerceProductId = $wooCommerceData['id'] ?? null;
        $this->syncedAt = new \DateTimeImmutable();
        $this->status = new ProductStatus(ProductStatus::SYNCED);
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function markSyncError(string $error): void
    {
        $this->lastSyncError = new \DateTimeImmutable();
        $this->syncErrorMessage = $error;
        $this->status = new ProductStatus(ProductStatus::SYNC_ERROR);
        $this->updatedAt = new \DateTimeImmutable();
    }

    // Getters et Setters
    public function getId(): ?int { return $this->id; }
    public function getBookId(): ?int { return $this->bookId; }
    public function getTitle(): string { return $this->title; }
    public function getDescription(): string { return $this->description; }
    public function getPrice(): float { return $this->price; }
    public function getCurrency(): string { return $this->currency; }
    public function getSku(): string { return $this->sku; }
    public function getType(): ProductType { return $this->type; }
    public function getStatus(): ProductStatus { return $this->status; }
    public function getCategories(): array { return $this->categories; }
    public function getImages(): array { return $this->images; }
    public function getAttributes(): array { return $this->attributes; }
    public function getMetadata(): array { return $this->metadata; }
    public function getWooCommerceProductId(): ?int { return $this->wooCommerceProductId; }
    public function getSyncedAt(): ?\DateTimeImmutable { return $this->syncedAt; }
    public function getLastSyncError(): ?\DateTimeImmutable { return $this->lastSyncError; }
    public function getSyncErrorMessage(): ?string { return $this->syncErrorMessage; }

    public function setId(int $id): void { $this->id = $id; }
    public function setBookId(int $bookId): void { $this->bookId = $bookId; }
    public function setTitle(string $title): void { $this->title = $title; }
    public function setDescription(string $description): void { $this->description = $description; }
    public function setPrice(float $price): void { $this->price = $price; }
    public function setCurrency(string $currency): void { $this->currency = $currency; }
    public function setCategories(array $categories): void { $this->categories = $categories; }
    public function setImages(array $images): void { $this->images = $images; }
    public function setAttributes(array $attributes): void { $this->attributes = $attributes; }
    public function setMetadata(array $metadata): void { $this->metadata = $metadata; }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'book_id' => $this->bookId,
            'title' => $this->title,
            'description' => $this->description,
            'price' => $this->price,
            'currency' => $this->currency,
            'sku' => $this->sku,
            'type' => $this->type->getValue(),
            'status' => $this->status->getValue(),
            'status_label' => $this->status->getLabel(),
            'categories' => $this->categories,
            'images' => $this->images,
            'woocommerce_product_id' => $this->wooCommerceProductId,
            'synced_at' => $this->syncedAt?->format('Y-m-d H:i:s'),
            'last_sync_error' => $this->lastSyncError?->format('Y-m-d H:i:s'),
            'sync_error_message' => $this->syncErrorMessage,
            'created_at' => $this->createdAt->format('Y-m-d H:i:s'),
            'updated_at' => $this->updatedAt->format('Y-m-d H:i:s'),
        ];
    }
}