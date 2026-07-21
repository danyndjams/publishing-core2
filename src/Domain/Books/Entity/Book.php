<?php
// src/Domain/Books/Entity/Book.php

namespace RaphaPublishing\Domain\Books\Entity;

use RaphaPublishing\Domain\Books\ValueObject\ISBN;
use RaphaPublishing\Domain\Books\ValueObject\BookStatus;
use RaphaPublishing\Domain\Books\ValueObject\BookPrice;
use RaphaPublishing\Domain\Books\Events\BookCreated;
use RaphaPublishing\Domain\Books\Events\BookPublished;
use RaphaPublishing\Domain\Books\Events\BookUpdated;
use RaphaPublishing\Domain\Books\Exceptions\InvalidBookException;
use RaphaPublishing\Shared\Entity\BaseEntity;

class Book extends BaseEntity
{
    private ?int $id = null;
    private string $title;
    private string $subtitle = '';
    private ISBN $isbn;
    private ?string $description = null;
    private ?int $authorId = null;
    private ?int $publisherId = null;
    private BookStatus $status;
    private BookPrice $price;
    private int $pageCount = 0;
    private string $language = 'fr';
    private ?string $coverImage = null;
    private ?\DateTimeImmutable $publicationDate = null;
    private ?\DateTimeImmutable $submissionDate = null;
    private array $metadata = [];
    private array $tags = [];

    public function __construct(string $title, ISBN $isbn)
    {
        $this->title = $title;
        $this->isbn = $isbn;
        $this->status = new BookStatus(BookStatus::DRAFT);
        $this->price = new BookPrice(0);
        $this->submissionDate = new \DateTimeImmutable();
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();

        // Dispatcher l'événement
        $this->recordEvent(new BookCreated($this));
    }

    public function update(
        ?string $title = null,
        ?string $subtitle = null,
        ?string $description = null,
        ?int $authorId = null,
        ?int $publisherId = null,
        ?BookPrice $price = null,
        ?int $pageCount = null,
        ?string $language = null,
        ?string $coverImage = null,
        ?array $metadata = null,
        ?array $tags = null
    ): void {
        $updated = false;

        if ($title !== null && $title !== $this->title) {
            $this->title = $title;
            $updated = true;
        }

        if ($subtitle !== null && $subtitle !== $this->subtitle) {
            $this->subtitle = $subtitle;
            $updated = true;
        }

        if ($description !== null && $description !== $this->description) {
            $this->description = $description;
            $updated = true;
        }

        if ($authorId !== null && $authorId !== $this->authorId) {
            $this->authorId = $authorId;
            $updated = true;
        }

        if ($publisherId !== null && $publisherId !== $this->publisherId) {
            $this->publisherId = $publisherId;
            $updated = true;
        }

        if ($price !== null && !$price->equals($this->price)) {
            $this->price = $price;
            $updated = true;
        }

        if ($pageCount !== null && $pageCount !== $this->pageCount) {
            $this->pageCount = $pageCount;
            $updated = true;
        }

        if ($language !== null && $language !== $this->language) {
            $this->language = $language;
            $updated = true;
        }

        if ($coverImage !== null && $coverImage !== $this->coverImage) {
            $this->coverImage = $coverImage;
            $updated = true;
        }

        if ($metadata !== null && $metadata !== $this->metadata) {
            $this->metadata = $metadata;
            $updated = true;
        }

        if ($tags !== null && $tags !== $this->tags) {
            $this->tags = $tags;
            $updated = true;
        }

        if ($updated) {
            $this->updatedAt = new \DateTimeImmutable();
            $this->recordEvent(new BookUpdated($this));
        }
    }

    public function changeStatus(BookStatus $newStatus): void
    {
        $oldStatus = $this->status;
        $this->status = $this->status->transitionTo($newStatus);

        if ($newStatus->isPublished() && $this->publicationDate === null) {
            $this->publicationDate = new \DateTimeImmutable();
            $this->recordEvent(new BookPublished($this));
        }

        $this->updatedAt = new \DateTimeImmutable();
    }

    public function publish(): void
    {
        if ($this->status->isPublished()) {
            return;
        }

        $this->changeStatus(new BookStatus(BookStatus::PUBLISHED));
    }

    public function submitForReview(): void
    {
        if (!$this->status->isDraft()) {
            throw new InvalidBookException("Seul un brouillon peut être soumis pour relecture.");
        }

        if (empty($this->title) || empty($this->authorId)) {
            throw new InvalidBookException("Le livre doit avoir un titre et un auteur.");
        }

        $this->changeStatus(new BookStatus(BookStatus::PENDING_REVIEW));
    }

    // Getters
    public function getId(): ?int { return $this->id; }
    public function getTitle(): string { return $this->title; }
    public function getSubtitle(): string { return $this->subtitle; }
    public function getIsbn(): ISBN { return $this->isbn; }
    public function getDescription(): ?string { return $this->description; }
    public function getAuthorId(): ?int { return $this->authorId; }
    public function getPublisherId(): ?int { return $this->publisherId; }
    public function getStatus(): BookStatus { return $this->status; }
    public function getPrice(): BookPrice { return $this->price; }
    public function getPageCount(): int { return $this->pageCount; }
    public function getLanguage(): string { return $this->language; }
    public function getCoverImage(): ?string { return $this->coverImage; }
    public function getPublicationDate(): ?\DateTimeImmutable { return $this->publicationDate; }
    public function getSubmissionDate(): ?\DateTimeImmutable { return $this->submissionDate; }
    public function getMetadata(): array { return $this->metadata; }
    public function getTags(): array { return $this->tags; }

    public function setId(int $id): void { $this->id = $id; }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'subtitle' => $this->subtitle,
            'isbn' => (string)$this->isbn,
            'description' => $this->description,
            'author_id' => $this->authorId,
            'publisher_id' => $this->publisherId,
            'status' => $this->status->getValue(),
            'status_label' => $this->status->getLabel(),
            'price' => $this->price->getAmount(),
            'currency' => $this->price->getCurrency(),
            'page_count' => $this->pageCount,
            'language' => $this->language,
            'cover_image' => $this->coverImage,
            'publication_date' => $this->publicationDate?->format('Y-m-d H:i:s'),
            'submission_date' => $this->submissionDate?->format('Y-m-d H:i:s'),
            'metadata' => $this->metadata,
            'tags' => $this->tags,
            'created_at' => $this->createdAt->format('Y-m-d H:i:s'),
            'updated_at' => $this->updatedAt->format('Y-m-d H:i:s'),
        ];
    }
}

public function getAuthorDetails(AuthorRepositoryInterface $authorRepository): ?Author
{
    if (!$this->authorId) {
        return null;
    }
    return $authorRepository->findById($this->authorId);
}