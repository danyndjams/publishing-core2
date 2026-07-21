<?php
// src/Infrastructure/Finance/Services/TaxCalculator.php

namespace RaphaPublishing\Infrastructure\Finance\Services;

use RaphaPublishing\Domain\Authors\Repository\AuthorRepositoryInterface;

class TaxCalculator
{
    private AuthorRepositoryInterface $authorRepository;

    // Taux de retenue à la source par pays
    private const WITHHOLDING_RATES = [
        'FR' => 0.15,  // France : 15%
        'US' => 0.30,  // USA : 30%
        'GB' => 0.20,  // Royaume-Uni : 20%
        'DE' => 0.15,  // Allemagne : 15%
        'IT' => 0.20,  // Italie : 20%
        'ES' => 0.19,  // Espagne : 19%
        'CA' => 0.25,  // Canada : 25%
        'AU' => 0.30,  // Australie : 30%
        'DEFAULT' => 0.20,
    ];

    public function __construct(AuthorRepositoryInterface $authorRepository)
    {
        $this->authorRepository = $authorRepository;
    }

    public function calculateWithholding(int $authorId, float $amount): float
    {
        $author = $this->authorRepository->findById($authorId);
        
        if (!$author || !$author->getNationality()) {
            return $this->getDefaultRate() * $amount;
        }

        $country = strtoupper($author->getNationality());
        $rate = self::WITHHOLDING_RATES[$country] ?? self::WITHHOLDING_RATES['DEFAULT'];

        return $rate * $amount;
    }

    public function getDefaultRate(): float
    {
        return self::WITHHOLDING_RATES['DEFAULT'];
    }

    public function getRateForCountry(string $country): float
    {
        return self::WITHHOLDING_RATES[strtoupper($country)] ?? self::WITHHOLDING_RATES['DEFAULT'];
    }
}