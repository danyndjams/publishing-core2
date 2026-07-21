<?php
// src/Application/Notifications/DTO/NotificationTemplateData.php

namespace RaphaPublishing\Application\Notifications\DTO;

class NotificationTemplateData
{
    public ?string $name = null;
    public ?string $type = null;
    public ?string $channel = null;
    public ?string $subject = null;
    public ?string $body = null;
    public ?string $bodyHtml = null;
    public ?array $variables = null;
    public ?bool $isActive = true;
    public ?array $metadata = null;

    public static function fromArray(array $data): self
    {
        $dto = new self();
        
        $dto->name = $data['name'] ?? null;
        $dto->type = $data['type'] ?? null;
        $dto->channel = $data['channel'] ?? null;
        $dto->subject = $data['subject'] ?? null;
        $dto->body = $data['body'] ?? null;
        $dto->bodyHtml = $data['body_html'] ?? null;
        $dto->variables = $data['variables'] ?? null;
        $dto->isActive = $data['is_active'] ?? true;
        $dto->metadata = $data['metadata'] ?? null;
        
        return $dto;
    }

    public function validate(): array
    {
        $errors = [];

        if (empty($this->name)) {
            $errors['name'] = 'Le nom du template est obligatoire.';
        }

        if (empty($this->type)) {
            $errors['type'] = 'Le type de notification est obligatoire.';
        }

        if (empty($this->channel)) {
            $errors['channel'] = 'Le canal est obligatoire.';
        }

        if (empty($this->subject)) {
            $errors['subject'] = 'Le sujet est obligatoire.';
        }

        if (empty($this->body)) {
            $errors['body'] = 'Le contenu est obligatoire.';
        }

        return $errors;
    }
}