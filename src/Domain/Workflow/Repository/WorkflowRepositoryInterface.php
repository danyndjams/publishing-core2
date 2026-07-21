<?php
// src/Domain/Workflow/Repository/WorkflowRepositoryInterface.php

namespace RaphaPublishing\Domain\Workflow\Repository;

use RaphaPublishing\Domain\Workflow\Entity\Workflow;

interface WorkflowRepositoryInterface
{
    public function save(Workflow $workflow): Workflow;
    public function findById(int $id): ?Workflow;
    public function findByEntity(int $entityId, string $entityType): array;
    public function findByStatus(string $status): array;
    public function findByType(string $type): array;
    public function findByAssignee(int $userId): array;
    public function findOverdue(): array;
    public function findAll(int $page = 1, int $perPage = 20): array;
    public function delete(int $id): bool;
    public function count(array $filters = []): int;
}