<?php
// src/Domain/Commerce/ValueObject/ProductStatus.php

namespace RaphaPublishing\Domain\Commerce\ValueObject;

class ProductStatus
{
    public const DRAFT = 'draft';
    public const PENDING_SYNC = 'pending_sync';
    public const SYNCED = 'synced';
    public const SYNC_ERROR = 'sync_error';
    public const PUBLISHED = 'published';
    public const ARCHIVED = 'archived';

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
            self::DRAFT => 'Brouillon',
            self::PENDING_SYNC => 'En attente de synchronisation',
            self::SYNCED => 'Synchronisé',
            self::SYNC_ERROR => 'Erreur de synchronisation',
            self::PUBLISHED => 'Publié',
            self::ARCHIVED => 'Archivé',
        ];

        return $labels[$this->value] ?? $this->value;
    }

    public function getColor(): string
    {
        $colors = [
            self::DRAFT => '#787c82',
            self::PENDING_SYNC => '#f0a33c',
            self::SYNCED => '#00a32a',
            self::SYNC_ERROR => '#d63638',
            self::PUBLISHED => '#00a32a',
            self::ARCHIVED => '#787c82',
        ];

        return $colors[$this->value] ?? '#787c82';
    }

    public function isSynced(): bool
    {
        return $this->value === self::SYNCED;
    }

    public function hasError(): bool
    {
        return $this->value === self::SYNC_ERROR;
    }

    public static function getAll(): array
    {
        return [
            self::DRAFT,
            self::PENDING_SYNC,
            self::SYNCED,
            self::SYNC_ERROR,
            self::PUBLISHED,
            self::ARCHIVED,
        ];
    }

    public function __toString(): string
    {
        return $this->value;
    }
}