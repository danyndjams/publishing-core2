<?php
// src/Domain/Commerce/ValueObject/ProductType.php

namespace RaphaPublishing\Domain\Commerce\ValueObject;

class ProductType
{
    public const SIMPLE = 'simple';
    public const VARIABLE = 'variable';
    public const BOOK = 'book';
    public const EBOOK = 'ebook';
    public const AUDIOBOOK = 'audiobook';
    public const SUBSCRIPTION = 'subscription';
    public const BUNDLE = 'bundle';

    private string $value;

    public function __construct(string $value)
    {
        if (!in_array($value, self::getAll())) {
            throw new \InvalidArgumentException("Le type de produit '{$value}' n'est pas valide.");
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
            self::SIMPLE => 'Produit simple',
            self::VARIABLE => 'Produit variable',
            self::BOOK => 'Livre physique',
            self::EBOOK => 'Livre numérique',
            self::AUDIOBOOK => 'Livre audio',
            self::SUBSCRIPTION => 'Abonnement',
            self::BUNDLE => 'Pack',
        ];

        return $labels[$this->value] ?? $this->value;
    }

    public function isDigital(): bool
    {
        return in_array($this->value, [self::EBOOK, self::AUDIOBOOK]);
    }

    public function isPhysical(): bool
    {
        return in_array($this->value, [self::BOOK]);
    }

    public static function getAll(): array
    {
        return [
            self::SIMPLE,
            self::VARIABLE,
            self::BOOK,
            self::EBOOK,
            self::AUDIOBOOK,
            self::SUBSCRIPTION,
            self::BUNDLE,
        ];
    }

    public function __toString(): string
    {
        return $this->value;
    }
}