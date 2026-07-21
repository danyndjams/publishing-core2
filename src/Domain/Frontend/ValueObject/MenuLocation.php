<?php
// src/Domain/Frontend/ValueObject/MenuLocation.php

namespace RaphaPublishing\Domain\Frontend\ValueObject;

class MenuLocation
{
    public const PRIMARY = 'primary';
    public const SECONDARY = 'secondary';
    public const FOOTER = 'footer';
    public const SOCIAL = 'social';

    private string $value;

    public function __construct(string $value)
    {
        if (!in_array($value, self::getAll())) {
            throw new \InvalidArgumentException("L'emplacement de menu '{$value}' n'est pas valide.");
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
            self::PRIMARY => 'Menu principal',
            self::SECONDARY => 'Menu secondaire',
            self::FOOTER => 'Menu pied de page',
            self::SOCIAL => 'Menu social',
        ];

        return $labels[$this->value] ?? $this->value;
    }

    public static function getAll(): array
    {
        return [
            self::PRIMARY,
            self::SECONDARY,
            self::FOOTER,
            self::SOCIAL,
        ];
    }

    public function __toString(): string
    {
        return $this->value;
    }
}