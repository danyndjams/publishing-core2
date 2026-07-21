<?php
// src/Infrastructure/Notifications/Channels/WebhookChannel.php

namespace RaphaPublishing\Infrastructure\Notifications\Channels;

use RaphaPublishing\Domain\Notifications\Entity\Notification;
use RaphaPublishing\Shared\Logger\LoggerInterface;

class WebhookChannel
{
    private LoggerInterface $logger;

    public function __construct(LoggerInterface $logger)
    {
        $this->logger = $logger;
    }

    public function send(Notification $notification): bool
    {
        $webhookUrl = $notification->getWebhookUrl();
        if (empty($webhookUrl)) {
            return false;
        }

        $payload = [
            'event' => 'notification',
            'notification' => [
                'id' => $notification->getId(),
                'type' => $notification->getType()->getValue(),
                'type_label' => $notification->getType()->getLabel(),
                'priority' => $notification->getPriority()->getValue(),
                'title' => $notification->getTitle(),
                'body' => $notification->getBody(),
                'data' => $notification->getData(),
                'user_id' => $notification->getUserId(),
                'created_at' => $notification->getCreatedAt()->format('c'),
            ],
            'metadata' => $notification->getMetadata(),
        ];

        $response = wp_remote_post($webhookUrl, [
            'body' => json_encode($payload),
            'headers' => [
                'Content-Type' => 'application/json',
                'X-RAPHA-Event' => 'notification.sent',
            ],
            'timeout' => 10,
        ]);

        if (is_wp_error($response)) {
            $this->logger->error('Erreur d\'envoi webhook', [
                'error' => $response->get_error_message(),
                'url' => $webhookUrl,
            ]);
            return false;
        }

        $code = wp_remote_retrieve_response_code($response);
        return $code >= 200 && $code < 300;
    }
}