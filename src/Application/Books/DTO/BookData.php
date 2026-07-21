<?php
// src/Application/Books/DTO/BookData.php

namespace RaphaPublishing\Application\Books\DTO;

class BookData
{
    public ?string $title = null;
    public ?string $subtitle = null;
    public ?string $isbn = null;
    public ?string $description = null;
    public ?int $authorId = null;
    public ?int $publisherId = null;
    public ?float $price = null;
    public ?int $pageCount = null;
    public ?string $language = null;
    public ?string $coverImage = null;
    public ?array $metadata = null;
    public ?array $tags = null;

    public static function fromArray(array $data): self
    {
        $dto = new self();
        
        $dto->title = $data['title'] ?? null;
        $dto->subtitle = $data['subtitle'] ?? null;
        $dto->isbn = $data['isbn'] ?? null;
        $dto->description = $data['description'] ?? null;
        $dto->authorId = $data['author_id'] ?? null;
        $dto->publisherId = $data['publisher_id'] ?? null;
        $dto->price = $data['price'] ?? null;
        $dto->pageCount = $data['page_count'] ?? null;
        $dto->language = $data['language'] ?? null;
        $dto->coverImage = $data['cover_image'] ?? null;
        $dto->metadata = $data['metadata'] ?? null;
        $dto->tags = $data['tags'] ?? null;
        
        return $dto;
    }

    public function validate(): array
    {
        $errors = [];

        if (empty($this->title)) {
            $errors['title'] = 'Le titre est obligatoire.';
        }

        if (empty($this->isbn)) {
            $errors['isbn'] = "L'ISBN est obligatoire.";
        }

        if (empty($this->authorId)) {
            $errors['author_id'] = "L'auteur est obligatoire.";
        }

        return $errors;
    }
}