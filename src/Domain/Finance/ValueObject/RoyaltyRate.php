<?php
// src/Domain/Finance/ValueObject/RoyaltyRate.php

namespace RaphaPublishing\Domain\Finance\ValueObject;

class RoyaltyRate
{
    private float $rate;
    private RoyaltyType $type;
    private array $tiers = [];

    public function __construct(float $rate, RoyaltyType $type, array $tiers = [])
    {
        if ($rate < 0) {
            throw new \InvalidArgumentException("Le taux ne peut pas être négatif.");
        }

        if ($type->isPercentage() && $rate > 100) {
            throw new \InvalidArgumentException("Un pourcentage ne peut pas dépasser 100%.");
        }

        $this->rate = $rate;
        $this->type = $type;
        $this->tiers = $tiers;
    }

    public function getRate(): float
    {
        return $this->rate;
    }

    public function getType(): RoyaltyType
    {
        return $this->type;
    }

    public function getTiers(): array
    {
        return $this->tiers;
    }

    public function getFormatted(): string
    {
        if ($this->type->isPercentage()) {
            return $this->rate . '%';
        }

        if ($this->type->isFixed()) {
            return number_format($this->rate, 2) . ' €';
        }

        return $this->rate;
    }

    public function calculateRoyalty(float $baseAmount): float
    {
        if ($this->type->isPercentage()) {
            return $baseAmount * ($this->rate / 100);
        }

        if ($this->type->isFixed()) {
            return $this->rate;
        }

        if ($this->type->isProgressive() && !empty($this->tiers)) {
            return $this->calculateProgressiveRoyalty($baseAmount);
        }

        return $this->rate;
    }

    private function calculateProgressiveRoyalty(float $baseAmount): float
    {
        $total = 0;
        $remaining = $baseAmount;
        $previousThreshold = 0;

        foreach ($this->tiers as $tier) {
            $threshold = $tier['threshold'] ?? PHP_FLOAT_MAX;
            $rate = $tier['rate'] ?? 0;

            if ($remaining <= 0) {
                break;
            }

            $tierAmount = min($remaining, $threshold - $previousThreshold);
            $total += $tierAmount * ($rate / 100);
            $remaining -= $tierAmount;
            $previousThreshold = $threshold;
        }

        return $total;
    }

    public function toArray(): array
    {
        return [
            'rate' => $this->rate,
            'type' => $this->type->getValue(),
            'type_label' => $this->type->getLabel(),
            'formatted' => $this->getFormatted(),
            'tiers' => $this->tiers,
        ];
    }
}