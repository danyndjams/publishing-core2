<?php
// src/Domain/Finance/ValueObject/ContractStatus.php

namespace RaphaPublishing\Domain\Finance\ValueObject;

class ContractStatus
{
    public const DRAFT = 'draft';
    public const PENDING_SIGNATURE = 'pending_signature';
    public const ACTIVE = 'active';
    public const EXPIRED = 'expired';
    public const TERMINATED = 'terminated';
    public const ARCHIVED = 'archived';

    private string $value;

    public function __construct(string $value)
    {
        if (!in_array($value, self::getAll())) {
            throw new \InvalidArgumentException("Le statut de contrat '{$value}' n'est pas valide.");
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
            self::DRAFT => 'Brouillon',
            self::PENDING_SIGNATURE => 'En attente de signature',
            self::ACTIVE => 'Actif',
            self::EXPIRED => 'Expiré',
            self::TERMINATED => 'Résilié',
            self::ARCHIVED => 'Archivé',
        ];

        return $labels[$this->value] ?? $this->value;
    }

    public function getColor(): string
    {
        $colors = [
            self::DRAFT => '#787c82',
            self::PENDING_SIGNATURE => '#f0a33c',
            self::ACTIVE => '#00a32a',
            self::EXPIRED => '#d63638',
            self::TERMINATED => '#d63638',
            self::ARCHIVED => '#787c82',
        ];

        return $colors[$this->value] ?? '#787c82';
    }

    public function isActive(): bool
    {
        return $this->value === self::ACTIVE;
    }

    public function isExpired(): bool
    {
        return $this->value === self::EXPIRED;
    }

    public static function getAll(): array
    {
        return [
            self::DRAFT,
            self::PENDING_SIGNATURE,
            self::ACTIVE,
            self::EXPIRED,
            self::TERMINATED,
            self::ARCHIVED,
        ];
    }

    public function __toString(): string
    {
        return $this->value;
    }
}