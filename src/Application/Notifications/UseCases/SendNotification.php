<?php
// src/Application/Notifications/UseCases/SendNotification.php

namespace RaphaPublishing\Application\Notifications\UseCases;

use RaphaPublishing\Domain\Notifications\Entity\Notification;
use RaphaPublishing\Domain\Notifications\ValueObject\NotificationType;
use RaphaPublishing\Domain\Notifications\ValueObject\NotificationPriority;
use RaphaPublishing\Domain\Notifications\ValueObject\NotificationChannelType;
use RaphaPublishing\Domain\Notifications\Repository\NotificationRepositoryInterface;
use RaphaPublishing\Infrastructure\Notifications\Channels\EmailChannel;
use RaphaPublishing\Infrastructure\Notifications\Channels\DatabaseChannel;
use RaphaPublishing\Infrastructure\Notifications\Channels\SlackChannel;
use RaphaPublishing\Infrastructure\Notifications\Channels\WebhookChannel;
use RaphaPublishing\Application\Notifications\DTO\NotificationData;
use RaphaPublishing\Shared\Events\EventDispatcher;
use RaphaPublishing\Shared\Logger\LoggerInterface;

class SendNotification
{
    private NotificationRepositoryInterface $repository;
    private EmailChannel $emailChannel;
    private DatabaseChannel $databaseChannel;
    private SlackChannel $slackChannel;
    private WebhookChannel $webhookChannel;
    private EventDispatcher $eventDispatcher;
    private LoggerInterface $logger;

    public function __construct(
        NotificationRepositoryInterface $repository,
        EmailChannel $emailChannel,
        DatabaseChannel $databaseChannel,
        SlackChannel $slackChannel,
        WebhookChannel $webhookChannel,
        EventDispatcher $eventDispatcher,
        LoggerInterface $logger
    ) {
        $this->repository = $repository;
        $this->emailChannel = $emailChannel;
        $this->databaseChannel = $databaseChannel;
        $this->slackChannel = $slackChannel;
        $this->webhookChannel = $webhookChannel;
        $this->eventDispatcher = $eventDispatcher;
        $this->logger = $logger;
    }

    public function execute(NotificationData $data): Notification
    {
        // Créer la notification
        $notification = new Notification(
            $data->userId,
            new NotificationType($data->type),
            $data->title,
            $data->body,
            $data->channels ?? [NotificationChannelType::DATABASE],
            $data->priority ? new NotificationPriority($data->priority) : null
        );

        // Ajouter les métadonnées
        if ($data->data) {
            $notification->setData($data->data);
        }

        if ($data->email) {
            $notification->setEmail($data->email);
        }

        if ($data->phone) {
            $notification->setPhone($data->phone);
        }

        if ($data->slackChannel) {
            $notification->setSlackChannel($data->slackChannel);
        }

        if ($data->webhookUrl) {
            $notification->setWebhookUrl($data->webhookUrl);
        }

        if ($data->metadata) {
            $notification->setMetadata($data->metadata);
        }

        // Sauvegarder
        $savedNotification = $this->repository->save($notification);

        // Envoyer via les canaux
        $this->sendViaChannels($savedNotification);

        return $savedNotification;
    }

    private function sendViaChannels(Notification $notification): void
    {
        $channels = $notification->getChannels();
        $success = false;

        foreach ($channels as $channel) {
            try {
                $result = $this->sendViaChannel($notification, $channel);
                if ($result) {
                    $success = true;
                }
            } catch (\Exception $e) {
                $this->logger->error('Erreur d\'envoi de notification', [
                    'notification_id' => $notification->getId(),
                    'channel' => $channel,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        if ($success) {
            $notification->markAsSent();
        } else {
            $notification->markAsFailed('Aucun canal n\'a pu envoyer la notification.');
        }

        $this->repository->save($notification);

        // Dispatcher les événements
        foreach ($notification->getEvents() as $event) {
            $this->eventDispatcher->dispatch($event);
        }
    }

    private function sendViaChannel(Notification $notification, string $channel): bool
    {
        switch ($channel) {
            case NotificationChannelType::EMAIL:
                if ($notification->shouldSendEmail()) {
                    return $this->emailChannel->send($notification);
                }
                break;
            case NotificationChannelType::DATABASE:
                return $this->databaseChannel->send($notification);
            case NotificationChannelType::SLACK:
                if ($notification->shouldSendSlack()) {
                    return $this->slackChannel->send($notification);
                }
                break;
            case NotificationChannelType::WEBHOOK:
                if ($notification->shouldSendWebhook()) {
                    return $this->webhookChannel->send($notification);
                }
                break;
        }

        return false;
    }
}