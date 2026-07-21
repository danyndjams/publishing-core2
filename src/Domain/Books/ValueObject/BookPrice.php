<?php
// src/Domain/Books/ValueObject/BookPrice.php

namespace RaphaPublishing\Domain\Books\ValueObject;

class BookPrice
{
    private float $amount;
    private string $currency;

    public function __construct(float $amount, string $currency = 'EUR')
    {
        if ($amount < 0) {
            throw new \InvalidArgumentException("Le prix ne peut pas être négatif.");
        }

        $this->amount = $amount;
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
        return number_format($this->amount, 2) . ' ' . $this->currency;
    }

    public function multiply(float $multiplier): self
    {
        return new self($this->amount * $multiplier, $this->currency);
    }

    public function add(self $price): self
    {
        if ($this->currency !== $price->getCurrency()) {
            throw new \InvalidArgumentException("Les devises doivent être identiques.");
        }

        return new self($this->amount + $price->getAmount(), $this->currency);
    }

    public function equals(self $price): bool
    {
        return $this->amount === $price->getAmount() && 
               $this->currency === $price->getCurrency();
    }

    public function __toString(): string
    {
        return $this->getFormatted();
    }
}