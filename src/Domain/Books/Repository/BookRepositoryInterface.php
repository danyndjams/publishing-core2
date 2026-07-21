<?php
// src/Domain/Books/Repository/BookRepositoryInterface.php

namespace RaphaPublishing\Domain\Books\Repository;

use RaphaPublishing\Domain\Books\Entity\Book;
use RaphaPublishing\Domain\Books\ValueObject\ISBN;

interface BookRepositoryInterface
{
    public function save(Book $book): Book;
    public function findById(int $id): ?Book;
    public function findByIsbn(ISBN $isbn): ?Book;
    public function findByAuthor(int $authorId): array;
    public function findByStatus(string $status): array;
    public function findPublished(): array;
    public function findAll(int $page = 1, int $perPage = 20): array;
    public function delete(int $id): bool;
    public function count(array $filters = []): int;
}