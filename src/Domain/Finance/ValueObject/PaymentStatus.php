<?php
// src/Domain/Finance/ValueObject/PaymentStatus.php

namespace RaphaPublishing\Domain\Finance\ValueObject;

class PaymentStatus
{
    public const PENDING = 'pending';
    public const PROCESSING = 'processing';
    public const COMPLETED = 'completed';
    public const FAILED = 'failed';
    public const REFUNDED = 'refunded';
    public const CANCELLED = 'cancelled';

    private string $value;

    public function __construct(string $value)
    {
        if (!in_array($value, self::getAll())) {
            throw new \InvalidArgumentException("Le statut de paiement '{$value}' n'est pas valide.");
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
            self::PROCESSING => 'En traitement',
            self::COMPLETED => 'Complété',
            self::FAILED => 'Échoué',
            self::REFUNDED => 'Remboursé',
            self::CANCELLED => 'Annulé',
        ];

        return $labels[$this->value] ?? $this->value;
    }

    public function getColor(): string
    {
        $colors = [
            self::PENDING => '#f0a33c',
            self::PROCESSING => '#0073aa',
            self::COMPLETED => '#00a32a',
            self::FAILED => '#d63638',
            self::REFUNDED => '#787c82',
            self::CANCELLED => '#787c82',
        ];

        return $colors[$this->value] ?? '#787c82';
    }

    public function isCompleted(): bool
    {
        return $this->value === self::COMPLETED;
    }

    public function isPending(): bool
    {
        return $this->value === self::PENDING;
    }

    public function isFailed(): bool
    {
        return $this->value === self::FAILED;
    }

    public static function getAll(): array
    {
        return [
            self::PENDING,
            self::PROCESSING,
            self::COMPLETED,
            self::FAILED,
            self::REFUNDED,
            self::CANCELLED,
        ];
    }

    public function __toString(): string
    {
        return $this->value;
    }
}