<?php
// src/Domain/Finance/ValueObject/RoyaltyType.php

namespace RaphaPublishing\Domain\Finance\ValueObject;

class RoyaltyType
{
    public const PERCENTAGE = 'percentage';
    public const FIXED = 'fixed';
    public const PROGRESSIVE = 'progressive';
    public const TIERED = 'tiered';

    private string $value;

    public function __construct(string $value)
    {
        if (!in_array($value, self::getAll())) {
            throw new \InvalidArgumentException("Le type de redevance '{$value}' n'est pas valide.");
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
            self::PERCENTAGE => 'Pourcentage',
            self::FIXED => 'Fixe par exemplaire',
            self::PROGRESSIVE => 'Progressive',
            self::TIERED => 'Par paliers',
        ];

        return $labels[$this->value] ?? $this->value;
    }

    public function isPercentage(): bool
    {
        return $this->value === self::PERCENTAGE;
    }

    public function isFixed(): bool
    {
        return $this->value === self::FIXED;
    }

    public function isProgressive(): bool
    {
        return $this->value === self::PROGRESSIVE;
    }

    public static function getAll(): array
    {
        return [
            self::PERCENTAGE,
            self::FIXED,
            self::PROGRESSIVE,
            self::TIERED,
        ];
    }

    public function __toString(): string
    {
        return $this->value;
    }
}