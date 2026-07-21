<?php
// src/Domain/Notifications/ValueObject/NotificationPriority.php

namespace RaphaPublishing\Domain\Notifications\ValueObject;

class NotificationPriority
{
    public const LOW = 'low';
    public const NORMAL = 'normal';
    public const HIGH = 'high';
    public const URGENT = 'urgent';

    private string $value;

    public function __construct(string $value)
    {
        if (!in_array($value, self::getAll())) {
            throw new \InvalidArgumentException("La priorité '{$value}' n'est pas valide.");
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
            self::LOW => 'Basse',
            self::NORMAL => 'Normale',
            self::HIGH => 'Haute',
            self::URGENT => 'Urgente',
        ];

        return $labels[$this->value] ?? $this->value;
    }

    public function getColor(): string
    {
        $colors = [
            self::LOW => '#787c82',
            self::NORMAL => '#0073aa',
            self::HIGH => '#f0a33c',
            self::URGENT => '#d63638',
        ];

        return $colors[$this->value] ?? '#787c82';
    }

    public function getLevel(): int
    {
        $levels = [
            self::LOW => 1,
            self::NORMAL => 2,
            self::HIGH => 3,
            self::URGENT => 4,
        ];

        return $levels[$this->value] ?? 1;
    }

    public function isUrgent(): bool
    {
        return $this->value === self::URGENT;
    }

    public function isHigh(): bool
    {
        return $this->value === self::HIGH;
    }

    public static function getAll(): array
    {
        return [
            self::LOW,
            self::NORMAL,
            self::HIGH,
            self::URGENT,
        ];
    }

    public function __toString(): string
    {
        return $this->value;
    }
}