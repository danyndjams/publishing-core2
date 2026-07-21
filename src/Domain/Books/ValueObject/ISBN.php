<?php
// src/Domain/Books/ValueObject/ISBN.php

namespace RaphaPublishing\Domain\Books\ValueObject;

use RaphaPublishing\Domain\Books\Exceptions\InvalidISBNException;

class ISBN
{
    private const ISBN10_PATTERN = '/^(?:\d[\d-]{8,}[\dX])$/';
    private const ISBN13_PATTERN = '/^(?:\d[\d-]{12,}[\d])$/';
    private const ISBN13_PREFIX = '978';

    private string $value;
    private string $type;

    public function __construct(string $value)
    {
        $value = $this->clean($value);
        
        if (!$this->validate($value)) {
            throw new InvalidISBNException("L'ISBN '{$value}' n'est pas valide.");
        }

        $this->value = $value;
        $this->type = $this->determineType($value);
    }

    /**
     * Nettoie la valeur (supprime les tirets, espaces, etc.)
     */
    private function clean(string $value): string
    {
        return preg_replace('/[-\s]/', '', $value);
    }

    /**
     * Valide l'ISBN (10 ou 13 chiffres)
     */
    private function validate(string $value): bool
    {
        $length = strlen($value);
        
        if ($length === 10) {
            return $this->validateISBN10($value);
        } elseif ($length === 13) {
            return $this->validateISBN13($value);
        }
        
        return false;
    }

    /**
     * Valide un ISBN-10
     */
    private function validateISBN10(string $value): bool
    {
        if (!preg_match(self::ISBN10_PATTERN, $value)) {
            return false;
        }

        $sum = 0;
        for ($i = 0; $i < 10; $i++) {
            $digit = $value[$i];
            if ($digit === 'X') {
                $digit = 10;
            }
            $sum += $digit * (10 - $i);
        }

        return $sum % 11 === 0;
    }

    /**
     * Valide un ISBN-13
     */
    private function validateISBN13(string $value): bool
    {
        if (!preg_match(self::ISBN13_PATTERN, $value)) {
            return false;
        }

        $sum = 0;
        for ($i = 0; $i < 13; $i++) {
            $digit = (int)$value[$i];
            $multiplier = ($i % 2 === 0) ? 1 : 3;
            $sum += $digit * $multiplier;
        }

        return $sum % 10 === 0;
    }

    /**
     * Détermine le type d'ISBN
     */
    private function determineType(string $value): string
    {
        return strlen($value) === 10 ? 'ISBN-10' : 'ISBN-13';
    }

    /**
     * Convertit en ISBN-13
     */
    public function toISBN13(): self
    {
        if ($this->type === 'ISBN-13') {
            return $this;
        }

        // Convertir ISBN-10 en ISBN-13
        $isbn10 = $this->value;
        $isbn13 = self::ISBN13_PREFIX . substr($isbn10, 0, 9);

        // Calculer la clé de contrôle
        $sum = 0;
        for ($i = 0; $i < 12; $i++) {
            $digit = (int)$isbn13[$i];
            $multiplier = ($i % 2 === 0) ? 1 : 3;
            $sum += $digit * $multiplier;
        }

        $checkDigit = (10 - ($sum % 10)) % 10;
        $isbn13 .= $checkDigit;

        return new self($isbn13);
    }

    public function getValue(): string
    {
        return $this->value;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}