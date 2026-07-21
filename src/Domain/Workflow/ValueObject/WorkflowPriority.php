<?php
// src/Domain/Workflow/ValueObject/WorkflowPriority.php

namespace RaphaPublishing\Domain\Workflow\ValueObject;

class WorkflowPriority
{
    public const LOW = 'low';
    public const MEDIUM = 'medium';
    public const HIGH = 'high';
    public const URGENT = 'urgent';
    public const CRITICAL = 'critical';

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
            self::MEDIUM => 'Moyenne',
            self::HIGH => 'Haute',
            self::URGENT => 'Urgente',
            self::CRITICAL => 'Critique',
        ];

        return $labels[$this->value] ?? $this->value;
    }

    public function getWeight(): int
    {
        $weights = [
            self::LOW => 1,
            self::MEDIUM => 2,
            self::HIGH => 3,
            self::URGENT => 4,
            self::CRITICAL => 5,
        ];

        return $weights[$this->value] ?? 1;
    }

    public function getColor(): string
    {
        $colors = [
            self::LOW => '#787c82',
            self::MEDIUM => '#f0a33c',
            self::HIGH => '#d63638',
            self::URGENT => '#d63638',
            self::CRITICAL => '#d63638',
        ];

        return $colors[$this->value] ?? '#787c82';
    }

    public static function getAll(): array
    {
        return [
            self::LOW,
            self::MEDIUM,
            self::HIGH,
            self::URGENT,
            self::CRITICAL,
        ];
    }

    public function __toString(): string
    {
        return $this->value;
    }
}