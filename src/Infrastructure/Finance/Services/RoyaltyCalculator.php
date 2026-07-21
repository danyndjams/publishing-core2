<?php
// src/Infrastructure/Finance/Services/RoyaltyCalculator.php

namespace RaphaPublishing\Infrastructure\Finance\Services;

use RaphaPublishing\Domain\Finance\Entity\Contract;
use RaphaPublishing\Domain\Finance\ValueObject\RoyaltyType;

class RoyaltyCalculator
{
    public function calculate(Contract $contract, float $salesTotal, int $salesCount): float
    {
        $rate = $contract->getRoyaltyRate();
        $type = $rate->getType();

        if ($type->isPercentage()) {
            return $salesTotal * ($rate->getRate() / 100);
        }

        if ($type->isFixed()) {
            return $salesCount * $rate->getRate();
        }

        if ($type->isProgressive() || $type->getValue() === RoyaltyType::TIERED) {
            return $this->calculateProgressive($salesCount, $rate->getTiers(), $salesTotal);
        }

        return 0;
    }

    private function calculateProgressive(int $salesCount, array $tiers, float $salesTotal): float
    {
        $total = 0;
        $remaining = $salesCount;
        $previousThreshold = 0;

        foreach ($tiers as $tier) {
            $threshold = $tier['threshold'] ?? PHP_FLOAT_MAX;
            $rate = $tier['rate'] ?? 0;

            if ($remaining <= 0) {
                break;
            }

            $tierCount = min($remaining, $threshold - $previousThreshold);
            $tierAmount = $tierCount * ($rate / 100) * ($salesTotal / $salesCount);
            $total += $tierAmount;
            $remaining -= $tierCount;
            $previousThreshold = $threshold;
        }

        return $total;
    }
}