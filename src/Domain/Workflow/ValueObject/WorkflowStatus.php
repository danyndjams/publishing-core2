<?php
// src/Domain/Workflow/ValueObject/WorkflowStatus.php

namespace RaphaPublishing\Domain\Workflow\ValueObject;

class WorkflowStatus
{
    public const PENDING = 'pending';
    public const IN_PROGRESS = 'in_progress';
    public const UNDER_REVIEW = 'under_review';
    public const REVISION_REQUIRED = 'revision_required';
    public const APPROVED = 'approved';
    public const REJECTED = 'rejected';
    public const COMPLETED = 'completed';
    public const CANCELLED = 'cancelled';

    private const TRANSITIONS = [
        self::PENDING => [self::IN_PROGRESS, self::CANCELLED],
        self::IN_PROGRESS => [self::UNDER_REVIEW, self::REVISION_REQUIRED, self::CANCELLED],
        self::UNDER_REVIEW => [self::APPROVED, self::REVISION_REQUIRED, self::REJECTED],
        self::REVISION_REQUIRED => [self::IN_PROGRESS, self::CANCELLED],
        self::APPROVED => [self::COMPLETED, self::CANCELLED],
        self::REJECTED => [self::PENDING, self::CANCELLED],
        self::COMPLETED => [],
        self::CANCELLED => [],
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
            self::PENDING => 'En attente',
            self::IN_PROGRESS => 'En cours',
            self::UNDER_REVIEW => 'En relecture',
            self::REVISION_REQUIRED => 'Révision requise',
            self::APPROVED => 'Approuvé',
            self::REJECTED => 'Rejeté',
            self::COMPLETED => 'Terminé',
            self::CANCELLED => 'Annulé',
        ];

        return $labels[$this->value] ?? $this->value;
    }

    public function getColor(): string
    {
        $colors = [
            self::PENDING => '#f0a33c',
            self::IN_PROGRESS => '#0073aa',
            self::UNDER_REVIEW => '#826eb4',
            self::REVISION_REQUIRED => '#d63638',
            self::APPROVED => '#00a32a',
            self::REJECTED => '#d63638',
            self::COMPLETED => '#00a32a',
            self::CANCELLED => '#787c82',
        ];

        return $colors[$this->value] ?? '#787c82';
    }

    public function getIcon(): string
    {
        $icons = [
            self::PENDING => 'clock',
            self::IN_PROGRESS => 'update',
            self::UNDER_REVIEW => 'visibility',
            self::REVISION_REQUIRED => 'edit',
            self::APPROVED => 'check-circle',
            self::REJECTED => 'cancel',
            self::COMPLETED => 'check',
            self::CANCELLED => 'block',
        ];

        return $icons[$this->value] ?? 'circle';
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

    public function isPending(): bool
    {
        return $this->value === self::PENDING;
    }

    public function isInProgress(): bool
    {
        return $this->value === self::IN_PROGRESS;
    }

    public function isCompleted(): bool
    {
        return $this->value === self::COMPLETED;
    }

    public function isRejected(): bool
    {
        return $this->value === self::REJECTED;
    }

    public function isApproved(): bool
    {
        return $this->value === self::APPROVED;
    }

    public function isTerminal(): bool
    {
        return in_array($this->value, [self::COMPLETED, self::REJECTED, self::CANCELLED]);
    }

    public static function getAll(): array
    {
        return [
            self::PENDING,
            self::IN_PROGRESS,
            self::UNDER_REVIEW,
            self::REVISION_REQUIRED,
            self::APPROVED,
            self::REJECTED,
            self::COMPLETED,
            self::CANCELLED,
        ];
    }

    public function __toString(): string
    {
        return $this->value;
    }
}