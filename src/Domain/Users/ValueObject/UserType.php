<?php
// src/Domain/Users/ValueObject/UserType.php

namespace RaphaPublishing\Domain\Users\ValueObject;

class UserType
{
    public const ADMIN = 'admin';
    public const EDITOR = 'editor';
    public const AUTHOR = 'author';
    public const REVIEWER = 'reviewer';
    public const READER = 'reader';
    public const GUEST = 'guest';

    private string $value;

    public function __construct(string $value)
    {
        if (!in_array($value, self::getAll())) {
            throw new \InvalidArgumentException("Le type d'utilisateur '{$value}' n'est pas valide.");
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
            self::ADMIN => 'Administrateur',
            self::EDITOR => 'Éditeur',
            self::AUTHOR => 'Auteur',
            self::REVIEWER => 'Relecteur',
            self::READER => 'Lecteur',
            self::GUEST => 'Invité',
        ];
        return $labels[$this->value] ?? $this->value;
    }

    public function getPriority(): int
    {
        $priorities = [
            self::ADMIN => 100,
            self::EDITOR => 80,
            self::AUTHOR => 60,
            self::REVIEWER => 40,
            self::READER => 20,
            self::GUEST => 0,
        ];
        return $priorities[$this->value] ?? 0;
    }

    public function canManageUsers(): bool
    {
        return in_array($this->value, [self::ADMIN, self::EDITOR]);
    }

    public function canManageBooks(): bool
    {
        return in_array($this->value, [self::ADMIN, self::EDITOR, self::AUTHOR]);
    }

    public function canReview(): bool
    {
        return in_array($this->value, [self::ADMIN, self::EDITOR, self::REVIEWER]);
    }

    public static function getAll(): array
    {
        return [
            self::ADMIN,
            self::EDITOR,
            self::AUTHOR,
            self::REVIEWER,
            self::READER,
            self::GUEST,
        ];
    }

    public function __toString(): string
    {
        return $this->value;
    }
}