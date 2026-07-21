<?php
// src/Infrastructure/Notifications/Channels/EmailChannel.php

namespace RaphaPublishing\Infrastructure\Notifications\Channels;

use RaphaPublishing\Domain\Notifications\Entity\Notification;
use RaphaPublishing\Infrastructure\Notifications\Services\EmailService;

class EmailChannel
{
    private EmailService $emailService;

    public function __construct(EmailService $emailService)
    {
        $this->emailService = $emailService;
    }

    public function send(Notification $notification): bool
    {
        $email = $notification->getEmail();
        if (empty($email)) {
            return false;
        }

        $data = $notification->getData();
        $subject = $notification->getTitle();
        $body = $notification->getBody();

        // Si c'est un template, on pourrait utiliser le template engine
        // Mais pour l'instant, on envoie directement

        return $this->emailService->send(
            $email,
            $subject,
            $body,
            $body // Version HTML (on pourrait améliorer)
        );
    }
}