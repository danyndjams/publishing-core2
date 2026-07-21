<?php
// src/Domain/Finance/ValueObject/Money.php

namespace RaphaPublishing\Domain\Finance\ValueObject;

class Money
{
    private float $amount;
    private string $currency;

    public function __construct(float $amount, string $currency = 'EUR')
    {
        if ($amount < 0) {
            throw new \InvalidArgumentException("Le montant ne peut pas être négatif.");
        }

        $this->amount = round($amount, 2);
        $this->currency = strtoupper($currency);
    }

    public function getAmount(): float
    {
        return $this->amount;
    }

    public function getCurrency(): string
    {
        return $this->currency;
    }

    public function getFormatted(): string
    {
        return number_format($this->amount, 2, ',', ' ') . ' ' . $this->currency;
    }

    public function add(Money $money): self
    {
        if ($this->currency !== $money->getCurrency()) {
            throw new \InvalidArgumentException("Les devises doivent être identiques.");
        }

        return new self($this->amount + $money->getAmount(), $this->currency);
    }

    public function subtract(Money $money): self
    {
        if ($this->currency !== $money->getCurrency()) {
            throw new \InvalidArgumentException("Les devises doivent être identiques.");
        }

        $result = $this->amount - $money->getAmount();
        return new self($result > 0 ? $result : 0, $this->currency);
    }

    public function multiply(float $multiplier): self
    {
        return new self($this->amount * $multiplier, $this->currency);
    }

    public function isGreaterThan(Money $money): bool
    {
        if ($this->currency !== $money->getCurrency()) {
            throw new \InvalidArgumentException("Les devises doivent être identiques.");
        }

        return $this->amount > $money->getAmount();
    }

    public function isLessThan(Money $money): bool
    {
        if ($this->currency !== $money->getCurrency()) {
            throw new \InvalidArgumentException("Les devises doivent être identiques.");
        }

        return $this->amount < $money->getAmount();
    }

    public function equals(Money $money): bool
    {
        return $this->amount === $money->getAmount() && 
               $this->currency === $money->getCurrency();
    }

    public function __toString(): string
    {
        return $this->getFormatted();
    }

    public function toArray(): array
    {
        return [
            'amount' => $this->amount,
            'currency' => $this->currency,
            'formatted' => $this->getFormatted(),
        ];
    }
}