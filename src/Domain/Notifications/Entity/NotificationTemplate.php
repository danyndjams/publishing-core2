<?php
// src/Domain/Notifications/Entity/NotificationTemplate.php

namespace RaphaPublishing\Domain\Notifications\Entity;

use RaphaPublishing\Domain\Notifications\ValueObject\NotificationType;
use RaphaPublishing\Domain\Notifications\ValueObject\NotificationChannelType;
use RaphaPublishing\Shared\Entity\BaseEntity;

class NotificationTemplate extends BaseEntity
{
    private ?int $id = null;
    private string $name;
    private NotificationType $type;
    private NotificationChannelType $channel;
    private string $subject;
    private string $body;
    private string $bodyHtml;
    private array $variables = [];
    private bool $isActive = true;
    private array $metadata = [];

    public function __construct(
        string $name,
        NotificationType $type,
        NotificationChannelType $channel,
        string $subject,
        string $body,
        string $bodyHtml = ''
    ) {
        $this->name = $name;
        $this->type = $type;
        $this->channel = $channel;
        $this->subject = $subject;
        $this->body = $body;
        $this->bodyHtml = $bodyHtml ?: $this->convertToHtml($body);
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
    }

    private function convertToHtml(string $text): string
    {
        // Convertir les retours à la ligne en <br>
        $html = nl2br(htmlspecialchars($text));
        return $html;
    }

    public function render(array $data): array
    {
        $renderedSubject = $this->renderTemplate($this->subject, $data);
        $renderedBody = $this->renderTemplate($this->body, $data);
        $renderedBodyHtml = $this->renderTemplate($this->bodyHtml, $data);

        return [
            'subject' => $renderedSubject,
            'body' => $renderedBody,
            'body_html' => $renderedBodyHtml,
        ];
    }

    private function renderTemplate(string $template, array $data): string
    {
        // Remplacer les variables {{ variable }}
        $result = $template;
        foreach ($data as $key => $value) {
            if (is_scalar($value)) {
                $result = str_replace('{{ ' . $key . ' }}', (string)$value, $result);
                $result = str_replace('{{' . $key . '}}', (string)$value, $result);
            }
        }
        return $result;
    }

    public function update(string $subject, string $body, string $bodyHtml = ''): void
    {
        $this->subject = $subject;
        $this->body = $body;
        $this->bodyHtml = $bodyHtml ?: $this->convertToHtml($body);
        $this->updatedAt = new \DateTimeImmutable();
    }

    // Getters
    public function getId(): ?int { return $this->id; }
    public function getName(): string { return $this->name; }
    public function getType(): NotificationType { return $this->type; }
    public function getChannel(): NotificationChannelType { return $this->channel; }
    public function getSubject(): string { return $this->subject; }
    public function getBody(): string { return $this->body; }
    public function getBodyHtml(): string { return $this->bodyHtml; }
    public function getVariables(): array { return $this->variables; }
    public function isActive(): bool { return $this->isActive; }
    public function getMetadata(): array { return $this->metadata; }

    public function setId(int $id): void { $this->id = $id; }
    public function setVariables(array $variables): void { $this->variables = $variables; }
    public function setIsActive(bool $isActive): void { $this->isActive = $isActive; }
    public function setMetadata(array $metadata): void { $this->metadata = $metadata; }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'type' => $this->type->getValue(),
            'type_label' => $this->type->getLabel(),
            'channel' => $this->channel->getValue(),
            'channel_label' => $this->channel->getLabel(),
            'subject' => $this->subject,
            'body' => $this->body,
            'body_html' => $this->bodyHtml,
            'variables' => $this->variables,
            'is_active' => $this->isActive,
            'metadata' => $this->metadata,
            'created_at' => $this->createdAt->format('Y-m-d H:i:s'),
            'updated_at' => $this->updatedAt->format('Y-m-d H:i:s'),
        ];
    }
}