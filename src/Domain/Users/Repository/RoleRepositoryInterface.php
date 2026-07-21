<?php
// src/Domain/Users/Repository/RoleRepositoryInterface.php

namespace RaphaPublishing\Domain\Users\Repository;

use RaphaPublishing\Domain\Users\Entity\Role;

interface RoleRepositoryInterface
{
    public function save(Role $role): Role;
    public function findById(int $id): ?Role;
    public function findBySlug(string $slug): ?Role;
    public function findAll(): array;
    public function findDefault(): ?Role;
    public function delete(int $id): bool;
}