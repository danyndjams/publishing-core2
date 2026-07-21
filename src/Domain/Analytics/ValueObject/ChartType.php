<?php
// src/Domain/Analytics/ValueObject/ChartType.php

namespace RaphaPublishing\Domain\Analytics\ValueObject;

class ChartType
{
    public const LINE = 'line';
    public const BAR = 'bar';
    public const PIE = 'pie';
    public const DOUGHNUT = 'doughnut';
    public const AREA = 'area';
    public const SCATTER = 'scatter';
    public const TABLE = 'table';
    public const NUMBER = 'number';

    private string $value;

    public function __construct(string $value)
    {
        if (!in_array($value, self::getAll())) {
            throw new \InvalidArgumentException("Le type de graphique '{$value}' n'est pas valide.");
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
            self::LINE => 'Courbe',
            self::BAR => 'Barres',
            self::PIE => 'Camembert',
            self::DOUGHNUT => 'Anneau',
            self::AREA => 'Aires',
            self::SCATTER => 'Nuage de points',
            self::TABLE => 'Tableau',
            self::NUMBER => 'Nombre',
        ];

        return $labels[$this->value] ?? $this->value;
    }

    public function supportsAggregation(): bool
    {
        return in_array($this->value, [self::LINE, self::BAR, self::AREA, self::SCATTER]);
    }

    public function supportsCategories(): bool
    {
        return in_array($this->value, [self::PIE, self::DOUGHNUT, self::BAR]);
    }

    public static function getAll(): array
    {
        return [
            self::LINE,
            self::BAR,
            self::PIE,
            self::DOUGHNUT,
            self::AREA,
            self::SCATTER,
            self::TABLE,
            self::NUMBER,
        ];
    }

    public function __toString(): string
    {
        return $this->value;
    }
}