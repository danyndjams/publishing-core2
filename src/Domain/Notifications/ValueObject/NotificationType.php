<?php
// src/Domain/Notifications/ValueObject/NotificationType.php

namespace RaphaPublishing\Domain\Notifications\ValueObject;

class NotificationType
{
    public const BOOK_PUBLISHED = 'book_published';
    public const BOOK_SUBMITTED = 'book_submitted';
    public const BOOK_REVIEWED = 'book_reviewed';
    public const CONTRACT_SIGNED = 'contract_signed';
    public const ROYALTY_CALCULATED = 'royalty_calculated';
    public const ROYALTY_PAID = 'royalty_paid';
    public const WORKFLOW_COMPLETED = 'workflow_completed';
    public const WORKFLOW_REJECTED = 'workflow_rejected';
    public const WORKFLOW_ASSIGNED = 'workflow_assigned';
    public const SYSTEM_ALERT = 'system_alert';
    public const USER_MENTION = 'user_mention';
    public const COMMENT_REPLY = 'comment_reply';
    public const ACCOUNT_ACTIVATED = 'account_activated';
    public const PASSWORD_RESET = 'password_reset';

    private string $value;

    public function __construct(string $value)
    {
        if (!in_array($value, self::getAll())) {
            throw new \InvalidArgumentException("Le type de notification '{$value}' n'est pas valide.");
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
            self::BOOK_PUBLISHED => 'Livre publié',
            self::BOOK_SUBMITTED => 'Livre soumis',
            self::BOOK_REVIEWED => 'Livre relu',
            self::CONTRACT_SIGNED => 'Contrat signé',
            self::ROYALTY_CALCULATED => 'Redevances calculées',
            self::ROYALTY_PAID => 'Redevances payées',
            self::WORKFLOW_COMPLETED => 'Workflow terminé',
            self::WORKFLOW_REJECTED => 'Workflow rejeté',
            self::WORKFLOW_ASSIGNED => 'Workflow assigné',
            self::SYSTEM_ALERT => 'Alerte système',
            self::USER_MENTION => 'Mention',
            self::COMMENT_REPLY => 'Réponse à un commentaire',
            self::ACCOUNT_ACTIVATED => 'Compte activé',
            self::PASSWORD_RESET => 'Réinitialisation de mot de passe',
        ];

        return $labels[$this->value] ?? $this->value;
    }

    public function getIcon(): string
    {
        $icons = [
            self::BOOK_PUBLISHED => '📚',
            self::BOOK_SUBMITTED => '📝',
            self::BOOK_REVIEWED => '✅',
            self::CONTRACT_SIGNED => '✍️',
            self::ROYALTY_CALCULATED => '💰',
            self::ROYALTY_PAID => '💳',
            self::WORKFLOW_COMPLETED => '🏁',
            self::WORKFLOW_REJECTED => '❌',
            self::WORKFLOW_ASSIGNED => '👤',
            self::SYSTEM_ALERT => '⚠️',
            self::USER_MENTION => '👋',
            self::COMMENT_REPLY => '💬',
            self::ACCOUNT_ACTIVATED => '✅',
            self::PASSWORD_RESET => '🔑',
        ];

        return $icons[$this->value] ?? '📬';
    }

    public function isSystem(): bool
    {
        return in_array($this->value, [self::SYSTEM_ALERT]);
    }

    public function isUserAction(): bool
    {
        return in_array($this->value, [self::USER_MENTION, self::COMMENT_REPLY]);
    }

    public function isWorkflow(): bool
    {
        return in_array($this->value, [
            self::WORKFLOW_COMPLETED,
            self::WORKFLOW_REJECTED,
            self::WORKFLOW_ASSIGNED
        ]);
    }

    public static function getAll(): array
    {
        return [
            self::BOOK_PUBLISHED,
            self::BOOK_SUBMITTED,
            self::BOOK_REVIEWED,
            self::CONTRACT_SIGNED,
            self::ROYALTY_CALCULATED,
            self::ROYALTY_PAID,
            self::WORKFLOW_COMPLETED,
            self::WORKFLOW_REJECTED,
            self::WORKFLOW_ASSIGNED,
            self::SYSTEM_ALERT,
            self::USER_MENTION,
            self::COMMENT_REPLY,
            self::ACCOUNT_ACTIVATED,
            self::PASSWORD_RESET,
        ];
    }

    public function __toString(): string
    {
        return $this->value;
    }
}