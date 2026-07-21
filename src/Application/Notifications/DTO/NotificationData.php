<?php
// src/Application/Notifications/DTO/NotificationData.php

namespace RaphaPublishing\Application\Notifications\DTO;

class NotificationData
{
    public ?int $userId = null;
    public ?string $type = null;
    public ?string $title = null;
    public ?string $body = null;
    public ?array $data = null;
    public ?string $priority = null;
    public ?array $channels = null;
    public ?string $email = null;
    public ?string $phone = null;
    public ?string $slackChannel = null;
    public ?string $webhookUrl = null;
    public ?array $metadata = null;

    public static function fromArray(array $data): self
    {
        $dto = new self();
        
        $dto->userId = $data['user_id'] ?? null;
        $dto->type = $data['type'] ?? null;
        $dto->title = $data['title'] ?? null;
        $dto->body = $data['body'] ?? null;
        $dto->data = $data['data'] ?? null;
        $dto->priority = $data['priority'] ?? null;
        $dto->channels = $data['channels'] ?? null;
        $dto->email = $data['email'] ?? null;
        $dto->phone = $data['phone'] ?? null;
        $dto->slackChannel = $data['slack_channel'] ?? null;
        $dto->webhookUrl = $data['webhook_url'] ?? null;
        $dto->metadata = $data['metadata'] ?? null;
        
        return $dto;
    }

    public function validate(): array
    {
        $errors = [];

        if (empty($this->userId)) {
            $errors['user_id'] = "L'utilisateur est obligatoire.";
        }

        if (empty($this->type)) {
            $errors['type'] = 'Le type de notification est obligatoire.';
        }

        if (empty($this->title)) {
            $errors['title'] = 'Le titre est obligatoire.';
        }

        if (empty($this->body)) {
            $errors['body'] = 'Le contenu est obligatoire.';
        }

        if (!empty($this->email) && !filter_var($this->email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = "L'email n'est pas valide.";
        }

        if (!empty($this->webhookUrl) && !filter_var($this->webhookUrl, FILTER_VALIDATE_URL)) {
            $errors['webhook_url'] = "L'URL du webhook n'est pas valide.";
        }

        return $errors;
    }
}