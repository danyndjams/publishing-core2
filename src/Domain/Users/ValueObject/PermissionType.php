<?php
// src/Domain/Users/ValueObject/PermissionType.php

namespace RaphaPublishing\Domain\Users\ValueObject;

class PermissionType
{
    // Permissions Livres
    public const BOOK_CREATE = 'book.create';
    public const BOOK_READ = 'book.read';
    public const BOOK_UPDATE = 'book.update';
    public const BOOK_DELETE = 'book.delete';
    public const BOOK_PUBLISH = 'book.publish';
    public const BOOK_ARCHIVE = 'book.archive';

    // Permissions Auteurs
    public const AUTHOR_CREATE = 'author.create';
    public const AUTHOR_READ = 'author.read';
    public const AUTHOR_UPDATE = 'author.update';
    public const AUTHOR_DELETE = 'author.delete';

    // Permissions Workflow
    public const WORKFLOW_START = 'workflow.start';
    public const WORKFLOW_ADVANCE = 'workflow.advance';
    public const WORKFLOW_REJECT = 'workflow.reject';
    public const WORKFLOW_ASSIGN = 'workflow.assign';

    // Permissions Finance
    public const FINANCE_READ = 'finance.read';
    public const FINANCE_CALCULATE = 'finance.calculate';
    public const FINANCE_PAY = 'finance.pay';
    public const CONTRACT_CREATE = 'contract.create';
    public const CONTRACT_SIGN = 'contract.sign';

    // Permissions Utilisateurs
    public const USER_CREATE = 'user.create';
    public const USER_READ = 'user.read';
    public const USER_UPDATE = 'user.update';
    public const USER_DELETE = 'user.delete';
    public const USER_ROLE_CHANGE = 'user.role.change';

    // Permissions Administration
    public const ADMIN_SETTINGS = 'admin.settings';
    public const ADMIN_LOGS = 'admin.logs';
    public const ADMIN_BACKUP = 'admin.backup';

    private string $value;

    public function __construct(string $value)
    {
        if (!in_array($value, self::getAll())) {
            throw new \InvalidArgumentException("La permission '{$value}' n'est pas valide.");
        }
        $this->value = $value;
    }

    public function getValue(): string
    {
        return $this->value;
    }

    public function getCategory(): string
    {
        $parts = explode('.', $this->value);
        return $parts[0] ?? 'other';
    }

    public function getLabel(): string
    {
        $labels = [
            self::BOOK_CREATE => 'Créer un livre',
            self::BOOK_READ => 'Lire un livre',
            self::BOOK_UPDATE => 'Modifier un livre',
            self::BOOK_DELETE => 'Supprimer un livre',
            self::BOOK_PUBLISH => 'Publier un livre',
            self::BOOK_ARCHIVE => 'Archiver un livre',
            self::AUTHOR_CREATE => 'Créer un auteur',
            self::AUTHOR_READ => 'Lire un auteur',
            self::AUTHOR_UPDATE => 'Modifier un auteur',
            self::AUTHOR_DELETE => 'Supprimer un auteur',
            self::WORKFLOW_START => 'Démarrer un workflow',
            self::WORKFLOW_ADVANCE => 'Avancer un workflow',
            self::WORKFLOW_REJECT => 'Rejeter un workflow',
            self::WORKFLOW_ASSIGN => 'Assigner un workflow',
            self::FINANCE_READ => 'Voir la finance',
            self::FINANCE_CALCULATE => 'Calculer les redevances',
            self::FINANCE_PAY => 'Payer les redevances',
            self::CONTRACT_CREATE => 'Créer un contrat',
            self::CONTRACT_SIGN => 'Signer un contrat',
            self::USER_CREATE => 'Créer un utilisateur',
            self::USER_READ => 'Voir les utilisateurs',
            self::USER_UPDATE => 'Modifier un utilisateur',
            self::USER_DELETE => 'Supprimer un utilisateur',
            self::USER_ROLE_CHANGE => 'Changer les rôles',
            self::ADMIN_SETTINGS => 'Paramètres',
            self::ADMIN_LOGS => 'Logs',
            self::ADMIN_BACKUP => 'Sauvegardes',
        ];
        return $labels[$this->value] ?? $this->value;
    }

    public static function getAll(): array
    {
        return [
            self::BOOK_CREATE,
            self::BOOK_READ,
            self::BOOK_UPDATE,
            self::BOOK_DELETE,
            self::BOOK_PUBLISH,
            self::BOOK_ARCHIVE,
            self::AUTHOR_CREATE,
            self::AUTHOR_READ,
            self::AUTHOR_UPDATE,
            self::AUTHOR_DELETE,
            self::WORKFLOW_START,
            self::WORKFLOW_ADVANCE,
            self::WORKFLOW_REJECT,
            self::WORKFLOW_ASSIGN,
            self::FINANCE_READ,
            self::FINANCE_CALCULATE,
            self::FINANCE_PAY,
            self::CONTRACT_CREATE,
            self::CONTRACT_SIGN,
            self::USER_CREATE,
            self::USER_READ,
            self::USER_UPDATE,
            self::USER_DELETE,
            self::USER_ROLE_CHANGE,
            self::ADMIN_SETTINGS,
            self::ADMIN_LOGS,
            self::ADMIN_BACKUP,
        ];
    }

    public function __toString(): string
    {
        return $this->value;
    }
}