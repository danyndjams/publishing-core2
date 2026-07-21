<?php
// src/Infrastructure/Notifications/Channels/SlackChannel.php

namespace RaphaPublishing\Infrastructure\Notifications\Channels;

use RaphaPublishing\Domain\Notifications\Entity\Notification;
use RaphaPublishing\Shared\Logger\LoggerInterface;

class SlackChannel
{
    private LoggerInterface $logger;
    private ?string $webhookUrl;

    public function __construct(LoggerInterface $logger)
    {
        $this->logger = $logger;
        // Le webhook URL par défaut peut être configuré via les options WordPress
        $this->webhookUrl = get_option('rapha_slack_webhook_url', null);
    }

    public function send(Notification $notification): bool
    {
        $channel = $notification->getSlackChannel() ?: '#general';
        $webhookUrl = $notification->getWebhookUrl() ?: $this->webhookUrl;

        if (empty($webhookUrl)) {
            $this->logger->warning('Slack webhook URL non configuré.');
            return false;
        }

        $payload = [
            'channel' => $channel,
            'username' => 'RAPHA Publishing',
            'icon_emoji' => ':books:',
            'text' => sprintf(
                "*%s*\n%s\n\n_Type: %s_\n_Priorité: %s_",
                $notification->getTitle(),
                $notification->getBody(),
                $notification->getType()->getLabel(),
                $notification->getPriority()->getLabel()
            ),
            'attachments' => [
                [
                    'color' => $notification->getPriority()->getColor(),
                    'fields' => $this->buildFields($notification),
                ],
            ],
        ];

        // Envoyer via WordPress HTTP API
        $response = wp_remote_post($webhookUrl, [
            'body' => json_encode($payload),
            'headers' => ['Content-Type' => 'application/json'],
            'timeout' => 10,
        ]);

        if (is_wp_error($response)) {
            $this->logger->error('Erreur d\'envoi Slack', [
                'error' => $response->get_error_message(),
            ]);
            return false;
        }

        $code = wp_remote_retrieve_response_code($response);
        return $code >= 200 && $code < 300;
    }

    private function buildFields(Notification $notification): array
    {
        $fields = [
            [
                'title' => 'Utilisateur',
                'value' => $notification->getUserId(),
                'short' => true,
            ],
            [
                'title' => 'Type',
                'value' => $notification->getType()->getLabel(),
                'short' => true,
            ],
        ];

        $data = $notification->getData();
        if (!empty($data)) {
            $fields[] = [
                'title' => 'Données',
                'value' => json_encode($data, JSON_PRETTY_PRINT),
                'short' => false,
            ];
        }

        return $fields;
    }
}