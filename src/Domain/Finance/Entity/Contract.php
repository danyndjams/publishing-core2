<?php
// src/Domain/Finance/Entity/Contract.php

namespace RaphaPublishing\Domain\Finance\Entity;

use RaphaPublishing\Domain\Finance\ValueObject\Money;
use RaphaPublishing\Domain\Finance\ValueObject\RoyaltyRate;
use RaphaPublishing\Domain\Finance\ValueObject\ContractStatus;
use RaphaPublishing\Domain\Finance\Events\ContractSigned;
use RaphaPublishing\Domain\Finance\Events\ContractTerminated;
use RaphaPublishing\Shared\Entity\BaseEntity;

class Contract extends BaseEntity
{
    private ?int $id = null;
    private int $authorId;
    private int $bookId;
    private string $reference;
    private RoyaltyRate $royaltyRate;
    private Money $advancePayment;
    private Money $advancePaid;
    private array $territories = [];
    private array $formats = [];
    private ContractStatus $status;
    private ?\DateTimeImmutable $startDate = null;
    private ?\DateTimeImmutable $endDate = null;
    private ?\DateTimeImmutable $signedDate = null;
    private array $clauses = [];
    private array $metadata = [];
    private ?string $pdfPath = null;

    public function __construct(
        int $authorId,
        int $bookId,
        RoyaltyRate $royaltyRate,
        Money $advancePayment,
        array $territories,
        array $formats
    ) {
        $this->authorId = $authorId;
        $this->bookId = $bookId;
        $this->royaltyRate = $royaltyRate;
        $this->advancePayment = $advancePayment;
        $this->advancePaid = new Money(0, $advancePayment->getCurrency());
        $this->territories = $territories;
        $this->formats = $formats;
        $this->status = new ContractStatus(ContractStatus::DRAFT);
        $this->reference = $this->generateReference();
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
    }

    private function generateReference(): string
    {
        $year = date('Y');
        $random = strtoupper(substr(uniqid(), -6));
        return "CON-{$year}-{$random}";
    }

    public function sign(): void
    {
        if ($this->status->getValue() !== ContractStatus::PENDING_SIGNATURE) {
            throw new \RuntimeException("Le contrat doit être en attente de signature.");
        }

        $this->status = new ContractStatus(ContractStatus::ACTIVE);
        $this->signedDate = new \DateTimeImmutable();
        $this->startDate = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();

        $this->recordEvent(new ContractSigned($this));
    }

    public function terminate(string $reason = ''): void
    {
        if (!$this->status->isActive()) {
            throw new \RuntimeException("Seul un contrat actif peut être résilié.");
        }

        $this->status = new ContractStatus(ContractStatus::TERMINATED);
        $this->endDate = new \DateTimeImmutable();
        $this->metadata['termination_reason'] = $reason;
        $this->updatedAt = new \DateTimeImmutable();

        $this->recordEvent(new ContractTerminated($this, $reason));
    }

    public function recordAdvancePayment(Money $payment): void
    {
        $this->advancePaid = $this->advancePaid->add($payment);
        $this->updatedAt = new \DateTimeImmutable();

        // Vérifier si l'avance est entièrement payée
        if ($this->advancePaid->isGreaterThan($this->advancePayment)) {
            throw new \RuntimeException("L'avance payée dépasse le montant prévu.");
        }
    }

    public function getRemainingAdvance(): Money
    {
        return $this->advancePayment->subtract($this->advancePaid);
    }

    public function isAdvanceFullyPaid(): bool
    {
        return $this->advancePaid->equals($this->advancePayment);
    }

    public function getRoyaltyForSale(Money $salePrice): Money
    {
        $amount = $this->royaltyRate->calculateRoyalty($salePrice->getAmount());
        return new Money($amount, $salePrice->getCurrency());
    }

    // Getters
    public function getId(): ?int { return $this->id; }
    public function getAuthorId(): int { return $this->authorId; }
    public function getBookId(): int { return $this->bookId; }
    public function getReference(): string { return $this->reference; }
    public function getRoyaltyRate(): RoyaltyRate { return $this->royaltyRate; }
    public function getAdvancePayment(): Money { return $this->advancePayment; }
    public function getAdvancePaid(): Money { return $this->advancePaid; }
    public function getTerritories(): array { return $this->territories; }
    public function getFormats(): array { return $this->formats; }
    public function getStatus(): ContractStatus { return $this->status; }
    public function getStartDate(): ?\DateTimeImmutable { return $this->startDate; }
    public function getEndDate(): ?\DateTimeImmutable { return $this->endDate; }
    public function getSignedDate(): ?\DateTimeImmutable { return $this->signedDate; }
    public function getClauses(): array { return $this->clauses; }
    public function getMetadata(): array { return $this->metadata; }
    public function getPdfPath(): ?string { return $this->pdfPath; }

    public function setId(int $id): void { $this->id = $id; }
    public function setClauses(array $clauses): void { $this->clauses = $clauses; }
    public function setMetadata(array $metadata): void { $this->metadata = $metadata; }
    public function setPdfPath(string $pdfPath): void { $this->pdfPath = $pdfPath; }
    public function setStatus(ContractStatus $status): void { $this->status = $status; }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'author_id' => $this->authorId,
            'book_id' => $this->bookId,
            'reference' => $this->reference,
            'royalty_rate' => $this->royaltyRate->toArray(),
            'advance_payment' => $this->advancePayment->toArray(),
            'advance_paid' => $this->advancePaid->toArray(),
            'remaining_advance' => $this->getRemainingAdvance()->toArray(),
            'is_advance_fully_paid' => $this->isAdvanceFullyPaid(),
            'territories' => $this->territories,
            'formats' => $this->formats,
            'status' => $this->status->getValue(),
            'status_label' => $this->status->getLabel(),
            'status_color' => $this->status->getColor(),
            'start_date' => $this->startDate?->format('Y-m-d'),
            'end_date' => $this->endDate?->format('Y-m-d'),
            'signed_date' => $this->signedDate?->format('Y-m-d H:i:s'),
            'clauses' => $this->clauses,
            'metadata' => $this->metadata,
            'pdf_path' => $this->pdfPath,
            'created_at' => $this->createdAt->format('Y-m-d H:i:s'),
            'updated_at' => $this->updatedAt->format('Y-m-d H:i:s'),
        ];
    }
}