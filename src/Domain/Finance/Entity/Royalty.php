<?php
// src/Domain/Finance/Entity/Royalty.php

namespace RaphaPublishing\Domain\Finance\Entity;

use RaphaPublishing\Domain\Finance\ValueObject\Money;
use RaphaPublishing\Domain\Finance\ValueObject\PaymentStatus;
use RaphaPublishing\Domain\Finance\Events\RoyaltyCalculated;
use RaphaPublishing\Domain\Finance\Events\RoyaltyPaid;
use RaphaPublishing\Shared\Entity\BaseEntity;

class Royalty extends BaseEntity
{
    private ?int $id = null;
    private int $contractId;
    private int $bookId;
    private int $authorId;
    private Money $amount;
    private Money $amountPaid;
    private Money $taxWithheld;
    private string $period; // '2025-Q1', '2025-01', etc.
    private PaymentStatus $status;
    private int $salesCount;
    private Money $salesTotal;
    private ?\DateTimeImmutable $calculatedAt = null;
    private ?\DateTimeImmutable $paidAt = null;
    private array $metadata = [];

    public function __construct(
        int $contractId,
        int $bookId,
        int $authorId,
        Money $amount,
        string $period,
        int $salesCount,
        Money $salesTotal
    ) {
        $this->contractId = $contractId;
        $this->bookId = $bookId;
        $this->authorId = $authorId;
        $this->amount = $amount;
        $this->amountPaid = new Money(0, $amount->getCurrency());
        $this->taxWithheld = new Money(0, $amount->getCurrency());
        $this->period = $period;
        $this->status = new PaymentStatus(PaymentStatus::PENDING);
        $this->salesCount = $salesCount;
        $this->salesTotal = $salesTotal;
        $this->calculatedAt = new \DateTimeImmutable();
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();

        $this->recordEvent(new RoyaltyCalculated($this));
    }

    public function markAsPaid(Money $amount, Money $taxWithheld = null): void
    {
        if ($this->status->isCompleted()) {
            throw new \RuntimeException("Cette redevance a déjà été payée.");
        }

        $this->amountPaid = $amount;
        $this->taxWithheld = $taxWithheld ?? new Money(0, $amount->getCurrency());
        $this->status = new PaymentStatus(PaymentStatus::COMPLETED);
        $this->paidAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();

        $this->recordEvent(new RoyaltyPaid($this));
    }

    public function getRemainingAmount(): Money
    {
        return $this->amount->subtract($this->amountPaid);
    }

    public function isFullyPaid(): bool
    {
        return $this->amountPaid->equals($this->amount);
    }

    public function getNetAmount(): Money
    {
        return $this->amount->subtract($this->taxWithheld);
    }

    // Getters
    public function getId(): ?int { return $this->id; }
    public function getContractId(): int { return $this->contractId; }
    public function getBookId(): int { return $this->bookId; }
    public function getAuthorId(): int { return $this->authorId; }
    public function getAmount(): Money { return $this->amount; }
    public function getAmountPaid(): Money { return $this->amountPaid; }
    public function getTaxWithheld(): Money { return $this->taxWithheld; }
    public function getPeriod(): string { return $this->period; }
    public function getStatus(): PaymentStatus { return $this->status; }
    public function getSalesCount(): int { return $this->salesCount; }
    public function getSalesTotal(): Money { return $this->salesTotal; }
    public function getCalculatedAt(): ?\DateTimeImmutable { return $this->calculatedAt; }
    public function getPaidAt(): ?\DateTimeImmutable { return $this->paidAt; }
    public function getMetadata(): array { return $this->metadata; }

    public function setId(int $id): void { $this->id = $id; }
    public function setMetadata(array $metadata): void { $this->metadata = $metadata; }
    public function setTaxWithheld(Money $taxWithheld): void { $this->taxWithheld = $taxWithheld; }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'contract_id' => $this->contractId,
            'book_id' => $this->bookId,
            'author_id' => $this->authorId,
            'amount' => $this->amount->toArray(),
            'amount_paid' => $this->amountPaid->toArray(),
            'remaining_amount' => $this->getRemainingAmount()->toArray(),
            'net_amount' => $this->getNetAmount()->toArray(),
            'tax_withheld' => $this->taxWithheld->toArray(),
            'period' => $this->period,
            'status' => $this->status->getValue(),
            'status_label' => $this->status->getLabel(),
            'status_color' => $this->status->getColor(),
            'sales_count' => $this->salesCount,
            'sales_total' => $this->salesTotal->toArray(),
            'is_fully_paid' => $this->isFullyPaid(),
            'calculated_at' => $this->calculatedAt?->format('Y-m-d H:i:s'),
            'paid_at' => $this->paidAt?->format('Y-m-d H:i:s'),
            'metadata' => $this->metadata,
            'created_at' => $this->createdAt->format('Y-m-d H:i:s'),
            'updated_at' => $this->updatedAt->format('Y-m-d H:i:s'),
        ];
    }
}