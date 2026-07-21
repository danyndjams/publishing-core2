<?php
// src/Application/Finance/DTO/ContractData.php

namespace RaphaPublishing\Application\Finance\DTO;

class ContractData
{
    public ?int $authorId = null;
    public ?int $bookId = null;
    public ?float $royaltyRate = null;
    public ?string $royaltyType = null;
    public ?array $royaltyTiers = null;
    public ?float $advancePayment = null;
    public ?string $currency = 'EUR';
    public ?array $territories = null;
    public ?array $formats = null;
    public ?string $status = null;
    public ?array $clauses = null;
    public ?array $metadata = null;

    public static function fromArray(array $data): self
    {
        $dto = new self();
        
        $dto->authorId = $data['author_id'] ?? null;
        $dto->bookId = $data['book_id'] ?? null;
        $dto->royaltyRate = $data['royalty_rate'] ?? null;
        $dto->royaltyType = $data['royalty_type'] ?? null;
        $dto->royaltyTiers = $data['royalty_tiers'] ?? null;
        $dto->advancePayment = $data['advance_payment'] ?? null;
        $dto->currency = $data['currency'] ?? 'EUR';
        $dto->territories = $data['territories'] ?? null;
        $dto->formats = $data['formats'] ?? null;
        $dto->status = $data['status'] ?? null;
        $dto->clauses = $data['clauses'] ?? null;
        $dto->metadata = $data['metadata'] ?? null;
        
        return $dto;
    }

    public function validate(): array
    {
        $errors = [];

        if (empty($this->authorId)) {
            $errors['author_id'] = "L'auteur est obligatoire.";
        }

        if (empty($this->bookId)) {
            $errors['book_id'] = 'Le livre est obligatoire.';
        }

        if ($this->royaltyRate === null || $this->royaltyRate < 0) {
            $errors['royalty_rate'] = 'Le taux de redevance est obligatoire et doit être positif.';
        }

        if (empty($this->royaltyType)) {
            $errors['royalty_type'] = 'Le type de redevance est obligatoire.';
        }

        if (empty($this->territories)) {
            $errors['territories'] = 'Au moins un territoire est obligatoire.';
        }

        if (empty($this->formats)) {
            $errors['formats'] = 'Au moins un format est obligatoire.';
        }

        return $errors;
    }
}