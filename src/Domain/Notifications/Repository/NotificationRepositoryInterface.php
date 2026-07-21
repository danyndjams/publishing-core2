<?php
// src/Domain/Notifications/Repository/NotificationRepositoryInterface.php

namespace RaphaPublishing\Domain\Notifications\Repository;

use RaphaPublishing\Domain\Notifications\Entity\Notification;

interface NotificationRepositoryInterface
{
    public function save(Notification $notification): Notification;
    public function findById(int $id): ?Notification;
    public function findByUser(int $userId, int $limit = 50): array;
    public function findUnreadByUser(int $userId, int $limit = 20): array;
    public function findByStatus(string $status): array;
    public function findByType(string $type): array;
    public function findFailed(int $limit = 50): array;
    public function findPending(): array;
    public function markAllAsRead(int $userId): bool;
    public function delete(int $id): bool;
    public function deleteOld(int $days = 90): int;
    public function countUnread(int $userId): int;
    public function count(array $filters = []): int;
}