<?php
// src/Application/Finance/DTO/RoyaltyData.php

namespace RaphaPublishing\Application\Finance\DTO;

class RoyaltyData
{
    public ?int $contractId = null;
    public ?int $bookId = null;
    public ?int $authorId = null;
    public ?float $amount = null;
    public ?string $period = null;
    public ?int $salesCount = null;
    public ?float $salesTotal = null;
    public ?string $status = null;

    public static function fromArray(array $data): self
    {
        $dto = new self();
        
        $dto->contractId = $data['contract_id'] ?? null;
        $dto->bookId = $data['book_id'] ?? null;
        $dto->authorId = $data['author_id'] ?? null;
        $dto->amount = $data['amount'] ?? null;
        $dto->period = $data['period'] ?? null;
        $dto->salesCount = $data['sales_count'] ?? null;
        $dto->salesTotal = $data['sales_total'] ?? null;
        $dto->status = $data['status'] ?? null;
        
        return $dto;
    }

    public function validate(): array
    {
        $errors = [];

        if (empty($this->contractId)) {
            $errors['contract_id'] = 'Le contrat est obligatoire.';
        }

        if (empty($this->bookId)) {
            $errors['book_id'] = 'Le livre est obligatoire.';
        }

        if (empty($this->authorId)) {
            $errors['author_id'] = "L'auteur est obligatoire.";
        }

        if ($this->amount === null || $this->amount < 0) {
            $errors['amount'] = 'Le montant est obligatoire et doit être positif.';
        }

        if (empty($this->period)) {
            $errors['period'] = 'La période est obligatoire.';
        }

        return $errors;
    }
}