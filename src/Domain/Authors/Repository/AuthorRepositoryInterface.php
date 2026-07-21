<?php
// src/Domain/Authors/Repository/AuthorRepositoryInterface.php

namespace RaphaPublishing\Domain\Authors\Repository;

use RaphaPublishing\Domain\Authors\Entity\Author;
use RaphaPublishing\Domain\Authors\ValueObject\AuthorName;

interface AuthorRepositoryInterface
{
    public function save(Author $author): Author;
    public function findById(int $id): ?Author;
    public function findByEmail(string $email): ?Author;
    public function findByUserId(int $userId): ?Author;
    public function findByName(string $name): array;
    public function findByStatus(string $status): array;
    public function findActive(): array;
    public function findAll(int $page = 1, int $perPage = 20): array;
    public function delete(int $id): bool;
    public function count(array $filters = []): int;
    public function search(string $query): array;
}