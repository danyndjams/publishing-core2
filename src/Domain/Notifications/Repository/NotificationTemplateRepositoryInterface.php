<?php
// src/Domain/Notifications/Repository/NotificationTemplateRepositoryInterface.php

namespace RaphaPublishing\Domain\Notifications\Repository;

use RaphaPublishing\Domain\Notifications\Entity\NotificationTemplate;

interface NotificationTemplateRepositoryInterface
{
    public function save(NotificationTemplate $template): NotificationTemplate;
    public function findById(int $id): ?NotificationTemplate;
    public function findByTypeAndChannel(string $type, string $channel): ?NotificationTemplate;
    public function findAll(): array;
    public function findActive(): array;
    public function delete(int $id): bool;
}