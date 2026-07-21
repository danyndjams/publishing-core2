<?php
// src/Domain/Authors/ValueObject/AuthorStatus.php

namespace RaphaPublishing\Domain\Authors\ValueObject;

class AuthorStatus
{
    public const ACTIVE = 'active';
    public const INACTIVE = 'inactive';
    public const ARCHIVED = 'archived';
    public const PENDING = 'pending';
    public const SUSPENDED = 'suspended';

    private const TRANSITIONS = [
        self::PENDING => [self::ACTIVE, self::INACTIVE],
        self::ACTIVE => [self::INACTIVE, self::SUSPENDED, self::ARCHIVED],
        self::INACTIVE => [self::ACTIVE, self::ARCHIVED],
        self::SUSPENDED => [self::ACTIVE, self::ARCHIVED],
        self::ARCHIVED => [self::ACTIVE],
    ];

    private string $value;

    public function __construct(string $value)
    {
        if (!in_array($value, self::getAll())) {
            throw new \InvalidArgumentException("Le statut '{$value}' n'est pas valide.");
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
            self::ARCHIVED => 'Archivé',
            self::PENDING => 'En attente',
            self::SUSPENDED => 'Suspendu',
        ];

        return $labels[$this->value] ?? $this->value;
    }

    public function getColor(): string
    {
        $colors = [
            self::ACTIVE => '#00a32a',
            self::INACTIVE => '#d63638',
            self::ARCHIVED => '#787c82',
            self::PENDING => '#f0a33c',
            self::SUSPENDED => '#d63638',
        ];

        return $colors[$this->value] ?? '#787c82';
    }

    public function canTransitionTo(self $newStatus): bool
    {
        if (!isset(self::TRANSITIONS[$this->value])) {
            return false;
        }

        return in_array($newStatus->getValue(), self::TRANSITIONS[$this->value]);
    }

    public function transitionTo(self $newStatus): self
    {
        if (!$this->canTransitionTo($newStatus)) {
            throw new \RuntimeException(
                "Transition impossible de '{$this->value}' vers '{$newStatus->getValue()}'"
            );
        }

        return $newStatus;
    }

    public function isActive(): bool
    {
        return $this->value === self::ACTIVE;
    }

    public function isArchived(): bool
    {
        return $this->value === self::ARCHIVED;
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
            self::ARCHIVED,
            self::PENDING,
            self::SUSPENDED,
        ];
    }

    public function __toString(): string
    {
        return $this->value;
    }
}