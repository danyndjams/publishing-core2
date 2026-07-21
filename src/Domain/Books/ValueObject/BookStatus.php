<?php
// src/Domain/Books/ValueObject/BookStatus.php

namespace RaphaPublishing\Domain\Books\ValueObject;

class BookStatus
{
    public const DRAFT = 'draft';
    public const PENDING_REVIEW = 'pending_review';
    public const IN_REVIEW = 'in_review';
    public const REJECTED = 'rejected';
    public const ACCEPTED = 'accepted';
    public const IN_PRODUCTION = 'in_production';
    public const PUBLISHED = 'published';
    public const ARCHIVED = 'archived';

    private const TRANSITIONS = [
        self::DRAFT => [self::PENDING_REVIEW, self::ARCHIVED],
        self::PENDING_REVIEW => [self::IN_REVIEW, self::REJECTED, self::DRAFT],
        self::IN_REVIEW => [self::ACCEPTED, self::REJECTED, self::DRAFT],
        self::REJECTED => [self::DRAFT, self::ARCHIVED],
        self::ACCEPTED => [self::IN_PRODUCTION, self::ARCHIVED],
        self::IN_PRODUCTION => [self::PUBLISHED, self::ARCHIVED],
        self::PUBLISHED => [self::ARCHIVED],
        self::ARCHIVED => [self::DRAFT],
    ];

    private string $value;

    public function __construct(string $value)
    {
        if (!in_array($value, $this->getAll())) {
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
            self::PENDING_REVIEW => 'En attente de relecture',
            self::IN_REVIEW => 'En relecture',
            self::REJECTED => 'Rejeté',
            self::ACCEPTED => 'Accepté',
            self::IN_PRODUCTION => 'En production',
            self::PUBLISHED => 'Publié',
            self::ARCHIVED => 'Archivé',
        ];

        return $labels[$this->value] ?? $this->value;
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

    public function isPublished(): bool
    {
        return $this->value === self::PUBLISHED;
    }

    public function isDraft(): bool
    {
        return $this->value === self::DRAFT;
    }

    public function isArchived(): bool
    {
        return $this->value === self::ARCHIVED;
    }

    public static function getAll(): array
    {
        return [
            self::DRAFT,
            self::PENDING_REVIEW,
            self::IN_REVIEW,
            self::REJECTED,
            self::ACCEPTED,
            self::IN_PRODUCTION,
            self::PUBLISHED,
            self::ARCHIVED,
        ];
    }

    public function __toString(): string
    {
        return $this->value;
    }
}