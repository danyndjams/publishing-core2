<?php
// src/Infrastructure/Notifications/Channels/DatabaseChannel.php

namespace RaphaPublishing\Infrastructure\Notifications\Channels;

use RaphaPublishing\Domain\Notifications\Entity\Notification;
use RaphaPublishing\Domain\Notifications\Repository\NotificationRepositoryInterface;

class DatabaseChannel
{
    private NotificationRepositoryInterface $repository;

    public function __construct(NotificationRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }

    public function send(Notification $notification): bool
    {
        // La notification est déjà en base de données
        // On marque simplement comme délivrée
        $notification->markAsDelivered();
        $this->repository->save($notification);
        return true;
    }
}