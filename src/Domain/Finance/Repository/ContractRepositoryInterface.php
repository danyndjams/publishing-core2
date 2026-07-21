<?php
// src/Domain/Finance/Repository/ContractRepositoryInterface.php

namespace RaphaPublishing\Domain\Finance\Repository;

use RaphaPublishing\Domain\Finance\Entity\Contract;

interface ContractRepositoryInterface
{
    public function save(Contract $contract): Contract;
    public function findById(int $id): ?Contract;
    public function findByAuthor(int $authorId): array;
    public function findByBook(int $bookId): ?Contract;
    public function findByReference(string $reference): ?Contract;
    public function findByStatus(string $status): array;
    public function findActive(): array;
    public function findExpiringSoon(int $days = 30): array;
    public function findAll(int $page = 1, int $perPage = 20): array;
    public function delete(int $id): bool;
    public function count(array $filters = []): int;
}