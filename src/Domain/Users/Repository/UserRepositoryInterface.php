<?php
// src/Domain/Users/Repository/UserRepositoryInterface.php

namespace RaphaPublishing\Domain\Users\Repository;

use RaphaPublishing\Domain\Users\Entity\User;

interface UserRepositoryInterface
{
    public function save(User $user): User;
    public function findById(int $id): ?User;
    public function findByWpUserId(int $wpUserId): ?User;
    public function findByEmail(string $email): ?User;
    public function findByType(string $type): array;
    public function findByStatus(string $status): array;
    public function findActive(): array;
    public function findAll(int $page = 1, int $perPage = 20): array;
    public function delete(int $id): bool;
    public function count(array $filters = []): int;
    public function findWithRole(string $role): array;
}