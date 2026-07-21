<?php
// src/Domain/Notifications/Entity/Notification.php

namespace RaphaPublishing\Domain\Notifications\Entity;

use RaphaPublishing\Domain\Notifications\ValueObject\NotificationType;
use RaphaPublishing\Domain\Notifications\ValueObject\NotificationPriority;
use RaphaPublishing\Domain\Notifications\ValueObject\NotificationStatus;
use RaphaPublishing\Domain\Notifications\ValueObject\NotificationChannelType;
use RaphaPublishing\Domain\Notifications\Events\NotificationSent;
use RaphaPublishing\Domain\Notifications\Events\NotificationRead;
use RaphaPublishing\Domain\Notifications\Events\NotificationFailed;
use RaphaPublishing\Shared\Entity\BaseEntity;

class Notification extends BaseEntity
{
    private ?int $id = null;
    private int $userId;
    private NotificationType $type;
    private string $title;
    private string $body;
    private array $data = [];
    private NotificationPriority $priority;
    private NotificationStatus $status;
    private array $channels = [];
    private ?string $email = null;
    private ?string $phone = null;
    private ?string $slackChannel = null;
    private ?string $webhookUrl = null;
    private ?\DateTimeImmutable $sentAt = null;
    private ?\DateTimeImmutable $readAt = null;
    private ?\DateTimeImmutable $deliveredAt = null;
    private ?string $errorMessage = null;
    private int $retryCount = 0;
    private array $metadata = [];

    public function __construct(
        int $userId,
        NotificationType $type,
        string $title,
        string $body,
        array $channels = [NotificationChannelType::DATABASE],
        NotificationPriority $priority = null
    ) {
        $this->userId = $userId;
        $this->type = $type;
        $this->title = $title;
        $this->body = $body;
        $this->channels = $channels;
        $this->priority = $priority ?? new NotificationPriority(NotificationPriority::NORMAL);
        $this->status = new NotificationStatus(NotificationStatus::PENDING);
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function markAsSent(): void
    {
        $this->status = new NotificationStatus(NotificationStatus::SENT);
        $this->sentAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
        $this->recordEvent(new NotificationSent($this));
    }

    public function markAsDelivered(): void
    {
        $this->status = new NotificationStatus(NotificationStatus::DELIVERED);
        $this->deliveredAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function markAsRead(): void
    {
        if ($this->status->isRead()) {
            return;
        }

        $this->status = new NotificationStatus(NotificationStatus::READ);
        $this->readAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
        $this->recordEvent(new NotificationRead($this));
    }

    public function markAsFailed(string $error): void
    {
        $this->status = new NotificationStatus(NotificationStatus::FAILED);
        $this->errorMessage = $error;
        $this->retryCount++;
        $this->updatedAt = new \DateTimeImmutable();
        $this->recordEvent(new NotificationFailed($this, $error));
    }

    public function queue(): void
    {
        $this->status = new NotificationStatus(NotificationStatus::QUEUED);
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function canRetry(): bool
    {
        return $this->retryCount < 3 && $this->status->getValue() === NotificationStatus::FAILED;
    }

    public function shouldSendEmail(): bool
    {
        return in_array(NotificationChannelType::EMAIL, $this->channels) && !empty($this->email);
    }

    public function shouldSendSms(): bool
    {
        return in_array(NotificationChannelType::SMS, $this->channels) && !empty($this->phone);
    }

    public function shouldSendSlack(): bool
    {
        return in_array(NotificationChannelType::SLACK, $this->channels) && !empty($this->slackChannel);
    }

    public function shouldSendWebhook(): bool
    {
        return in_array(NotificationChannelType::WEBHOOK, $this->channels) && !empty($this->webhookUrl);
    }

    // Getters
    public function getId(): ?int { return $this->id; }
    public function getUserId(): int { return $this->userId; }
    public function getType(): NotificationType { return $this->type; }
    public function getTitle(): string { return $this->title; }
    public function getBody(): string { return $this->body; }
    public function getData(): array { return $this->data; }
    public function getPriority(): NotificationPriority { return $this->priority; }
    public function getStatus(): NotificationStatus { return $this->status; }
    public function getChannels(): array { return $this->channels; }
    public function getEmail(): ?string { return $this->email; }
    public function getPhone(): ?string { return $this->phone; }
    public function getSlackChannel(): ?string { return $this->slackChannel; }
    public function getWebhookUrl(): ?string { return $this->webhookUrl; }
    public function getSentAt(): ?\DateTimeImmutable { return $this->sentAt; }
    public function getReadAt(): ?\DateTimeImmutable { return $this->readAt; }
    public function getDeliveredAt(): ?\DateTimeImmutable { return $this->deliveredAt; }
    public function getErrorMessage(): ?string { return $this->errorMessage; }
    public function getRetryCount(): int { return $this->retryCount; }
    public function getMetadata(): array { return $this->metadata; }

    // Setters
    public function setId(int $id): void { $this->id = $id; }
    public function setData(array $data): void { $this->data = $data; }
    public function setEmail(string $email): void { $this->email = $email; }
    public function setPhone(string $phone): void { $this->phone = $phone; }
    public function setSlackChannel(string $channel): void { $this->slackChannel = $channel; }
    public function setWebhookUrl(string $url): void { $this->webhookUrl = $url; }
    public function setMetadata(array $metadata): void { $this->metadata = $metadata; }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->userId,
            'type' => $this->type->getValue(),
            'type_label' => $this->type->getLabel(),
            'type_icon' => $this->type->getIcon(),
            'title' => $this->title,
            'body' => $this->body,
            'data' => $this->data,
            'priority' => $this->priority->getValue(),
            'priority_label' => $this->priority->getLabel(),
            'priority_color' => $this->priority->getColor(),
            'status' => $this->status->getValue(),
            'status_label' => $this->status->getLabel(),
            'status_color' => $this->status->getColor(),
            'channels' => $this->channels,
            'email' => $this->email,
            'phone' => $this->phone,
            'sent_at' => $this->sentAt?->format('Y-m-d H:i:s'),
            'read_at' => $this->readAt?->format('Y-m-d H:i:s'),
            'delivered_at' => $this->deliveredAt?->format('Y-m-d H:i:s'),
            'error_message' => $this->errorMessage,
            'retry_count' => $this->retryCount,
            'is_read' => $this->status->isRead(),
            'metadata' => $this->metadata,
            'created_at' => $this->createdAt->format('Y-m-d H:i:s'),
            'updated_at' => $this->updatedAt->format('Y-m-d H:i:s'),
        ];
    }
}