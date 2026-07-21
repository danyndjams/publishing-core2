<?php
// src/Domain/Finance/Repository/RoyaltyRepositoryInterface.php

namespace RaphaPublishing\Domain\Finance\Repository;

use RaphaPublishing\Domain\Finance\Entity\Royalty;

interface RoyaltyRepositoryInterface
{
    public function save(Royalty $royalty): Royalty;
    public function findById(int $id): ?Royalty;
    public function findByAuthor(int $authorId): array;
    public function findByBook(int $bookId): array;
    public function findByContract(int $contractId): array;
    public function findByPeriod(string $period): array;
    public function findByStatus(string $status): array;
    public function findPendingForAuthor(int $authorId): array;
    public function findByAuthorAndPeriod(int $authorId, string $period): array;
    public function findAll(int $page = 1, int $perPage = 20): array;
    public function delete(int $id): bool;
    public function count(array $filters = []): int;
    public function getTotalByAuthor(int $authorId): float;
}