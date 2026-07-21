<?php
// src/Domain/Notifications/ValueObject/NotificationChannelType.php

namespace RaphaPublishing\Domain\Notifications\ValueObject;

class NotificationChannelType
{
    public const EMAIL = 'email';
    public const DATABASE = 'database';
    public const WEBHOOK = 'webhook';
    public const SLACK = 'slack';
    public const SMS = 'sms';
    public const PUSH = 'push';

    private string $value;

    public function __construct(string $value)
    {
        if (!in_array($value, self::getAll())) {
            throw new \InvalidArgumentException("Le canal '{$value}' n'est pas valide.");
        }

        $this->value = $value;
    }

    public function getValue(): string
    {
        return $this->value;
    }

    public function getLabel(): string
    {
        $labels = [
            self::EMAIL => 'Email',
            self::DATABASE => 'Base de données',
            self::WEBHOOK => 'Webhook',
            self::SLACK => 'Slack',
            self::SMS => 'SMS',
            self::PUSH => 'Push',
        ];

        return $labels[$this->value] ?? $this->value;
    }

    public function getIcon(): string
    {
        $icons = [
            self::EMAIL => '📧',
            self::DATABASE => '💾',
            self::WEBHOOK => '🔗',
            self::SLACK => '💬',
            self::SMS => '📱',
            self::PUSH => '🔔',
        ];

        return $icons[$this->value] ?? '📬';
    }

    public function isAsync(): bool
    {
        return in_array($this->value, [
            self::EMAIL,
            self::WEBHOOK,
            self::SLACK,
            self::SMS,
        ]);
    }

    public function isSync(): bool
    {
        return $this->value === self::DATABASE;
    }

    public static function getAll(): array
    {
        return [
            self::EMAIL,
            self::DATABASE,
            self::WEBHOOK,
            self::SLACK,
            self::SMS,
            self::PUSH,
        ];
    }

    public function __toString(): string
    {
        return $this->value;
    }
}