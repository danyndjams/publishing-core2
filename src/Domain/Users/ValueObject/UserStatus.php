<?php
// src/Domain/Users/ValueObject/UserStatus.php

namespace RaphaPublishing\Domain\Users\ValueObject;

class UserStatus
{
    public const ACTIVE = 'active';
    public const INACTIVE = 'inactive';
    public const PENDING = 'pending';
    public const SUSPENDED = 'suspended';
    public const DELETED = 'deleted';

    private string $value;

    public function __construct(string $value)
    {
        if (!in_array($value, self::getAll())) {
            throw new \InvalidArgumentException("Le statut utilisateur '{$value}' n'est pas valide.");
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
            self::ACTIVE => 'Actif',
            self::INACTIVE => 'Inactif',
            self::PENDING => 'En attente',
            self::SUSPENDED => 'Suspendu',
            self::DELETED => 'Supprimé',
        ];
        return $labels[$this->value] ?? $this->value;
    }

    public function getColor(): string
    {
        $colors = [
            self::ACTIVE => '#00a32a',
            self::INACTIVE => '#787c82',
            self::PENDING => '#f0a33c',
            self::SUSPENDED => '#d63638',
            self::DELETED => '#d63638',
        ];
        return $colors[$this->value] ?? '#787c82';
    }

    public function isActive(): bool
    {
        return $this->value === self::ACTIVE;
    }

    public function isPending(): bool
    {
        return $this->value === self::PENDING;
    }

    public static function getAll(): array
    {
        return [
            self::ACTIVE,
            self::INACTIVE,
            self::PENDING,
            self::SUSPENDED,
            self::DELETED,
        ];
    }

    public function __toString(): string
    {
        return $this->value;
    }
}